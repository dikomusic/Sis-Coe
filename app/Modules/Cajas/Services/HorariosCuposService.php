<?php

namespace App\Modules\Cajas\Services;

use App\Models\Ambiente;
use App\Models\Disciplina;
use App\Models\HorarioCurso;
use App\Models\Instructor;
use App\Models\Nivel;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HorariosCuposService
{
    /**
     * Obtiene toda la información operativa de Horarios y Cupos para Cajero y Admin.
     * Calcula aforos en 1 consulta agregada SQL (sin hidratar todo el historial de inscripciones);
     * la nómina detallada de alumnos de un turno se consulta bajo demanda vía obtenerNominaTurno().
     */
    public function obtenerMonitorHorarios(bool $incluirPausados = false, bool $incluirTarifas = false): array
    {
        $temporadaActiva = HorarioCurso::where('activo', true)->value('temporada') ?? 'REGULAR';
        $hoy = now()->toDateString();

        $disciplinas = Disciplina::where('activo', true)
            ->orderBy('nombre')
            ->with(['horariosCursos' => function ($q) use ($temporadaActiva, $incluirPausados) {
                if ($incluirPausados) {
                    $q->where('temporada', $temporadaActiva);
                } else {
                    $q->where('activo', true);
                }

                $q->with([
                    'ambiente:id,nombre',
                    'nivel:id,nombre',
                    'diasSemanaRel:id,horario_curso_id,dia_semana',
                    'instructores.persona:id,nombres,paterno,materno',
                ])->orderBy('hora_inicio');
            }])
            ->get();

        // 1 sola consulta agregada para obtener aforo activo e histórico de todos los turnos cargados
        $horarioIds = $disciplinas->flatMap(fn($d) => $d->horariosCursos->pluck('id'))->values()->all();
        $conteosPorHorario = $this->obtenerConteosAlumnosPorHorarios($horarioIds, $hoy);

        $todosTurnos = [];
        $ambientesPresentes = [];
        $horasDisponibles = [];

        foreach ($disciplinas as $d) {
            foreach ($d->horariosCursos as $h) {
                $diasResumen = strtoupper((string) ($h->dias_resumen ?? ''));
                $esAccesoLibre = ($diasResumen === 'HORARIO LIBRE');
                $cupoMax = (int) $h->capacidad_maxima;
                $nomProf = $h->nombre_instructores;
                $ambNombre = $h->ambiente?->nombre ?? '';
                if ($ambNombre !== '') {
                    $ambientesPresentes[$ambNombre] = true;
                }

                $horaInicio = substr((string) $h->hora_inicio, 0, 5);
                $horaFin = substr((string) $h->hora_fin, 0, 5);
                [$hh, $mm] = array_pad(explode(':', $horaInicio), 2, '0');
                $horaMinutos = ((int) $hh * 60) + (int) $mm;
                [$hhFin, $mmFin] = array_pad(explode(':', $horaFin), 2, '0');
                $horaFinMinutos = ((int) $hhFin * 60) + (int) $mmFin;
                $horasDisponibles[$horaInicio] = true;

                $diasCodigos = $h->diasSemanaRel
                    ->pluck('dia_semana')
                    ->map(fn($v) => (int) $v)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();
                if (empty($diasCodigos)) {
                    $diasCodigos = $this->parsearDiasSemana($diasResumen);
                }

                $conteo = $conteosPorHorario[$h->id] ?? ['activos' => 0, 'historico' => 0];
                $alumnosActivosCount = (int) $conteo['activos'];
                $totalHistoricoCount = (int) $conteo['historico'];
                $totalExAlumnosCount = max(0, $totalHistoricoCount - $alumnosActivosCount);

                $disponibles = $esAccesoLibre ? 999 : max(0, $cupoMax - $alumnosActivosCount);
                $pct = ($esAccesoLibre || $cupoMax <= 0) ? 0 : min(100, (int) round(($alumnosActivosCount / $cupoMax) * 100));

                $estadoCupo = 'DISPONIBLE';
                if ($esAccesoLibre) {
                    $estadoCupo = 'LIBRE';
                } elseif ($disponibles === 0) {
                    $estadoCupo = 'LLENO';
                } elseif ($disponibles <= 3 || $pct >= 75) {
                    $estadoCupo = 'CRITICO';
                }

                $titular = $h->instructores->first();

                $todosTurnos[] = [
                    'id'                       => $h->id,
                    'disciplina_id'            => $d->id,
                    'disciplina_nombre'        => $d->nombre,
                    'ambiente_id'              => $h->ambiente_id,
                    'ambiente'                 => $ambNombre,
                    'nivel_id'                 => $h->nivel_id,
                    'nivel'                    => $h->nivel?->nombre ?? 'GENERAL',
                    'instructor_id'            => $titular?->id,
                    'instructor_nombre'        => $nomProf,
                    'dias'                     => $h->dias_resumen ?? 'MARTES A VIERNES',
                    'dias_codigos'             => $diasCodigos,
                    'es_acceso_libre'          => $esAccesoLibre,
                    'hora_inicio'              => $horaInicio,
                    'hora_fin'                 => $horaFin,
                    'hora_minutos'             => $horaMinutos,
                    'hora_fin_minutos'         => $horaFinMinutos,
                    'horario_str'              => "{$horaInicio} - {$horaFin}",
                    'cupo_max'                 => $cupoMax,
                    'cupo_actual'              => $alumnosActivosCount,
                    'cupos_libres'             => $disponibles,
                    'total_activos'            => $alumnosActivosCount,
                    'total_ex_alumnos'         => $totalExAlumnosCount,
                    'total_historico_personas' => $totalHistoricoCount,
                    'porcentaje'               => $pct,
                    'estado'                   => $estadoCupo,
                    'activo'                   => (bool) $h->activo,
                    'temporada'                => $h->temporada ?? 'REGULAR',
                    'alertas'                  => [],
                    'alertas_por_dia'          => [],
                    'tiene_error'              => false,
                    'nivel_alerta'             => null,
                    'alumnos'                  => null,
                ];
            }
        }

        // Ordenar cronológicamente (y acceso libre al final)
        usort($todosTurnos, function (array $a, array $b) {
            if ($a['es_acceso_libre'] !== $b['es_acceso_libre']) {
                return $a['es_acceso_libre'] <=> $b['es_acceso_libre'];
            }
            return [$a['hora_minutos'], $a['disciplina_nombre'], $a['instructor_nombre']]
                <=> [$b['hora_minutos'], $b['disciplina_nombre'], $b['instructor_nombre']];
        });

        // Auditoría automática de conflictos y errores de programación
        $alertasMapa = $this->detectarConflictosHorarios($todosTurnos);

        ksort($ambientesPresentes);
        ksort($horasDisponibles);

        $resumen = [
            'total_turnos'    => count(array_filter($todosTurnos, fn($t) => $t['activo'])),
            'turnos_pausados' => count(array_filter($todosTurnos, fn($t) => !$t['activo'])),
            'activos_totales' => array_sum(array_map(fn($t) => $t['activo'] ? $t['total_activos'] : 0, $todosTurnos)),
            'turnos_llenos'   => count(array_filter($todosTurnos, fn($t) => $t['activo'] && $t['estado'] === 'LLENO')),
            'turnos_criticos' => count(array_filter($todosTurnos, fn($t) => $t['activo'] && $t['estado'] === 'CRITICO')),
            'total_alertas'   => $alertasMapa['total_turnos_con_alerta'],
        ];

        $catalogosAdmin = null;
        if ($incluirPausados) {
            $baseCat = Cache::remember('cajas_catalogos_ambientes_niveles', 600, function () {
                return [
                    'ambientes' => Ambiente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
                    'niveles'   => Nivel::orderBy('nombre')->get(['id', 'nombre']),
                ];
            });

            $catalogosAdmin = [
                'ambientes'    => $baseCat['ambientes'],
                'niveles'      => $baseCat['niveles'],
                'instructores' => Instructor::where('estado', 'ACTIVO')
                    ->with('persona:id,nombres,paterno,materno')
                    ->get()
                    ->sortBy(fn($i) => $i->persona?->nombre_completo ?? '')
                    ->values(),
            ];
        }

        return [
            'temporadaActiva'      => $temporadaActiva,
            'disciplinas'          => $disciplinas,
            'todosTurnos'          => $todosTurnos,
            'ambientesFiltro'      => array_keys($ambientesPresentes),
            'horasDisponibles'     => array_keys($horasDisponibles),
            'resumen'              => $resumen,
            'alertasMapa'          => $alertasMapa,
            'tarifasPorDisciplina' => $incluirTarifas ? $this->obtenerTarifasResumenPorDisciplina() : [],
            'catalogosAdmin'       => $catalogosAdmin,
        ];
    }

    /**
     * Calcula en 1 sola consulta SQL los alumnos activos e históricos por horario_curso_id.
     */
    protected function obtenerConteosAlumnosPorHorarios(array $horarioIds, string $hoy): array
    {
        if (empty($horarioIds)) {
            return [];
        }

        $filas = DB::table('inscripciones as i')
            ->leftJoin('comprobante_detalles as cd', function ($join) {
                $join->on('cd.inscripcion_id', '=', 'i.id')
                    ->where(function ($jq) {
                        $jq->whereNull('cd.tipo_beneficio')
                            ->orWhere('cd.tipo_beneficio', '!=', 'REPOSICION_TARJETA');
                    });
            })
            ->leftJoin('comprobantes_pago as cp', 'cp.id', '=', 'cd.comprobante_id')
            ->whereIn('i.horario_curso_id', $horarioIds)
            ->whereNotNull('i.persona_id')
            ->where('i.estado', '!=', 'ANULADA')
            ->where(function ($q) {
                $q->whereNull('cp.id')->orWhere('cp.estado', '!=', 'ANULADO');
            })
            ->groupBy('i.horario_curso_id')
            ->selectRaw(
                "i.horario_curso_id,
                 COUNT(DISTINCT CASE WHEN i.estado = 'ACTIVA' AND (i.fecha_fin IS NULL OR i.fecha_fin >= ?) THEN i.persona_id ELSE NULL END) AS activos,
                 COUNT(DISTINCT i.persona_id) AS historico",
                [$hoy]
            )
            ->get();

        $mapa = [];
        foreach ($filas as $f) {
            $mapa[(int) $f->horario_curso_id] = [
                'activos'   => (int) $f->activos,
                'historico' => (int) $f->historico,
            ];
        }

        return $mapa;
    }

    /**
     * Carga la nómina detallada de alumnos de un turno específico bajo demanda (AJAX).
     */
    public function obtenerNominaTurno(int $horarioId): array
    {
        $hoy = now()->toDateString();
        $horario = HorarioCurso::with([
            'inscripciones' => function ($iq) {
                $iq->where('estado', '!=', 'ANULADA')
                    ->with([
                        'persona:id,nombres,paterno,materno,ci,tipo_persona,telf_cel',
                        'tarjeta:id,inscripcion_id,codigo_tarjeta,estado',
                        'pago.comprobante:id,numero_factura,estado,tipo_comprobante',
                    ]);
            },
        ])->findOrFail($horarioId);

        $inscripcionesValidas = $horario->inscripciones->filter(function ($ins) {
            return $ins->persona !== null
                && $ins->estado !== 'ANULADA'
                && !($ins->pago?->comprobante?->estaAnulado() ?? false);
        });

        $alumnos = $inscripcionesValidas
            ->groupBy('persona_id')
            ->map(function ($grupo) use ($hoy) {
                $ultimaIns = $grupo->sortByDesc('id')->first();
                $persona = $ultimaIns->persona;
                $totalPagadoPersona = (float) $grupo->sum(fn($i) => (float) ($i->pago?->importe_final ?? 0));

                $inscripcionActiva = $grupo->first(function ($i) use ($hoy) {
                    if ($i->estado !== 'ACTIVA') return false;
                    if (!$i->fecha_fin) return true;
                    return substr((string) $i->fecha_fin, 0, 10) >= $hoy;
                });
                $tieneActiva = $inscripcionActiva !== null;
                $refIns = $inscripcionActiva ?? $ultimaIns;

                return [
                    'id'                  => $persona->id,
                    'persona_id'          => $persona->id,
                    'nombre'              => $persona->nombre_completo ?? 'SIN NOMBRE',
                    'ci'                  => $persona->ci_completo ?? 'S/CI',
                    'tipo_persona'        => strtoupper((string) ($persona->tipo_persona ?? 'PARTICULAR')),
                    'telefono'            => $persona->telf_cel,
                    'es_activo'           => $tieneActiva,
                    'total_inscripciones' => $grupo->count(),
                    'total_pagado'        => $totalPagadoPersona,
                    'factura'             => $refIns->pago?->comprobante?->numero_factura ?? 'REC-S/N',
                    'monto'               => (float) ($refIns->pago?->importe_final ?? 0),
                    'tarjeta_codigo'      => $refIns->tarjeta?->codigo_tarjeta,
                    'tarjeta_id'          => $refIns->tarjeta?->id,
                    'vence'               => $refIns->fecha_fin ? date('d/m/Y', strtotime((string) $refIns->fecha_fin)) : null,
                    'estado'              => $tieneActiva ? 'ACTIVA' : $refIns->estado,
                ];
            })
            ->values()
            ->sortBy(fn($a) => ($a['es_activo'] ? '0_' : '1_') . $a['nombre'])
            ->values()
            ->all();

        $activos = count(array_filter($alumnos, fn($a) => $a['es_activo']));

        return [
            'horario_id'               => $horario->id,
            'alumnos'                  => $alumnos,
            'total_activos'            => $activos,
            'total_ex_alumnos'         => count($alumnos) - $activos,
            'total_historico_personas' => count($alumnos),
        ];
    }

    /**
     * Resumen ligero y cacheado de tarifas oficiales activas agrupadas por disciplina (para el afiche PNG de WhatsApp).
     */
    protected function obtenerTarifasResumenPorDisciplina(): array
    {
        return Cache::remember('cajas_tarifas_resumen_disciplinas', 600, function () {
            $disciplinas = Disciplina::where('activo', true)
                ->orderBy('nombre')
                ->with(['modalidades' => function ($q) {
                    $q->where('activo', true)
                        ->orderByDesc('cantidad_clases')
                        ->with(['tarifas' => function ($tq) {
                            $tq->where('activo', true)->select('id', 'modalidad_id', 'tipo_persona', 'precio');
                        }]);
                }])
                ->get(['id', 'nombre']);

            $mapa = [];
            foreach ($disciplinas as $d) {
                $nombreDisc = mb_strtoupper((string) $d->nombre, 'UTF-8');
                $items = [];
                foreach ($d->modalidades as $mod) {
                    $porTipo = $mod->tarifas->keyBy(fn($t) => strtoupper((string) $t->tipo_persona));
                    $socio = $porTipo->get('SOCIO') ?? $porTipo->get('BENEFICIARIO');
                    $part = $porTipo->get('PARTICULAR');
                    $uee = $porTipo->get('UEE');

                    if ($socio === null && $part === null && $uee === null) {
                        continue;
                    }

                    $items[] = [
                        'modalidad'   => mb_strtoupper((string) $mod->nombre, 'UTF-8'),
                        'clases'      => (int) $mod->cantidad_clases,
                        'socio_benef' => $socio !== null ? (float) $socio->precio : null,
                        'particular'  => $part !== null ? (float) $part->precio : null,
                        'uee'         => $uee !== null ? (float) $uee->precio : null,
                    ];
                }
                if (!empty($items)) {
                    $mapa[$nombreDisc] = $items;
                }
            }

            return $mapa;
        });
    }

    /**
     * Alterna la temporada activa (REGULAR / VACACIONES) sin reactivar horarios LEGACY.
     */
    public function cambiarTemporada(string $temporada): string
    {
        $temp = in_array(strtoupper($temporada), ['REGULAR', 'VACACIONES'], true)
            ? strtoupper($temporada)
            : 'REGULAR';

        DB::transaction(function () use ($temp) {
            HorarioCurso::where('temporada', $temp)->update(['activo' => true]);
            HorarioCurso::where('temporada', '!=', $temp)->update(['activo' => false]);
        });

        $this->limpiarCachesHorarios();

        return $temp;
    }

    /**
     * Crea un nuevo turno normalizado en NDB (SOLO ADMIN).
     */
    public function crearHorario(array $datos): HorarioCurso
    {
        return DB::transaction(function () use ($datos) {
            $diasResumen = mb_strtoupper(trim((string) $datos['dias_resumen']), 'UTF-8');
            $temporada = strtoupper((string) ($datos['temporada'] ?? 'REGULAR'));
            $temporadaActiva = HorarioCurso::where('activo', true)->value('temporada') ?? 'REGULAR';

            $horario = HorarioCurso::create([
                'disciplina_id'    => (int) $datos['disciplina_id'],
                'ambiente_id'      => !empty($datos['ambiente_id']) ? (int) $datos['ambiente_id'] : null,
                'nivel_id'         => !empty($datos['nivel_id']) ? (int) $datos['nivel_id'] : null,
                'dias_resumen'     => $diasResumen,
                'hora_inicio'      => $this->normalizarHora($datos['hora_inicio']),
                'hora_fin'         => $this->normalizarHora($datos['hora_fin']),
                'capacidad_maxima' => (int) $datos['capacidad_maxima'],
                'temporada'        => $temporada,
                'activo'           => ($temporada === $temporadaActiva),
            ]);

            $this->sincronizarDias($horario->id, $diasResumen);
            $this->sincronizarInstructorTitular($horario->id, !empty($datos['instructor_id']) ? (int) $datos['instructor_id'] : null);

            $this->limpiarCachesHorarios();

            return $horario;
        });
    }

    /**
     * Actualiza un turno existente (profesor, cupo, hora, ambiente, nivel, estado) — SOLO ADMIN.
     */
    public function actualizarHorario(int $horarioId, array $datos): HorarioCurso
    {
        return DB::transaction(function () use ($horarioId, $datos) {
            $horario = HorarioCurso::findOrFail($horarioId);
            $diasResumen = mb_strtoupper(trim((string) $datos['dias_resumen']), 'UTF-8');
            $nuevaCapacidad = (int) $datos['capacidad_maxima'];

            // Evitar sobrecupo inconsistente: no permitir bajar cupo por debajo de los alumnos activos vigentes hoy
            if ($diasResumen !== 'HORARIO LIBRE') {
                $activosHoy = $horario->inscripcionesActivas()->count();
                if ($nuevaCapacidad < $activosHoy) {
                    throw new Exception("No puede reducir el cupo máximo a {$nuevaCapacidad} porque ya hay {$activosHoy} alumno(s) activo(s) inscrito(s) en este turno.");
                }
            }

            $horario->update([
                'disciplina_id'    => (int) $datos['disciplina_id'],
                'ambiente_id'      => !empty($datos['ambiente_id']) ? (int) $datos['ambiente_id'] : null,
                'nivel_id'         => !empty($datos['nivel_id']) ? (int) $datos['nivel_id'] : null,
                'dias_resumen'     => $diasResumen,
                'hora_inicio'      => $this->normalizarHora($datos['hora_inicio']),
                'hora_fin'         => $this->normalizarHora($datos['hora_fin']),
                'capacidad_maxima' => $nuevaCapacidad,
                'activo'           => array_key_exists('activo', $datos) ? (bool) $datos['activo'] : $horario->activo,
            ]);

            $this->sincronizarDias($horario->id, $diasResumen);
            $this->sincronizarInstructorTitular($horario->id, !empty($datos['instructor_id']) ? (int) $datos['instructor_id'] : null);

            $this->limpiarCachesHorarios();

            return $horario->fresh();
        });
    }

    /**
     * Reasigna únicamente el docente titular de un turno.
     */
    public function cambiarDocenteHorario(int $horarioId, ?int $instructorId): HorarioCurso
    {
        return DB::transaction(function () use ($horarioId, $instructorId) {
            $horario = HorarioCurso::findOrFail($horarioId);
            $this->sincronizarInstructorTitular($horario->id, $instructorId);
            $this->limpiarCachesHorarios();

            return $horario->fresh(['instructores.persona']);
        });
    }

    /**
     * Elimina o archiva un turno respetando integridad contable e histórica (NDB):
     * - Si tiene alumnos ACTIVOS vigentes hoy -> bloquea la eliminación.
     * - Si tiene inscripciones históricas (vencidas/anuladas) -> desactiva (activo = false) sin perder registros.
     * - Si nunca tuvo inscripciones -> elimina físicamente el horario y sus relaciones pivote.
     */
    public function eliminarHorario(int $horarioId): array
    {
        return DB::transaction(function () use ($horarioId) {
            $horario = HorarioCurso::with(['disciplina', 'inscripciones'])->findOrFail($horarioId);
            $hoy = now()->toDateString();

            $activosHoy = $horario->inscripciones->filter(function ($ins) use ($hoy) {
                if ($ins->estado !== 'ACTIVA') return false;
                return !$ins->fecha_fin || substr((string) $ins->fecha_fin, 0, 10) >= $hoy;
            })->count();

            if ($activosHoy > 0) {
                throw new Exception("No se puede eliminar este turno porque tiene {$activosHoy} alumno(s) activo(s) vigente(s). Primero traslade o dé de baja a los alumnos.");
            }

            $disciplina = $horario->disciplina?->nombre ?? 'CURSO';
            $rango = substr((string) $horario->hora_inicio, 0, 5) . ' - ' . substr((string) $horario->hora_fin, 0, 5);

            if ($horario->inscripciones->isNotEmpty()) {
                $horario->update(['activo' => false]);
                $this->limpiarCachesHorarios();

                return [
                    'modo'    => 'archivado',
                    'mensaje' => "Turno {$disciplina} ({$rango}) desactivado/archivado porque conserva historial de alumnos.",
                ];
            }

            DB::table('horario_dias')->where('horario_curso_id', $horario->id)->delete();
            DB::table('horario_instructores')->where('horario_curso_id', $horario->id)->delete();
            $horario->delete();

            $this->limpiarCachesHorarios();

            return [
                'modo'    => 'eliminado',
                'mensaje' => "Turno {$disciplina} ({$rango}) eliminado permanentemente.",
            ];
        });
    }

    /**
     * Audita la programación de horarios activos DÍA POR DÍA (sweep-line exacto) para detectar:
     * - Choques de docente (mismo profesor en 2+ clases solapadas el mismo día y hora)
     * - Cruce de ambiente físico en el mismo día y minuto exacto
     *   (regla COE piscina: hasta 2 docentes simultáneos con cupo <= 18; 3+ simultáneos = piscina saturada)
     * - Clases sin docente asignado
     * - Rango horario inválido (fin <= inicio)
     */
    public function detectarConflictosHorarios(array &$todosTurnos): array
    {
        $activosIdx = [];
        foreach ($todosTurnos as $idx => &$t) {
            $t['alertas'] = [];
            $t['alertas_por_dia'] = [];
            $t['tiene_error'] = false;
            $t['nivel_alerta'] = null;

            if (!($t['activo'] ?? true) || ($t['es_acceso_libre'] ?? false)) {
                continue;
            }

            $activosIdx[] = $idx;
            $dias = $t['dias_codigos'] ?? [];

            $ini = (int) ($t['hora_minutos'] ?? 0);
            $fin = (int) ($t['hora_fin_minutos'] ?? 0);
            if ($fin <= $ini) {
                $alerta = [
                    'tipo'     => 'HORA_INVALIDA',
                    'nivel'    => 'error',
                    'etiqueta' => 'Hora inválida',
                    'detalle'  => 'Hora fin debe ser mayor a hora inicio.',
                ];
                $t['alertas']['HORA_INVALIDA'] = $alerta;
                foreach ($dias as $d) {
                    $t['alertas_por_dia'][$d]['HORA_INVALIDA'] = $alerta;
                }
            }

            if (empty($t['instructor_id'])) {
                $alerta = [
                    'tipo'     => 'SIN_DOCENTE',
                    'nivel'    => 'warning',
                    'etiqueta' => 'Sin docente',
                    'detalle'  => 'Falta asignar profesor titular.',
                ];
                $t['alertas']['SIN_DOCENTE'] = $alerta;
                foreach ($dias as $d) {
                    $t['alertas_por_dia'][$d]['SIN_DOCENTE'] = $alerta;
                }
            }
        }
        unset($t);

        $diasNombres = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

        // Evaluar día por día (1..7) para que un cruce del Viernes NO pinte Martes-Jueves
        for ($dia = 1; $dia <= 7; $dia++) {
            $turnosDia = [];
            foreach ($activosIdx as $idx) {
                $ti = $todosTurnos[$idx];
                if (in_array($dia, $ti['dias_codigos'] ?? [], true)
                    && (int) ($ti['hora_fin_minutos'] ?? 0) > (int) ($ti['hora_minutos'] ?? 0)
                ) {
                    $turnosDia[] = $idx;
                }
            }

            $m = count($turnosDia);
            if ($m < 2) {
                continue;
            }

            $diaNombre = $diasNombres[$dia] ?? (string) $dia;

            // 1. Choques de docente en este día
            for ($a = 0; $a < $m; $a++) {
                $i = $turnosDia[$a];
                for ($b = $a + 1; $b < $m; $b++) {
                    $j = $turnosDia[$b];
                    $ti = $todosTurnos[$i];
                    $tj = $todosTurnos[$j];

                    if (empty($ti['instructor_id']) || (int) $ti['instructor_id'] !== (int) $tj['instructor_id']) {
                        continue;
                    }

                    if (!($ti['hora_minutos'] < $tj['hora_fin_minutos'] && $tj['hora_minutos'] < $ti['hora_fin_minutos'])) {
                        continue;
                    }

                    $alI = [
                        'tipo'     => 'CHOQUE_DOCENTE',
                        'nivel'    => 'error',
                        'etiqueta' => 'Choque docente',
                        'detalle'  => "{$diaNombre}: mismo docente que {$tj['disciplina_nombre']} ({$tj['horario_str']}).",
                    ];
                    $alJ = [
                        'tipo'     => 'CHOQUE_DOCENTE',
                        'nivel'    => 'error',
                        'etiqueta' => 'Choque docente',
                        'detalle'  => "{$diaNombre}: mismo docente que {$ti['disciplina_nombre']} ({$ti['horario_str']}).",
                    ];

                    $todosTurnos[$i]['alertas_por_dia'][$dia]['CHOQUE_DOCENTE'] = $alI;
                    $todosTurnos[$j]['alertas_por_dia'][$dia]['CHOQUE_DOCENTE'] = $alJ;
                    $todosTurnos[$i]['alertas']['CHOQUE_DOCENTE'] = $alI;
                    $todosTurnos[$j]['alertas']['CHOQUE_DOCENTE'] = $alJ;
                }
            }

            // 2. Concurrencia exacta por ambiente físico en este día (sweep-line sobre minutos reales)
            $porAmbiente = [];
            foreach ($turnosDia as $idx) {
                $ambId = $todosTurnos[$idx]['ambiente_id'] ?? null;
                if (!empty($ambId)) {
                    $porAmbiente[(int) $ambId][] = $idx;
                }
            }

            foreach ($porAmbiente as $indicesAmb) {
                if (count($indicesAmb) < 2) {
                    continue;
                }

                $ambNombre = (string) ($todosTurnos[$indicesAmb[0]]['ambiente'] ?? '');
                $esPiscina = str_contains(mb_strtoupper($ambNombre, 'UTF-8'), 'PISCINA');

                // Puntos de corte exactos (inicios y fines) para medir simultaneidad real por sub-intervalo
                $puntos = [];
                foreach ($indicesAmb as $idx) {
                    $puntos[] = (int) $todosTurnos[$idx]['hora_minutos'];
                    $puntos[] = (int) $todosTurnos[$idx]['hora_fin_minutos'];
                }
                $puntos = array_values(array_unique($puntos));
                sort($puntos);

                // Para cada turno del ambiente, registrar su pico real de simultaneidad y sus compañeros en ese pico
                $picoPorTurno = [];
                $companerosPorTurno = [];

                for ($p = 0; $p < count($puntos) - 1; $p++) {
                    $segIni = $puntos[$p];
                    $segFin = $puntos[$p + 1];
                    if ($segFin <= $segIni) {
                        continue;
                    }

                    $presentes = [];
                    foreach ($indicesAmb as $idx) {
                        if ($todosTurnos[$idx]['hora_minutos'] <= $segIni && $todosTurnos[$idx]['hora_fin_minutos'] >= $segFin) {
                            $presentes[] = $idx;
                        }
                    }

                    $cant = count($presentes);
                    if ($cant < 2) {
                        continue;
                    }

                    foreach ($presentes as $idx) {
                        if (!isset($picoPorTurno[$idx]) || $cant > $picoPorTurno[$idx]) {
                            $picoPorTurno[$idx] = $cant;
                            $companerosPorTurno[$idx] = array_values(array_filter($presentes, fn($o) => $o !== $idx));
                        }
                    }
                }

                foreach ($picoPorTurno as $idx => $simultaneos) {
                    $otrosNombres = array_map(function ($oIdx) use ($todosTurnos) {
                        $o = $todosTurnos[$oIdx];
                        return "{$o['disciplina_nombre']} ({$o['horario_str']})";
                    }, array_slice($companerosPorTurno[$idx] ?? [], 0, 2));
                    $otrosTxt = implode(' + ', $otrosNombres);

                    if ($esPiscina) {
                        $cupo = (int) ($todosTurnos[$idx]['cupo_max'] ?? 0);
                        if ($simultaneos >= 3) {
                            $al = [
                                'tipo'     => 'CHOQUE_AMBIENTE',
                                'nivel'    => 'error',
                                'etiqueta' => 'Piscina saturada',
                                'detalle'  => "{$diaNombre}: {$simultaneos} clases a la vez con {$otrosTxt}.",
                            ];
                            $todosTurnos[$idx]['alertas_por_dia'][$dia]['CHOQUE_AMBIENTE'] = $al;
                            $todosTurnos[$idx]['alertas']['CHOQUE_AMBIENTE'] = $al;
                        } elseif ($simultaneos === 2 && $cupo > 18) {
                            $al = [
                                'tipo'     => 'CUPO_PISCINA_DOBLE',
                                'nivel'    => 'warning',
                                'etiqueta' => 'Cupo piscina >18',
                                'detalle'  => "{$diaNombre}: coincide con {$otrosTxt} (cupo COE 2 prof.: máx. 18).",
                            ];
                            $todosTurnos[$idx]['alertas_por_dia'][$dia]['CUPO_PISCINA_DOBLE'] = $al;
                            $todosTurnos[$idx]['alertas']['CUPO_PISCINA_DOBLE'] = $al;
                        }
                    } else {
                        $al = [
                            'tipo'     => 'CHOQUE_AMBIENTE',
                            'nivel'    => 'warning',
                            'etiqueta' => 'Cruce ambiente',
                            'detalle'  => "{$diaNombre}: comparte {$ambNombre} con {$otrosTxt}.",
                        ];
                        $todosTurnos[$idx]['alertas_por_dia'][$dia]['CHOQUE_AMBIENTE'] = $al;
                        $todosTurnos[$idx]['alertas']['CHOQUE_AMBIENTE'] = $al;
                    }
                }
            }
        }

        // Consolidar flags y contadores
        $resumen = [
            'total_turnos_con_alerta' => 0,
            'total_errores'           => 0,
            'total_advertencias'      => 0,
            'choques_docente'         => 0,
            'sin_docente'             => 0,
            'choques_ambiente'        => 0,
            'cupo_piscina'            => 0,
            'horas_invalidas'         => 0,
        ];

        foreach ($todosTurnos as &$t) {
            $lista = array_values($t['alertas']);
            $t['alertas'] = $lista;

            $porDiaNorm = [];
            foreach ($t['alertas_por_dia'] as $d => $mapAlertas) {
                $porDiaNorm[(string) $d] = array_values($mapAlertas);
            }
            $t['alertas_por_dia'] = $porDiaNorm;

            if (!empty($lista)) {
                $t['tiene_error'] = true;
                $tieneCritico = count(array_filter($lista, fn($al) => $al['nivel'] === 'error')) > 0;
                $t['nivel_alerta'] = $tieneCritico ? 'error' : 'warning';
                $resumen['total_turnos_con_alerta']++;
                if ($tieneCritico) {
                    $resumen['total_errores']++;
                } else {
                    $resumen['total_advertencias']++;
                }

                foreach ($lista as $al) {
                    if ($al['tipo'] === 'CHOQUE_DOCENTE') $resumen['choques_docente']++;
                    if ($al['tipo'] === 'SIN_DOCENTE') $resumen['sin_docente']++;
                    if ($al['tipo'] === 'CHOQUE_AMBIENTE') $resumen['choques_ambiente']++;
                    if ($al['tipo'] === 'CUPO_PISCINA_DOBLE') $resumen['cupo_piscina']++;
                    if ($al['tipo'] === 'HORA_INVALIDA') $resumen['horas_invalidas']++;
                }
            }
        }
        unset($t);

        return $resumen;
    }

    protected function normalizarHora(string $hora): string
    {
        $hora = trim($hora);
        return strlen($hora) === 5 ? $hora . ':00' : $hora;
    }

    protected function sincronizarDias(int $horarioId, string $diasResumen): void
    {
        DB::table('horario_dias')->where('horario_curso_id', $horarioId)->delete();

        $dias = $this->parsearDiasSemana($diasResumen);
        foreach ($dias as $dia) {
            DB::table('horario_dias')->insert([
                'horario_curso_id' => $horarioId,
                'dia_semana'       => $dia,
            ]);
        }
    }

    protected function sincronizarInstructorTitular(int $horarioId, ?int $instructorId): void
    {
        DB::table('horario_instructores')->where('horario_curso_id', $horarioId)->delete();

        if ($instructorId) {
            DB::table('horario_instructores')->insert([
                'horario_curso_id' => $horarioId,
                'instructor_id'    => $instructorId,
                'rol'              => 'TITULAR',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }

    protected function parsearDiasSemana(string $texto): array
    {
        $u = mb_strtoupper($texto, 'UTF-8');
        if ($u === 'HORARIO LIBRE' || str_contains($u, 'LUNES A DOMINGO')) return [1, 2, 3, 4, 5, 6, 7];
        if (str_contains($u, 'LUNES A SABADO') || str_contains($u, 'LUNES A SÁBADO')) return [1, 2, 3, 4, 5, 6];
        if (str_contains($u, 'MARTES A SABADO') || str_contains($u, 'MARTES A SÁBADO')) return [2, 3, 4, 5, 6];
        if (str_contains($u, 'LUNES A VIERNES')) return [1, 2, 3, 4, 5];
        if (str_contains($u, 'MARTES A VIERNES')) return [2, 3, 4, 5];

        $dias = [];
        if (preg_match('/\bLUN/', $u)) $dias[] = 1;
        if (preg_match('/\bMAR/', $u)) $dias[] = 2;
        if (preg_match('/\bMI[EÉ]/', $u)) $dias[] = 3;
        if (preg_match('/\bJUE/', $u)) $dias[] = 4;
        if (preg_match('/\bVIE/', $u)) $dias[] = 5;
        if (preg_match('/\bS[AÁ]B/', $u)) $dias[] = 6;
        if (preg_match('/\bDOM/', $u)) $dias[] = 7;

        return !empty($dias) ? $dias : [2, 3, 4, 5];
    }

    protected function limpiarCachesHorarios(): void
    {
        Cache::forget('ventanilla_disciplinas');
        Cache::forget('ventanilla_tarifas');
        Cache::forget('ventanilla_horarios');
        Cache::forget('cajas_stats_' . now()->toDateString());
        Cache::forget('admin_dashboard_stats');
        Cache::forget('cajas_tarifas_resumen_disciplinas');
        Cache::forget('cajas_catalogos_ambientes_niveles');
    }
}
