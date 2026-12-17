<?php

namespace App\Modules\Cajas\Services;

use App\Models\Disciplina;
use App\Models\HorarioCurso;
use App\Models\Instructor;
use App\Models\Persona;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProfesoresDisciplinasService
{
    /**
     * Obtiene el directorio de profesores agrupables por área/disciplina y el catálogo de disciplinas.
     * Cuando recibe $turnosPrecalculados desde ConfiguracionOfertaController, reutiliza esos datos
     * para evitar consultar por segunda vez horarios_cursos, inscripciones, ambientes, niveles y comprobantes.
     */
    public function obtenerDirectorio(bool $esAdmin, ?array $turnosPrecalculados = null, ?string $temporadaPrecalculada = null): array
    {
        $temporadaActiva = $temporadaPrecalculada ?? (HorarioCurso::where('activo', true)->value('temporada') ?? 'REGULAR');
        $hoy = now()->toDateString();
        $areasSet = [];

        if ($turnosPrecalculados !== null) {
            // Ruta optimizada: agrupa turnos activos ya calculados por instructor_id y disciplina_id (0 queries extra)
            $turnosActivos = array_values(array_filter($turnosPrecalculados, fn($t) => !empty($t['activo'])));
            $horariosPorInstructor = [];
            $conteoHorariosPorDisciplina = [];

            foreach ($turnosActivos as $t) {
                $discId = (int) ($t['disciplina_id'] ?? 0);
                $conteoHorariosPorDisciplina[$discId] = ($conteoHorariosPorDisciplina[$discId] ?? 0) + 1;

                $instId = $t['instructor_id'] ?? null;
                if (!$instId) {
                    continue;
                }
                $discNombre = $t['disciplina_nombre'] ?? 'SIN DISCIPLINA';
                $areasSet[$discNombre] = true;

                $horariosPorInstructor[(int) $instId][] = [
                    'id'               => $t['id'],
                    'disciplina'       => $discNombre,
                    'ambiente'         => ($t['ambiente'] ?? '') !== '' ? $t['ambiente'] : 'SIN AMBIENTE',
                    'nivel'            => $t['nivel'] ?? 'GENERAL',
                    'dias'             => $t['dias'] ?? 'SIN DÍAS',
                    'hora_inicio'      => $t['hora_inicio'] ?? '00:00',
                    'hora_fin'         => $t['hora_fin'] ?? '00:00',
                    'capacidad_maxima' => (int) ($t['cupo_max'] ?? 0),
                    'alumnos_activos'  => (int) ($t['total_activos'] ?? 0),
                    'es_acceso_libre'  => (bool) ($t['es_acceso_libre'] ?? false),
                ];
            }

            $instructores = Instructor::with('persona:id,nombres,paterno,materno,ci,telf_cel,tipo_persona')->get();

            $profesores = $instructores->map(function (Instructor $inst) use (&$areasSet, $horariosPorInstructor) {
                $persona = $inst->persona;
                $horarios = $horariosPorInstructor[$inst->id] ?? [];

                $especialidad = trim((string) ($inst->especialidad ?? ''));
                if ($especialidad !== '') {
                    $areasSet[mb_strtoupper($especialidad, 'UTF-8')] = true;
                }

                $disciplinasAsignadas = collect($horarios)->pluck('disciplina')->unique()->values()->all();
                $totalAlumnosActivos = collect($horarios)->sum('alumnos_activos');
                $ciRaw = trim((string) ($persona?->ci ?? ''));
                $ciLimpio = ($ciRaw !== '' && !str_starts_with(strtoupper($ciRaw), 'INST-')) ? $ciRaw : '';

                return [
                    'id'                    => $inst->id,
                    'persona_id'            => $inst->persona_id,
                    'nombres'               => $persona?->nombres ?? '',
                    'paterno'               => $persona?->paterno ?? '',
                    'materno'               => $persona?->materno ?? '',
                    'nombre_completo'       => $persona?->nombre_completo ?? ('INSTRUCTOR #' . $inst->id),
                    'ci'                    => $ciLimpio,
                    'ci_completo'           => $persona?->ci_completo ?? 'S/CI',
                    'telf_cel'              => $persona?->telf_cel ?? '',
                    'especialidad'          => $especialidad !== '' ? mb_strtoupper($especialidad, 'UTF-8') : 'GENERAL',
                    'estado'                => strtoupper((string) ($inst->estado ?? 'ACTIVO')),
                    'disciplinas_asignadas' => $disciplinasAsignadas,
                    'horarios'              => $horarios,
                    'total_horarios'        => count($horarios),
                    'total_alumnos_activos' => $totalAlumnosActivos,
                ];
            })
                ->sortBy(fn($p) => ($p['estado'] === 'ACTIVO' ? '0_' : '1_') . $p['nombre_completo'])
                ->values()
                ->all();

            $disciplinasQuery = Disciplina::query()
                ->with([
                    'modalidades' => function ($q) {
                        $q->where('activo', true)
                            ->with(['tarifas' => function ($tq) {
                                $tq->where('activo', true)->select('id', 'modalidad_id', 'tipo_persona', 'precio');
                            }]);
                    },
                ])
                ->orderBy('nombre');

            if (!$esAdmin) {
                $disciplinasQuery->where('activo', true);
            }

            $disciplinas = $disciplinasQuery->get()->map(function (Disciplina $d) use (&$areasSet, $conteoHorariosPorDisciplina) {
                if ($d->activo) {
                    $areasSet[mb_strtoupper($d->nombre, 'UTF-8')] = true;
                }

                $tarifasActivas = $d->modalidades->sum(fn($m) => $m->tarifas->count());
                $rangoMin = $d->modalidades->flatMap->tarifas->min('precio');
                $rangoMax = $d->modalidades->flatMap->tarifas->max('precio');

                $tarifario = $d->modalidades
                    ->sortByDesc('cantidad_clases')
                    ->map(function ($mod) {
                        $porTipo = $mod->tarifas->keyBy(fn($t) => strtoupper((string) $t->tipo_persona));
                        $socio = $porTipo->get('SOCIO') ?? $porTipo->get('BENEFICIARIO');
                        $part = $porTipo->get('PARTICULAR');
                        $uee = $porTipo->get('UEE');

                        return [
                            'modalidad'   => mb_strtoupper((string) $mod->nombre, 'UTF-8'),
                            'clases'      => (int) $mod->cantidad_clases,
                            'socio_benef' => $socio !== null ? (float) $socio->precio : null,
                            'particular'  => $part !== null ? (float) $part->precio : null,
                            'uee'         => $uee !== null ? (float) $uee->precio : null,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id'                  => $d->id,
                    'nombre'              => mb_strtoupper($d->nombre, 'UTF-8'),
                    'descripcion'         => $d->descripcion ?? '',
                    'activo'              => (bool) $d->activo,
                    'horarios_activos'    => (int) ($conteoHorariosPorDisciplina[$d->id] ?? 0),
                    'modalidades_activas' => $d->modalidades->count(),
                    'tarifas_activas'     => $tarifasActivas,
                    'precio_min'          => $rangoMin !== null ? (float) $rangoMin : null,
                    'precio_max'          => $rangoMax !== null ? (float) $rangoMax : null,
                    'tarifario'           => $tarifario,
                ];
            })->values()->all();

            $areasDisponibles = array_keys($areasSet);
            sort($areasDisponibles);

            return [
                'temporadaActiva'  => $temporadaActiva,
                'profesores'       => $profesores,
                'disciplinas'      => $disciplinas,
                'areasDisponibles' => $areasDisponibles,
                'resumen'          => [
                    'profesores_activos'    => count(array_filter($profesores, fn($p) => $p['estado'] === 'ACTIVO')),
                    'profesores_con_turnos' => count(array_filter($profesores, fn($p) => $p['total_horarios'] > 0)),
                    'profesores_total'      => count($profesores),
                    'disciplinas_activas'   => count(array_filter($disciplinas, fn($d) => $d['activo'])),
                    'disciplinas_total'     => count($disciplinas),
                    'turnos_asignados'      => collect($profesores)->sum('total_horarios'),
                ],
                'esAdmin'          => $esAdmin,
            ];
        }

        $instructoresQuery = Instructor::query()
            ->with([
                'persona:id,nombres,paterno,materno,ci,telf_cel,tipo_persona',
                'horarios' => function ($q) use ($temporadaActiva, $hoy) {
                    $q->where('horarios_cursos.temporada', $temporadaActiva)
                        ->where('horarios_cursos.activo', true)
                        ->with([
                            'disciplina:id,nombre',
                            'ambiente:id,nombre',
                            'nivel:id,nombre',
                            'inscripciones' => function ($iq) use ($hoy) {
                                $iq->where('estado', 'ACTIVA')
                                    ->where(function ($fq) use ($hoy) {
                                        $fq->whereNull('fecha_fin')
                                            ->orWhere('fecha_fin', '>=', $hoy);
                                    })
                                    ->with('pago.comprobante:id,estado');
                            },
                        ])
                        ->orderBy('horarios_cursos.hora_inicio');
                },
            ]);

        // Cajero y Admin tienen CRUD completo de profesores (ven también INACTIVOS para reactivar/gestionar)
        $instructores = $instructoresQuery->get();

        $areasSet = [];
        $profesores = $instructores->map(function (Instructor $inst) use (&$areasSet) {
            $persona = $inst->persona;
            $horarios = $inst->horarios->map(function (HorarioCurso $h) use (&$areasSet) {
                $discNombre = $h->disciplina?->nombre ?? 'SIN DISCIPLINA';
                $areasSet[$discNombre] = true;

                $alumnosActivos = $h->inscripciones
                    ->filter(fn($ins) => !($ins->pago?->comprobante?->estaAnulado() ?? false))
                    ->pluck('persona_id')
                    ->unique()
                    ->count();

                $diasResumen = strtoupper((string) ($h->dias_resumen ?? ''));
                $esLibre = ($diasResumen === 'HORARIO LIBRE');

                return [
                    'id'               => $h->id,
                    'disciplina'       => $discNombre,
                    'ambiente'         => $h->ambiente?->nombre ?? 'SIN AMBIENTE',
                    'nivel'            => $h->nivel?->nombre ?? 'GENERAL',
                    'dias'             => $diasResumen ?: 'SIN DÍAS',
                    'hora_inicio'      => substr((string) $h->hora_inicio, 0, 5),
                    'hora_fin'         => substr((string) $h->hora_fin, 0, 5),
                    'capacidad_maxima' => (int) $h->capacidad_maxima,
                    'alumnos_activos'  => $alumnosActivos,
                    'es_acceso_libre'  => $esLibre,
                ];
            })->values()->all();

            $especialidad = trim((string) ($inst->especialidad ?? ''));
            if ($especialidad !== '') {
                $areasSet[mb_strtoupper($especialidad, 'UTF-8')] = true;
            }

            $disciplinasAsignadas = collect($horarios)
                ->pluck('disciplina')
                ->unique()
                ->values()
                ->all();

            $totalAlumnosActivos = collect($horarios)->sum('alumnos_activos');
            $ciRaw = trim((string) ($persona?->ci ?? ''));
            $ciLimpio = ($ciRaw !== '' && !str_starts_with(strtoupper($ciRaw), 'INST-')) ? $ciRaw : '';

            return [
                'id'                    => $inst->id,
                'persona_id'            => $inst->persona_id,
                'nombres'               => $persona?->nombres ?? '',
                'paterno'               => $persona?->paterno ?? '',
                'materno'               => $persona?->materno ?? '',
                'nombre_completo'       => $persona?->nombre_completo ?? ('INSTRUCTOR #' . $inst->id),
                'ci'                    => $ciLimpio,
                'ci_completo'           => $persona?->ci_completo ?? 'S/CI',
                'telf_cel'              => $persona?->telf_cel ?? '',
                'especialidad'          => $especialidad !== '' ? mb_strtoupper($especialidad, 'UTF-8') : 'GENERAL',
                'estado'                => strtoupper((string) ($inst->estado ?? 'ACTIVO')),
                'disciplinas_asignadas' => $disciplinasAsignadas,
                'horarios'              => $horarios,
                'total_horarios'        => count($horarios),
                'total_alumnos_activos' => $totalAlumnosActivos,
            ];
        })
            ->sortBy(fn($p) => ($p['estado'] === 'ACTIVO' ? '0_' : '1_') . $p['nombre_completo'])
            ->values()
            ->all();

        $disciplinasQuery = Disciplina::query()
            ->with([
                'horariosCursos' => function ($q) use ($temporadaActiva) {
                    $q->where('temporada', $temporadaActiva)
                        ->where('activo', true)
                        ->select('id', 'disciplina_id', 'capacidad_maxima', 'dias_resumen');
                },
                'modalidades' => function ($q) {
                    $q->where('activo', true)
                        ->with(['tarifas' => function ($tq) {
                            $tq->where('activo', true)->select('id', 'modalidad_id', 'tipo_persona', 'precio');
                        }]);
                },
            ])
            ->orderBy('nombre');

        if (!$esAdmin) {
            $disciplinasQuery->where('activo', true);
        }

        $disciplinas = $disciplinasQuery->get()->map(function (Disciplina $d) use (&$areasSet) {
            if ($d->activo) {
                $areasSet[mb_strtoupper($d->nombre, 'UTF-8')] = true;
            }

            $tarifasActivas = $d->modalidades->sum(fn($m) => $m->tarifas->count());
            $rangoMin = $d->modalidades->flatMap->tarifas->min('precio');
            $rangoMax = $d->modalidades->flatMap->tarifas->max('precio');

            $tarifario = $d->modalidades
                ->sortByDesc('cantidad_clases')
                ->map(function ($mod) {
                    $porTipo = $mod->tarifas->keyBy(fn($t) => strtoupper((string) $t->tipo_persona));
                    $socio = $porTipo->get('SOCIO') ?? $porTipo->get('BENEFICIARIO');
                    $part = $porTipo->get('PARTICULAR');
                    $uee = $porTipo->get('UEE');

                    return [
                        'modalidad'   => mb_strtoupper((string) $mod->nombre, 'UTF-8'),
                        'clases'      => (int) $mod->cantidad_clases,
                        'socio_benef' => $socio !== null ? (float) $socio->precio : null,
                        'particular'  => $part !== null ? (float) $part->precio : null,
                        'uee'         => $uee !== null ? (float) $uee->precio : null,
                    ];
                })
                ->values()
                ->all();

            return [
                'id'                    => $d->id,
                'nombre'                => mb_strtoupper($d->nombre, 'UTF-8'),
                'descripcion'           => $d->descripcion ?? '',
                'activo'                => (bool) $d->activo,
                'horarios_activos'      => $d->horariosCursos->count(),
                'modalidades_activas'   => $d->modalidades->count(),
                'tarifas_activas'       => $tarifasActivas,
                'precio_min'            => $rangoMin !== null ? (float) $rangoMin : null,
                'precio_max'            => $rangoMax !== null ? (float) $rangoMax : null,
                'tarifario'             => $tarifario,
            ];
        })->values()->all();

        $areasDisponibles = array_keys($areasSet);
        sort($areasDisponibles);

        $resumen = [
            'profesores_activos'    => count(array_filter($profesores, fn($p) => $p['estado'] === 'ACTIVO')),
            'profesores_con_turnos' => count(array_filter($profesores, fn($p) => $p['total_horarios'] > 0)),
            'profesores_total'      => count($profesores),
            'disciplinas_activas'   => count(array_filter($disciplinas, fn($d) => $d['activo'])),
            'disciplinas_total'     => count($disciplinas),
            'turnos_asignados'      => collect($profesores)->sum('total_horarios'),
        ];

        return [
            'temporadaActiva'  => $temporadaActiva,
            'profesores'       => $profesores,
            'disciplinas'      => $disciplinas,
            'areasDisponibles' => $areasDisponibles,
            'resumen'          => $resumen,
            'esAdmin'          => $esAdmin,
        ];
    }

    /**
     * Registra un nuevo profesor (Persona tipo INSTRUCTOR + registro en instructores).
     */
    public function crearProfesor(array $datos): Instructor
    {
        return DB::transaction(function () use ($datos) {
            $this->validarNombreProfesorUnico(
                (string) ($datos['nombres'] ?? ''),
                (string) ($datos['paterno'] ?? ''),
                (string) ($datos['materno'] ?? ''),
                null
            );

            $persona = Persona::create([
                'nombres'      => $datos['nombres'],
                'paterno'      => $datos['paterno'],
                'materno'      => $datos['materno'] ?? null,
                'ci'           => $datos['ci'] ?? null,
                'telf_cel'     => isset($datos['telf_cel']) && trim((string) $datos['telf_cel']) !== '' ? trim((string) $datos['telf_cel']) : null,
                'tipo_persona' => 'INSTRUCTOR',
            ]);

            $instructor = Instructor::create([
                'persona_id'   => $persona->id,
                'especialidad' => mb_strtoupper(trim((string) $datos['especialidad']), 'UTF-8'),
                'estado'       => 'ACTIVO',
            ]);

            $this->limpiarCachesCatalogo();

            return $instructor->load('persona');
        });
    }

    /**
     * Actualiza los datos personales, especialidad y estado de un profesor.
     */
    public function actualizarProfesor(int $id, array $datos): Instructor
    {
        return DB::transaction(function () use ($id, $datos) {
            $instructor = Instructor::with('persona')->findOrFail($id);
            $this->validarNombreProfesorUnico(
                (string) ($datos['nombres'] ?? ''),
                (string) ($datos['paterno'] ?? ''),
                (string) ($datos['materno'] ?? ''),
                $instructor->id
            );

            $nuevoEstado = strtoupper((string) ($datos['estado'] ?? 'ACTIVO'));

            if ($nuevoEstado === 'INACTIVO') {
                $turnosActivos = $instructor->horarios()
                    ->where('horarios_cursos.activo', true)
                    ->count();

                if ($turnosActivos > 0) {
                    throw new \Exception(
                        "No se puede inactivar a {$instructor->nombre_completo} mientras tenga {$turnosActivos} turno(s) activo(s) asignado(s). Reasigne o pause esos turnos primero."
                    );
                }
            }

            if ($instructor->persona) {
                $instructor->persona->update([
                    'nombres'  => $datos['nombres'],
                    'paterno'  => $datos['paterno'],
                    'materno'  => $datos['materno'] ?? null,
                    'ci'       => $datos['ci'] ?? null,
                    'telf_cel' => isset($datos['telf_cel']) && trim((string) $datos['telf_cel']) !== '' ? trim((string) $datos['telf_cel']) : null,
                ]);
            }

            $instructor->update([
                'especialidad' => mb_strtoupper(trim((string) $datos['especialidad']), 'UTF-8'),
                'estado'       => $nuevoEstado,
            ]);

            $this->limpiarCachesCatalogo();

            return $instructor->fresh('persona');
        });
    }

    /**
     * Crea una nueva disciplina deportiva en mayúsculas.
     */
    public function crearDisciplina(array $datos): Disciplina
    {
        $disciplina = Disciplina::create([
            'nombre'      => mb_strtoupper(trim((string) $datos['nombre']), 'UTF-8'),
            'descripcion' => isset($datos['descripcion']) && trim((string) $datos['descripcion']) !== ''
                ? trim((string) $datos['descripcion'])
                : null,
            'activo'      => true,
        ]);

        $this->limpiarCachesCatalogo();

        return $disciplina;
    }

    /**
     * Actualiza una disciplina deportiva existente.
     */
    public function actualizarDisciplina(int $id, array $datos): Disciplina
    {
        $disciplina = Disciplina::findOrFail($id);
        $disciplina->update([
            'nombre'      => mb_strtoupper(trim((string) $datos['nombre']), 'UTF-8'),
            'descripcion' => isset($datos['descripcion']) && trim((string) $datos['descripcion']) !== ''
                ? trim((string) $datos['descripcion'])
                : null,
            'activo'      => (bool) ($datos['activo'] ?? true),
        ]);

        $this->limpiarCachesCatalogo();

        return $disciplina->fresh();
    }

    /**
     * Evita registrar profesores duplicados con el mismo nombre completo normalizado.
     */
    protected function validarNombreProfesorUnico(string $nombres, string $paterno, string $materno, ?int $ignorarInstructorId): void
    {
        $objetivo = preg_replace('/\s+/', ' ', mb_strtoupper(trim("{$nombres} {$paterno} {$materno}"), 'UTF-8'));
        if ($objetivo === '') {
            return;
        }

        $duplicado = Instructor::with('persona:id,nombres,paterno,materno')
            ->when($ignorarInstructorId !== null, fn($q) => $q->where('id', '!=', $ignorarInstructorId))
            ->get()
            ->first(function (Instructor $inst) use ($objetivo) {
                $actual = preg_replace('/\s+/', ' ', mb_strtoupper(trim((string) ($inst->persona?->nombre_completo ?? '')), 'UTF-8'));
                return $actual === $objetivo;
            });

        if ($duplicado) {
            $estado = strtoupper((string) ($duplicado->estado ?? 'ACTIVO'));
            throw new \Exception(
                "Ya existe un profesor registrado con el nombre {$objetivo} (estado: {$estado}). Edite el registro existente en lugar de crear un duplicado."
            );
        }
    }

    protected function limpiarCachesCatalogo(): void
    {
        Cache::forget('ventanilla_disciplinas');
        Cache::forget('ventanilla_tarifas');
        Cache::forget('ventanilla_horarios');
        Cache::forget('cajas_stats_' . now()->toDateString());
        Cache::forget('admin_dashboard_stats');
        Cache::forget('cajas_tarifas_resumen_disciplinas');
    }
}
