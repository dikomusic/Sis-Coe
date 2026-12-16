<?php

namespace App\Modules\Cajas\Services;

use App\Models\ComprobanteDetalle;
use App\Models\ComprobantePago;
use App\Models\Disciplina;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TarjetaInscripcion;
use App\Models\User;
use App\Modules\Cajas\Contracts\PersonaRepositoryInterface;
use App\Modules\Cajas\DTOs\ClienteVentanillaDTO;
use App\Modules\Cajas\DTOs\RegistrarParticularDTO;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClienteVentanillaService
{
    public function __construct(
        protected PersonaRepositoryInterface $personaRepo
    ) {}

    /**
     * Buscar personas por CI, nombre o apellido y retornar payloads operativos limpios.
     */
    public function buscarClientes(string $termino, int $limite = 15): array
    {
        $terminoLimpio = trim($termino);
        if (strlen($terminoLimpio) < 2) {
            return [];
        }

        return $this->personaRepo
            ->buscarPorCiONombre($terminoLimpio, $limite)
            ->map(fn(Persona $p) => $this->construirDTO($p)->toArray())
            ->values()
            ->all();
    }

    /**
     * Resolver cliente preseleccionado desde query string (persona_id o search por CI).
     */
    public function resolverPreseleccion(?int $personaId, ?string $ci): ?array
    {
        $persona = null;

        if ($personaId) {
            $persona = $this->personaRepo->buscarPorId($personaId);
        } elseif ($ci && trim($ci) !== '') {
            $persona = $this->personaRepo->buscarPorCiExacto($ci);
        }

        return $persona ? $this->construirDTO($persona)->toArray() : null;
    }

    /**
     * Registrar un nuevo alumno particular y devolver su DTO operativo.
     */
    public function registrarParticularRapido(RegistrarParticularDTO $dto): array
    {
        $persona = $this->personaRepo->crearParticular($dto);

        return $this->construirDTO($persona)->toArray();
    }

    /**
     * Obtener el Expediente Único del Cliente (excluyendo anulados de sus totales contables).
     */
    public function obtenerExpediente(int $personaId): array
    {
        $alumno = Persona::with(['socio.gradoMilitar', 'beneficiario', 'particular'])->findOrFail($personaId);

        $inscripciones = Inscripcion::where('persona_id', $personaId)
            ->with([
                'horarioCurso.disciplina',
                'horarioCurso.ambiente',
                'horarioCurso.nivel',
                'horarioCurso.instructores.persona',
                'tarifa.modalidad',
                'pago.comprobante.detalles.inscripcion.persona',
                'pago.comprobante.detalles.inscripcion.horarioCurso.disciplina',
                'tarjeta',
                'reprogramaciones',
            ])
            ->orderByDesc('id')
            ->get();

        $vigentesOFinalizadas = $inscripciones->filter(function (Inscripcion $ins) {
            return $ins->estado !== 'ANULADA' && !($ins->pago?->comprobante?->estaAnulado() ?? false);
        });

        $totalInscripciones = $vigentesOFinalizadas->count();
        $totalAnuladas = $inscripciones->count() - $totalInscripciones;
        $totalInvertido = (float) $vigentesOFinalizadas->sum(fn(Inscripcion $i) => (float) ($i->pago?->importe_final ?? 0));
        $disciplinasTomadas = $vigentesOFinalizadas
            ->map(fn(Inscripcion $i) => $i->horarioCurso?->disciplina?->nombre)
            ->filter()
            ->unique()
            ->values();
        $primeraInscripcion = $vigentesOFinalizadas->sortBy('id')->first();
        $ultimaInscripcion = $vigentesOFinalizadas->first();
        $hoy = now()->toDateString();
        $cursosActivosCount = $inscripciones->filter(function (Inscripcion $ins) use ($hoy) {
            if ($ins->estado !== 'ACTIVA') return false;
            if ($ins->pago?->comprobante?->estaAnulado()) return false;
            return !$ins->fecha_fin || $ins->fecha_fin->toDateString() >= $hoy;
        })->count();

        return [
            'alumno'             => $alumno,
            'inscripciones'      => $inscripciones,
            'totalInscripciones' => $totalInscripciones,
            'totalAnuladas'      => $totalAnuladas,
            'cursosActivosCount' => $cursosActivosCount,
            'totalInvertido'     => $totalInvertido,
            'disciplinasTomadas' => $disciplinasTomadas,
            'primeraInscripcion' => $primeraInscripcion,
            'ultimaInscripcion'  => $ultimaInscripcion,
        ];
    }

    /**
     * Actualización rápida de datos básicos del cliente desde caja (en MAYÚSCULAS, CI opcional).
     * Para PARTICULAR permite corregir nombres, apellidos, CI, celular y dirección.
     * Para SOCIO/BENEFICIARIO solo permite actualizar datos de contacto (celular y dirección).
     */
    public function actualizarDatosBasicos(int $personaId, array $datos): Persona
    {
        return DB::transaction(function () use ($personaId, $datos) {
            $persona = Persona::findOrFail($personaId);

            $update = [];
            if (array_key_exists('telf_cel', $datos)) {
                $update['telf_cel'] = $datos['telf_cel'];
            }
            if (array_key_exists('direccion', $datos)) {
                $update['direccion'] = $datos['direccion'];
            }

            if (strtoupper((string) $persona->tipo_persona) === 'PARTICULAR') {
                if (array_key_exists('nombres', $datos) && !empty($datos['nombres'])) {
                    $update['nombres'] = $datos['nombres'];
                }
                if (array_key_exists('paterno', $datos)) {
                    $update['paterno'] = $datos['paterno'];
                }
                if (array_key_exists('materno', $datos)) {
                    $update['materno'] = $datos['materno'];
                }
                if (array_key_exists('ci', $datos)) {
                    $update['ci'] = $datos['ci'];
                }
            }

            $persona->update($update);

            return $persona->fresh();
        });
    }

    /**
     * Retiro / Baja de 1 inscripción según regla real del COE:
     * 1. Da de baja la inscripción retirada y su tarjeta (libera cupo del horario).
     * 2. Calcula el proporcional por clases asistidas (Total pagado - clases que vino = devolución).
     * 3. Anula la factura original completa.
     * 4. Si quedan otras inscripciones activas en la misma factura O monto retenido > 0 por clases asistidas,
     *    emite UNA NUEVA FACTURA por (otras inscripciones vigentes + monto retenido) y re-vincula las tarjetas activas.
     */
    public function anularInscripcionIndividual(
        int $inscripcionId,
        string $motivo,
        int $usuarioId,
        int $clasesAsistidas = 0,
        ?float $montoRetenidoManual = null,
        ?string $nuevaFactura = null
    ): array {
        return DB::transaction(function () use (
            $inscripcionId,
            $motivo,
            $usuarioId,
            $clasesAsistidas,
            $montoRetenidoManual,
            $nuevaFactura
        ) {
            $inscripcion = Inscripcion::with([
                'persona',
                'tarjeta',
                'tarifa.modalidad',
                'horarioCurso.disciplina',
                'pago.comprobante.detalles.inscripcion.tarjeta',
            ])->findOrFail($inscripcionId);

            if ($inscripcion->estado === 'ANULADA') {
                throw new Exception('Esta inscripción ya se encuentra anulada.');
            }

            $motivoLimpio = trim($motivo);
            if ($motivoLimpio === '') {
                throw new Exception('Debe indicar el motivo del retiro.');
            }

            $detalleRetirado = $inscripcion->pago;
            $comprobanteOriginal = $detalleRetirado?->comprobante;

            $clasesTotales = max(
                1,
                (int) ($inscripcion->tarjeta?->asistencias_permitidas
                    ?? $inscripcion->tarifa?->modalidad?->cantidad_clases
                    ?? 12)
            );
            $clasesUsadas = max(0, min($clasesAsistidas, $clasesTotales));
            $importePagado = (float) ($detalleRetirado?->importe_final ?? 0);

            // Cálculo proporcional automático: (importe / clases_totales) * clases_asistidas (o ajuste manual validado)
            if ($montoRetenidoManual !== null) {
                $montoRetenido = round(min($importePagado, max(0.0, $montoRetenidoManual)), 2);
            } else {
                $montoRetenido = $clasesUsadas > 0
                    ? round(($importePagado / $clasesTotales) * $clasesUsadas, 2)
                    : 0.0;
            }
            $montoDevolver = round(max(0.0, $importePagado - $montoRetenido), 2);

            // Otras inscripciones ACTIVAS dentro de la misma factura original
            $detallesRestantes = collect();
            if ($comprobanteOriginal && !$comprobanteOriginal->estaAnulado()) {
                $detallesRestantes = $comprobanteOriginal->detalles->filter(function (ComprobanteDetalle $det) use ($inscripcion) {
                    return $det->inscripcion_id !== $inscripcion->id
                        && $det->inscripcion
                        && $det->inscripcion->estado !== 'ANULADA';
                })->values();
            }

            $totalRestantes = round((float) $detallesRestantes->sum('importe_final'), 2);
            $totalNuevaFactura = round($totalRestantes + $montoRetenido, 2);

            $requiereNuevaFactura = $comprobanteOriginal
                && !$comprobanteOriginal->estaAnulado()
                && ($detallesRestantes->isNotEmpty() || $montoRetenido > 0);

            $numeroFacturaLimpio = $nuevaFactura ? mb_strtoupper(trim($nuevaFactura), 'UTF-8') : null;
            if ($requiereNuevaFactura && $totalNuevaFactura > 0 && empty($numeroFacturaLimpio)) {
                throw new Exception(
                    'Debe ingresar el N° de la nueva factura por Bs. ' . number_format($totalNuevaFactura, 2)
                    . ' (para respaldar las inscripciones vigentes y/o clases ya tomadas).'
                );
            }

            // 1. Dar de baja la inscripción retirada y su tarjeta (libera cupo)
            $inscripcion->update(['estado' => 'ANULADA']);
            if ($inscripcion->tarjeta) {
                $inscripcion->tarjeta->update([
                    'estado'                 => 'ANULADA',
                    'asistencias_utilizadas' => max((int) $inscripcion->tarjeta->asistencias_utilizadas, $clasesUsadas),
                ]);
            }

            $nuevoComprobante = null;
            $usuarioNombre = User::where('id', $usuarioId)->value('name') ?? "ID #{$usuarioId}";
            $disciplina = $inscripcion->horarioCurso?->disciplina?->nombre ?? 'DISCIPLINA';
            $alumnoNombre = $inscripcion->persona?->nombre_completo ?? 'ALUMNO';

            // 2. Anular la factura original completa y emitir la nueva factura si corresponde
            if ($comprobanteOriginal && !$comprobanteOriginal->estaAnulado()) {
                $motivoAnulacion = "Retiro de {$alumnoNombre} ({$disciplina}, {$clasesUsadas}/{$clasesTotales} cl. · Retenido Bs. "
                    . number_format($montoRetenido, 2) . ' · Devuelto Bs. ' . number_format($montoDevolver, 2) . "): {$motivoLimpio}";

                $lineaOrig = '[' . now()->format('d/m/Y H:i') . " · {$usuarioNombre}] {$motivoAnulacion}"
                    . ($numeroFacturaLimpio ? " → Refacturado en {$numeroFacturaLimpio}" : '');

                $comprobanteOriginal->update([
                    'estado'           => 'ANULADO',
                    'motivo_anulacion' => mb_substr($motivoAnulacion, 0, 255),
                    'anulado_por'      => $usuarioId,
                    'anulado_en'       => now(),
                    'observacion'      => trim(implode("\n", array_filter([$comprobanteOriginal->observacion, $lineaOrig]))),
                ]);

                if ($requiereNuevaFactura) {
                    $numFinal = $numeroFacturaLimpio ?: ('REC-REF-' . date('YmdHis'));
                    $tipoFinal = $totalNuevaFactura == 0.0
                        ? 'EXONERADO'
                        : (str_starts_with($numFinal, 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

                    $subtotalNuevo = round((float) $detallesRestantes->sum('importe_base') + $montoRetenido, 2);
                    $descuentoNuevo = round((float) $detallesRestantes->sum('monto_descuento'), 2);

                    $nuevoComprobante = ComprobantePago::create([
                        'numero_factura'   => $numFinal,
                        'tipo_comprobante' => $tipoFinal,
                        'estado'           => 'EMITIDO',
                        'fecha_pago'       => now(),
                        'subtotal_base'    => $subtotalNuevo,
                        'total_descuento'  => $descuentoNuevo,
                        'total_cobrado'    => $totalNuevaFactura,
                        'observacion'      => "Refacturación de {$comprobanteOriginal->numero_factura} tras retiro de {$alumnoNombre} ({$disciplina}). Clases tomadas: {$clasesUsadas}/{$clasesTotales}. Devuelto: Bs. " . number_format($montoDevolver, 2),
                        'cajero_id'        => $usuarioId,
                    ]);

                    // Re-vincular las otras inscripciones ACTIVAS al nuevo comprobante (sus tarjetas siguen intactas)
                    foreach ($detallesRestantes as $detActivo) {
                        $detActivo->update(['comprobante_id' => $nuevoComprobante->id]);
                    }

                    // Si hubo monto retenido por las clases ya tomadas, mover su línea ajustada al nuevo comprobante
                    if ($detalleRetirado && $montoRetenido > 0) {
                        $detalleRetirado->update([
                            'comprobante_id'       => $nuevoComprobante->id,
                            'importe_base'         => $montoRetenido,
                            'porcentaje_descuento' => 0,
                            'monto_descuento'      => 0,
                            'importe_final'        => $montoRetenido,
                            'motivo_descuento'     => "Retiro tras {$clasesUsadas}/{$clasesTotales} cl. (Devolución Bs. " . number_format($montoDevolver, 2) . ')',
                        ]);
                    }
                }
            }

            Cache::forget('cajas_stats_' . now()->toDateString());
            Cache::forget('admin_dashboard_stats');
            Cache::forget('ventanilla_horarios');

            return [
                'inscripcion'         => $inscripcion->fresh(['tarjeta', 'horarioCurso.disciplina', 'pago.comprobante']),
                'clases_asistidas'    => $clasesUsadas,
                'clases_totales'      => $clasesTotales,
                'monto_retenido'      => $montoRetenido,
                'monto_devolver'      => $montoDevolver,
                'restantes_count'     => $detallesRestantes->count(),
                'comprobante_anulado' => $comprobanteOriginal?->numero_factura,
                'nuevo_comprobante'   => $nuevoComprobante,
            ];
        });
    }

    /**
     * Cobra la reposición / renovación de tarjeta física perdida por el costo oficial COE: Bs. 20.00.
     * Genera su ComprobantePago + ComprobanteDetalle ('REPOSICION_TARJETA') para que cuadre en Arqueo y Reportes,
     * e incrementa el contador de reimpresiones de la tarjeta.
     */
    public function reponerTarjetaPerdida(
        int $tarjetaId,
        string $numeroFactura,
        ?string $motivo,
        int $usuarioId
    ): array {
        return DB::transaction(function () use ($tarjetaId, $numeroFactura, $motivo, $usuarioId) {
            $tarjeta = TarjetaInscripcion::with(['inscripcion.persona', 'inscripcion.horarioCurso.disciplina'])->findOrFail($tarjetaId);
            $inscripcion = $tarjeta->inscripcion;

            if (!$inscripcion || $tarjeta->estado === 'ANULADA' || $inscripcion->estado === 'ANULADA') {
                throw new Exception('No se puede reponer una tarjeta que se encuentra ANULADA.');
            }

            $costoReposicion = 20.00;
            $numLimpio = mb_strtoupper(trim($numeroFactura), 'UTF-8');
            $tipoComp = str_starts_with($numLimpio, 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA';
            $motivoLimpio = trim((string) ($motivo ?: 'Reposición por pérdida de tarjeta física'));

            $alumnoNombre = $inscripcion->persona?->nombre_completo ?? 'ALUMNO';
            $disciplina = $inscripcion->horarioCurso?->disciplina?->nombre ?? 'CURSO';

            $comprobante = ComprobantePago::create([
                'numero_factura'   => $numLimpio,
                'tipo_comprobante' => $tipoComp,
                'estado'           => 'EMITIDO',
                'fecha_pago'       => now(),
                'subtotal_base'    => $costoReposicion,
                'total_descuento'  => 0,
                'total_cobrado'    => $costoReposicion,
                'observacion'      => "Reposición de tarjeta {$tarjeta->codigo_tarjeta} ({$alumnoNombre} · {$disciplina}) — {$motivoLimpio}",
                'cajero_id'        => $usuarioId,
            ]);

            ComprobanteDetalle::create([
                'comprobante_id'       => $comprobante->id,
                'inscripcion_id'       => $inscripcion->id,
                'importe_base'         => $costoReposicion,
                'porcentaje_descuento' => 0,
                'monto_descuento'      => 0,
                'importe_final'        => $costoReposicion,
                'tipo_beneficio'       => 'REPOSICION_TARJETA',
                'motivo_descuento'     => $motivoLimpio,
            ]);

            $tarjeta->increment('reimpresiones_count');
            Cache::forget('cajas_stats_' . now()->toDateString());
            Cache::forget('admin_dashboard_stats');

            return [
                'tarjeta'     => $tarjeta->fresh(),
                'comprobante' => $comprobante,
                'costo'       => $costoReposicion,
            ];
        });
    }

    /**
     * Directorio de Alumnos con estados reales (ACTIVO / VENCIDO / ANULADO), disciplinas y acciones rápidas.
     */
    public function obtenerPadronAlumnos(
        string $buscar = '',
        string $tipo = 'TODOS',
        string $orden = 'mas_activos',
        string $estado = 'TODOS',
        string $disciplina = ''
    ): array {
        $hoy = now()->toDateString();

        $query = Persona::query()
            ->has('inscripciones')
            ->select('personas.*')
            ->selectSub(
                DB::table('comprobante_detalles as cd')
                    ->join('comprobantes_pago as cp', 'cp.id', '=', 'cd.comprobante_id')
                    ->join('inscripciones as ins', 'ins.id', '=', 'cd.inscripcion_id')
                    ->whereColumn('ins.persona_id', 'personas.id')
                    ->where('cp.estado', 'EMITIDO')
                    ->where('ins.estado', '!=', 'ANULADA')
                    ->selectRaw('COALESCE(SUM(cd.importe_final), 0)'),
                'total_invertido'
            )
            ->withCount([
                'inscripciones as inscripciones_count' => fn($q) => $q->where('estado', '!=', 'ANULADA'),
                'inscripciones as cursos_activos_count' => function ($q) use ($hoy) {
                    $q->where('estado', 'ACTIVA')
                        ->where(function ($fq) use ($hoy) {
                            $fq->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy);
                        });
                },
                'inscripciones as cursos_anulados_count' => fn($q) => $q->where('estado', 'ANULADA'),
            ])
            ->with([
                'inscripciones' => function ($q) {
                    $q->latest('id')
                        ->with(['horarioCurso.disciplina', 'pago.comprobante', 'tarjeta']);
                },
            ]);

        if ($buscar !== '') {
            $buscarLimpio = trim($buscar);
            $palabras = array_filter(explode(' ', preg_replace('/\s+/', ' ', $buscarLimpio)));

            $query->where(function ($q) use ($buscarLimpio, $palabras) {
                $q->where('personas.ci', 'ilike', "%{$buscarLimpio}%")
                    ->orWhereRaw("CONCAT_WS(' ', personas.nombres, personas.paterno, personas.materno) ILIKE ?", ["%{$buscarLimpio}%"])
                    ->orWhereRaw("CONCAT_WS(' ', personas.paterno, personas.materno, personas.nombres) ILIKE ?", ["%{$buscarLimpio}%"])
                    ->orWhere('personas.telf_cel', 'like', "%{$buscarLimpio}%");

                if (count($palabras) > 1) {
                    $q->orWhere(function ($subWords) use ($palabras) {
                        foreach ($palabras as $p) {
                            $subWords->where(function ($pw) use ($p) {
                                $pw->where('personas.ci', 'ilike', "%{$p}%")
                                    ->orWhereRaw("CONCAT_WS(' ', personas.nombres, personas.paterno, personas.materno) ILIKE ?", ["%{$p}%"]);
                            });
                        }
                    });
                }
            });
        }

        if (in_array($tipo, ['SOCIO', 'BENEFICIARIO', 'PARTICULAR'], true)) {
            $query->where('personas.tipo_persona', $tipo);
        }

        if ($estado === 'ACTIVOS') {
            $query->whereHas('inscripciones', function ($q) use ($hoy, $disciplina) {
                $q->where('estado', 'ACTIVA')
                    ->where(function ($fq) use ($hoy) {
                        $fq->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy);
                    });
                if ($disciplina !== '') {
                    $q->whereHas('horarioCurso.disciplina', fn($dq) => $dq->where('nombre', $disciplina));
                }
            });
        } elseif ($estado === 'VENCIDOS') {
            $query->whereDoesntHave('inscripciones', function ($q) use ($hoy) {
                $q->where('estado', 'ACTIVA')
                    ->where(function ($fq) use ($hoy) {
                        $fq->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy);
                    });
            })->whereHas('inscripciones', function ($q) use ($disciplina) {
                $q->where('estado', '!=', 'ANULADA');
                if ($disciplina !== '') {
                    $q->whereHas('horarioCurso.disciplina', fn($dq) => $dq->where('nombre', $disciplina));
                }
            });
        } elseif ($estado === 'ANULADOS') {
            $query->whereHas('inscripciones', function ($q) use ($disciplina) {
                $q->where('estado', 'ANULADA');
                if ($disciplina !== '') {
                    $q->whereHas('horarioCurso.disciplina', fn($dq) => $dq->where('nombre', $disciplina));
                }
            });
        } elseif ($disciplina !== '') {
            $query->whereHas('inscripciones.horarioCurso.disciplina', fn($q) => $q->where('nombre', $disciplina));
        }

        if ($orden === 'alfabetico') {
            $query->orderBy('personas.paterno', 'asc')->orderBy('personas.nombres', 'asc');
        } elseif ($orden === 'recientes') {
            $query->latest('personas.id');
        } elseif ($orden === 'mas_inversion') {
            $query->orderByDesc('total_invertido');
        } else {
            $query->orderByDesc('cursos_activos_count')->orderByDesc('inscripciones_count')->latest('personas.id');
        }

        $alumnos = $query->paginate(20)->withQueryString();

        $totalAlumnosUnicos = Persona::has('inscripciones')->count();
        $totalActivosHoy = Persona::whereHas('inscripciones', function ($q) use ($hoy) {
            $q->where('estado', 'ACTIVA')
                ->where(function ($fq) use ($hoy) {
                    $fq->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy);
                });
        })->count();
        $totalParticularesUnicos = Persona::has('inscripciones')->where('tipo_persona', 'PARTICULAR')->count();
        $totalSociosUnicos = Persona::has('inscripciones')->whereIn('tipo_persona', ['SOCIO', 'BENEFICIARIO'])->count();
        $disciplinasFiltro = Disciplina::where('activo', true)->orderBy('nombre')->pluck('nombre');

        return compact(
            'alumnos',
            'buscar',
            'tipo',
            'orden',
            'estado',
            'disciplina',
            'disciplinasFiltro',
            'totalAlumnosUnicos',
            'totalActivosHoy',
            'totalParticularesUnicos',
            'totalSociosUnicos'
        );
    }

    /**
     * Construir el DTO operativo de ventanilla (sin enlaces de historial innecesarios).
     */
    public function construirDTO(Persona $p): ClienteVentanillaDTO
    {
        $ultimaInscripcion = $p->inscripciones()
            ->with(['tarjeta', 'horarioCurso.disciplina', 'tarifa'])
            ->latest('id')
            ->first();

        $tarjeta = $ultimaInscripcion?->tarjeta;
        $tarjetaValida = $tarjeta ? $tarjeta->esValida() : false;

        $cursosActivos = $p->inscripciones()
            ->where('estado', 'ACTIVA')
            ->where(function ($q) {
                $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now()->toDateString());
            })
            ->with(['horarioCurso.disciplina', 'tarjeta'])
            ->get()
            ->map(fn($ins) => [
                'disciplina' => $ins->horarioCurso?->disciplina?->nombre ?? 'Curso',
                'horario' => $ins->horarioCurso
                    ? (substr($ins->horarioCurso->hora_inicio, 0, 5) . '-' . substr($ins->horarioCurso->hora_fin, 0, 5))
                    : '',
                'vence' => $ins->fecha_fin ? date('d/m/Y', strtotime($ins->fecha_fin)) : '',
                'tarjeta_url' => $ins->tarjeta ? route('cajas.tarjeta', ['id' => $ins->tarjeta->id]) : null,
            ])
            ->values()
            ->all();

        $ultimoHorario = $ultimaInscripcion?->horarioCurso;

        return new ClienteVentanillaDTO(
            id: $p->id,
            nombreCompleto: $p->nombre_completo,
            ci: $p->ci_completo,
            tipoPersona: strtoupper($p->tipo_persona ?? 'PARTICULAR'),
            grado: $p->socioTitular?->grado?->descripcion ?? null,
            telefono: $p->telefono ?? $p->telf_cel,
            esSocio: $p->esSocioTitular(),
            esBeneficiario: $p->esBeneficiario(),
            estaActivo: $tarjetaValida,
            tarjetaActiva: $tarjetaValida,
            tarjetaCodigo: $tarjeta?->codigo_tarjeta,
            tarjetaId: $tarjeta?->id,
            tarjetaUrl: $tarjeta ? route('cajas.tarjeta', ['id' => $tarjeta->id]) : null,
            tarjetaVence: $tarjeta?->fecha_vencimiento ? $tarjeta->fecha_vencimiento->format('d/m/Y') : null,
            diasRestantes: $tarjeta ? $tarjeta->diasRestantes() : 0,
            ultimaDisciplina: $ultimoHorario?->disciplina?->nombre,
            ultimoCurso: $ultimaInscripcion ? [
                'disciplina_id' => $ultimoHorario?->disciplina_id,
                'disciplina_nombre' => $ultimoHorario?->disciplina?->nombre,
                'horario_id' => $ultimaInscripcion->horario_curso_id,
                'horario_str' => $ultimoHorario
                    ? (substr($ultimoHorario->hora_inicio, 0, 5) . ' - ' . substr($ultimoHorario->hora_fin, 0, 5))
                    : null,
                'tarifa_id' => $ultimaInscripcion->tarifa_id,
            ] : null,
            cursosActivos: $cursosActivos,
            nombres: (string) ($p->nombres ?? ''),
            paterno: (string) ($p->paterno ?? ''),
            materno: (string) ($p->materno ?? ''),
            ciRaw: (string) ($p->ci ?? ''),
        );
    }
}
