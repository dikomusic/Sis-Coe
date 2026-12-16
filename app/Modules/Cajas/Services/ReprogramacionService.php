<?php

namespace App\Modules\Cajas\Services;

use App\Models\HorarioCurso;
use App\Models\Reprogramacion;
use App\Models\TarjetaInscripcion;
use App\Modules\Cajas\DTOs\GuardarReprogramacionDTO;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class ReprogramacionService
{
    public function listarRecientes(int $perPage = 15)
    {
        return Reprogramacion::with([
            'inscripcion.persona',
            'inscripcion.horarioCurso.disciplina',
            'inscripcion.horarioCurso.instructores.persona',
            'inscripcion.tarjeta',
            'personaAnterior',
            'personaNueva',
            'horarioAnterior.disciplina',
            'horarioAnterior.instructores.persona',
            'horarioNuevo.disciplina',
            'horarioNuevo.instructores.persona',
            'usuario:id,name',
        ])
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Buscar tarjetas elegibles para reprogramación (excluye ANULADAS).
     */
    public function buscarTarjetasElegibles(string $termino): array
    {
        $q = trim($termino);
        if (strlen($q) < 2) {
            return [];
        }

        return TarjetaInscripcion::with([
            'inscripcion.persona',
            'inscripcion.horarioCurso.disciplina',
            'inscripcion.horarioCurso.instructores.persona',
            'inscripcion.pago.comprobante',
            'inscripcion.reprogramaciones',
        ])
            ->where('estado', '!=', 'ANULADA')
            ->whereHas('inscripcion', function ($iq) use ($q) {
                $iq->where('estado', '!=', 'ANULADA')
                    ->where(function ($sub) use ($q) {
                        $sub->where('codigo_inscripcion', 'ilike', "%{$q}%")
                            ->orWhereHas('persona', function ($pq) use ($q) {
                                $pq->where('ci', 'ilike', "%{$q}%")
                                    ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$q}%"])
                                    ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$q}%"]);
                            })
                            ->orWhereHas('pago.comprobante', fn($cq) => $cq->where('numero_factura', 'ilike', "%{$q}%"));
                    });
            })
            ->orWhere(function ($tq) use ($q) {
                $tq->where('estado', '!=', 'ANULADA')
                    ->where('codigo_tarjeta', 'ilike', "%{$q}%");
            })
            ->latest('id')
            ->limit(15)
            ->get()
            ->filter(fn(TarjetaInscripcion $t) => $t->inscripcion !== null && $t->inscripcion->estado !== 'ANULADA')
            ->map(function (TarjetaInscripcion $t) {
                $ins = $t->inscripcion;
                $hor = $ins->horarioCurso;
                $asistUsadas = (int) ($t->asistencias_utilizadas ?? 0);
                $yaCambioHorario = $ins->reprogramaciones->contains(
                    fn($r) => $r->tipo_reprogramacion === 'CAMBIO_HORARIO_DOCENTE'
                );

                return [
                    'tarjeta_id'             => $t->id,
                    'codigo_tarjeta'         => $t->codigo_tarjeta,
                    'estado'                 => $t->estado,
                    'persona_id'             => $ins->persona_id,
                    'alumno'                 => $ins->persona?->nombre_completo ?? 'SIN NOMBRE',
                    'ci'                     => $ins->persona?->ci_completo ?? 'S/CI',
                    'disciplina'             => $hor?->disciplina?->nombre ?? 'CURSO',
                    'horario_curso_id'       => $ins->horario_curso_id,
                    'horario_str'            => $hor ? (substr($hor->hora_inicio, 0, 5) . ' - ' . substr($hor->hora_fin, 0, 5)) : '-',
                    'profesor'               => $hor?->nombre_instructores ?? '-',
                    'factura'                => $ins->pago?->comprobante?->numero_factura ?? '-',
                    'fecha_vencimiento'      => $t->fecha_vencimiento?->format('Y-m-d'),
                    'fecha_vencimiento_fmt'  => $t->fecha_vencimiento?->format('d/m/Y') ?? '-',
                    'asistencias_permitidas' => (int) $t->asistencias_permitidas,
                    'asistencias_utilizadas' => $asistUsadas,
                    'puede_cambiar_titular'  => ($asistUsadas === 0),
                    'ya_cambio_horario'      => $yaCambioHorario,
                    'puede_cambiar_horario'  => !$yaCambioHorario,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Ejecuta la reprogramación sobre la misma tarjeta (Extensión de fecha o Cambio de Titular/Horario/Profesor).
     * Requiere Hoja de Ruta aprobada por Gerencia + Evidencia adjunta.
     */
    public function reprogramarTarjeta(GuardarReprogramacionDTO $dto): Reprogramacion
    {
        return DB::transaction(function () use ($dto) {
            $tarjeta = TarjetaInscripcion::with('inscripcion')->findOrFail($dto->tarjetaInscripcionId);
            $inscripcion = $tarjeta->inscripcion;

            if (!$inscripcion || $tarjeta->estado === 'ANULADA' || $inscripcion->estado === 'ANULADA') {
                throw new Exception('No se puede reprogramar una tarjeta o inscripción ANULADA.');
            }

            $fechaAnterior = $tarjeta->fecha_vencimiento
                ? $tarjeta->fecha_vencimiento->toDateString()
                : now()->toDateString();

            $personaAnteriorId = $inscripcion->persona_id;
            $horarioAnteriorId = $inscripcion->horario_curso_id;
            $personaNuevaId = null;
            $horarioNuevoId = null;

            if ($dto->tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO') {
                // Regla COE: solo se permite cambio de titular si el alumno NO asistió a ninguna clase (0 asistencias)
                if ((int) ($tarjeta->asistencias_utilizadas ?? 0) > 0) {
                    throw new Exception('Solo se permite cambio de titular cuando el alumno no asistió a ninguna clase (0 asistencias utilizadas).');
                }

                if (!$dto->nuevoTitularId || !$dto->nuevoHorarioId) {
                    throw new Exception('Debe seleccionar tanto el nuevo titular como el nuevo horario/profesor.');
                }

                // Validar cupo en el nuevo horario si cambia de turno
                if ($dto->nuevoHorarioId !== $horarioAnteriorId) {
                    $nuevoHorario = HorarioCurso::findOrFail($dto->nuevoHorarioId);
                    if (!$nuevoHorario->tieneCupo()) {
                        throw new Exception('El nuevo horario seleccionado no tiene cupos disponibles.');
                    }
                }

                $nuevaFecha = $dto->nuevaFechaVencimiento
                    ? Carbon::parse($dto->nuevaFechaVencimiento)->toDateString()
                    : $fechaAnterior;

                if ($nuevaFecha < $fechaAnterior) {
                    throw new Exception("La nueva fecha ({$nuevaFecha}) no puede ser anterior al vencimiento actual ({$fechaAnterior}).");
                }

                $personaNuevaId = $dto->nuevoTitularId;
                $horarioNuevoId = $dto->nuevoHorarioId;

                $inscripcion->persona_id = $personaNuevaId;
                $inscripcion->horario_curso_id = $horarioNuevoId;
                $inscripcion->fecha_fin = $nuevaFecha;
                $inscripcion->estado = 'ACTIVA';
                $inscripcion->save();
            } elseif ($dto->tipoReprogramacion === 'CAMBIO_HORARIO_DOCENTE') {
                // Regla COE: el cambio de docente y horario se permite UNA SOLA VEZ por inscripción y SOLO si hay cupos
                $yaRealizoCambio = Reprogramacion::where('inscripcion_id', $inscripcion->id)
                    ->where('tipo_reprogramacion', 'CAMBIO_HORARIO_DOCENTE')
                    ->exists();

                if ($yaRealizoCambio) {
                    throw new Exception('Esta tarjeta ya utilizó su único cambio permitido de horario y docente (máximo 1 vez por inscripción).');
                }

                if (!$dto->nuevoHorarioId) {
                    throw new Exception('Debe seleccionar el nuevo horario y docente.');
                }

                if ($dto->nuevoHorarioId === $horarioAnteriorId) {
                    throw new Exception('Seleccione un horario o docente distinto al actual.');
                }

                $nuevoHorario = HorarioCurso::findOrFail($dto->nuevoHorarioId);
                if (!$nuevoHorario->tieneCupo()) {
                    throw new Exception("El nuevo horario seleccionado no tiene cupos disponibles ({$nuevoHorario->inscritos_count}/{$nuevoHorario->capacidad_maxima}).");
                }

                $nuevaFecha = $dto->nuevaFechaVencimiento
                    ? Carbon::parse($dto->nuevaFechaVencimiento)->toDateString()
                    : $fechaAnterior;

                if ($nuevaFecha < $fechaAnterior) {
                    throw new Exception("La nueva fecha ({$nuevaFecha}) no puede ser anterior al vencimiento actual ({$fechaAnterior}).");
                }

                $horarioNuevoId = $dto->nuevoHorarioId;
                $inscripcion->horario_curso_id = $horarioNuevoId;
                $inscripcion->fecha_fin = $nuevaFecha;
                $inscripcion->estado = 'ACTIVA';
                $inscripcion->save();
            } else {
                // EXTENSION_FECHA (sin límite de días ni cantidad, respaldado por Gerencia)
                if (!$dto->nuevaFechaVencimiento) {
                    throw new Exception('Debe indicar la nueva fecha de vencimiento.');
                }

                $nuevaFecha = Carbon::parse($dto->nuevaFechaVencimiento)->toDateString();
                if ($nuevaFecha <= $fechaAnterior) {
                    throw new Exception("La nueva fecha de vencimiento ({$nuevaFecha}) debe ser posterior al vencimiento actual ({$fechaAnterior}).");
                }

                $inscripcion->fecha_fin = $nuevaFecha;
                $inscripcion->estado = 'ACTIVA';
                $inscripcion->save();
            }

            // Actualizar la misma tarjeta física
            $tarjeta->fecha_vencimiento = $nuevaFecha;
            $tarjeta->estado = 'ACTIVA';
            $tarjeta->save();

            // Registrar auditoría completa en reprogramaciones
            return Reprogramacion::create([
                'inscripcion_id'             => $inscripcion->id,
                'tipo_reprogramacion'        => $dto->tipoReprogramacion,
                'fecha_anterior_vencimiento' => $fechaAnterior,
                'nueva_fecha_vencimiento'    => $nuevaFecha,
                'clases_reprogramadas'       => max(0, (int) $tarjeta->asistencias_permitidas - (int) $tarjeta->asistencias_utilizadas),
                'motivo'                     => $dto->motivo,
                'hoja_ruta'                  => $dto->hojaRuta,
                'evidencia_archivo'          => $dto->evidenciaArchivo,
                'persona_anterior_id'        => $personaAnteriorId,
                'persona_nueva_id'           => $personaNuevaId,
                'horario_anterior_id'        => $horarioAnteriorId,
                'horario_nuevo_id'           => $horarioNuevoId,
                'autorizado_por'             => $dto->autorizadoPor,
                'usuario_id'                 => $dto->usuarioId,
            ]);
        });
    }
}
