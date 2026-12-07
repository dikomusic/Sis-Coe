<?php

namespace App\Modules\Cajas\Services;

use App\Modules\Cajas\DTOs\CrearInscripcionDTO;
use App\Modules\Cajas\Contracts\InscripcionRepositoryInterface;
use App\Modules\Cajas\Contracts\HorarioCursoRepositoryInterface;
use App\Modules\Cajas\Contracts\PersonaRepositoryInterface;
use App\Models\ComprobanteDetalle;
use App\Models\ComprobantePago;
use App\Models\Inscripcion;
use App\Models\TarjetaInscripcion;
use App\Models\Tarifa;
use App\Models\HorarioCurso;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class InscripcionService
{
    public function __construct(
        protected InscripcionRepositoryInterface $inscripcionRepo,
        protected HorarioCursoRepositoryInterface $horarioRepo,
        protected PersonaRepositoryInterface $personaRepo,
        protected TarjetaQrService $qrService
    ) {}

    /**
     * Procesar la inscripción individual creando 1 cabecera comprobantes_pago + 1 comprobante_detalles (NDB).
     */
    public function registrarInscripcion(CrearInscripcionDTO $dto): Inscripcion
    {
        return DB::transaction(function () use ($dto) {
            // 1. Validar Horario y Cupos
            $horario = HorarioCurso::findOrFail($dto->horarioCursoId);
            if (!$horario->tieneCupo()) {
                throw new Exception("El horario seleccionado ya no tiene cupos disponibles ({$horario->inscritos_count}/{$horario->capacidad_maxima}).");
            }

            // 2. Fechas de vigencia y clases reales según modalidad
            $fechaInicio = Carbon::parse($dto->fechaInicio);
            $fechaFin = $dto->fechaFin ? Carbon::parse($dto->fechaFin) : (clone $fechaInicio)->addDays(30);
            if ($fechaFin->lt($fechaInicio)) {
                throw new Exception('La fecha de vencimiento no puede ser anterior a la fecha de inicio.');
            }

            $tarifa = Tarifa::with('modalidad')->find($dto->tarifaId);
            $asistenciasPermitidas = max(1, (int) ($tarifa?->modalidad?->cantidad_clases ?? 12));

            // 3. Código único de inscripción
            $year = date('Y');
            $ultimoId = Inscripcion::max('id') ?? 0;
            $codigoInscripcion = "INS-{$year}-" . str_pad($ultimoId + 1, 5, '0', STR_PAD_LEFT);

            // 4. Crear Inscripción
            $inscripcion = Inscripcion::create([
                'codigo_inscripcion' => $codigoInscripcion,
                'persona_id' => $dto->personaId,
                'horario_curso_id' => $dto->horarioCursoId,
                'tarifa_id' => $dto->tarifaId,
                'fecha_inscripcion' => now()->toDateString(),
                'fecha_inicio' => $fechaInicio->toDateString(),
                'fecha_fin' => $fechaFin->toDateString(),
                'estado' => 'ACTIVA',
                'usuario_creador_id' => $dto->cajeroId,
            ]);

            // 5. Calcular importes
            $montoDescuento = round(($dto->importeBase * ($dto->descuentoPorcentaje / 100)), 2);
            $importeFinalCalculado = round(max(0, $dto->importeBase - $montoDescuento), 2);

            // 6. Crear Cabecera Comprobante + Detalle (NDB 1:N)
            $tipoComprobante = $importeFinalCalculado == 0.0
                ? 'EXONERADO'
                : (str_starts_with(strtoupper($dto->numeroFactura), 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

            $metodoPagoFinal = $importeFinalCalculado == 0.0
                ? 'EXONERADO'
                : (in_array($dto->metodoPago, ['EFECTIVO', 'QR'], true) ? $dto->metodoPago : 'EFECTIVO');

            $comprobante = ComprobantePago::create([
                'numero_factura' => $dto->numeroFactura,
                'tipo_comprobante' => $tipoComprobante,
                'metodo_pago' => $metodoPagoFinal,
                'fecha_pago' => now(),
                'subtotal_base' => $dto->importeBase,
                'total_descuento' => $montoDescuento,
                'total_cobrado' => $importeFinalCalculado,
                'cajero_id' => $dto->cajeroId,
            ]);

            ComprobanteDetalle::create([
                'comprobante_id' => $comprobante->id,
                'inscripcion_id' => $inscripcion->id,
                'importe_base' => $dto->importeBase,
                'porcentaje_descuento' => $dto->descuentoPorcentaje,
                'monto_descuento' => $montoDescuento,
                'importe_final' => $importeFinalCalculado,
                'tipo_beneficio' => $dto->tipoBeneficio ?? 'NINGUNO',
                'motivo_descuento' => $dto->motivoDescuento,
                'autorizacion_descuento' => $dto->autorizacionDescuento,
            ]);

            // 7. Generar Tarjeta Física con QR
            $tarjeta = TarjetaInscripcion::create([
                'inscripcion_id' => $inscripcion->id,
                'codigo_tarjeta' => $this->qrService->generarCodigoTarjeta(),
                'codigo_qr' => $this->qrService->generarTokenQr(),
                'fecha_emision' => now()->toDateString(),
                'fecha_vencimiento' => $fechaFin->toDateString(),
                'asistencias_permitidas' => $asistenciasPermitidas,
                'asistencias_utilizadas' => 0,
                'estado' => 'ACTIVA',
                'reimpresiones_count' => 0,
            ]);

            $this->qrService->inicializarCasillasAsistencia($tarjeta, $asistenciasPermitidas);

            return $inscripcion->load([
                'persona',
                'horarioCurso.disciplina',
                'horarioCurso.ambiente',
                'horarioCurso.nivel',
                'horarioCurso.instructores.persona',
                'tarifa.modalidad',
                'pago.comprobante',
                'tarjeta.asistencias'
            ]);
        });
    }

    /**
     * Calcular desglose de tarifa para una persona según su tipo.
     */
    public function calcularTarifa(int $personaId, int $tarifaId): array
    {
        $persona = $this->personaRepo->buscarPorId($personaId);
        $tarifa = Tarifa::findOrFail($tarifaId);

        $montoBase = (float) $tarifa->costo;
        $descuentoPorcentaje = 0;
        $tipoBeneficio = 'NINGUNO';

        if ($persona) {
            if ($persona->esSocioTitular()) {
                $tipoBeneficio = 'SOCIO_TITULAR';
            } elseif ($persona->esBeneficiario()) {
                $tipoBeneficio = 'BENEFICIARIO_FAMILIAR';
            } else {
                $tipoBeneficio = 'PARTICULAR';
            }
        }

        $montoDescuento = round($montoBase * ($descuentoPorcentaje / 100), 2);
        $montoFinal = round($montoBase - $montoDescuento, 2);

        return [
            'tarifa_id' => $tarifa->id,
            'nombre_tarifa' => $tarifa->nombre,
            'monto_base' => $montoBase,
            'descuento_porcentaje' => $descuentoPorcentaje,
            'monto_descuento' => $montoDescuento,
            'monto_final' => $montoFinal,
            'tipo_beneficio' => $tipoBeneficio,
        ];
    }

    /**
     * Procesar un lote de inscripciones (hermanos o múltiples horas) bajo 1 SOLO ComprobantePago (NDB 1:N).
     */
    public function registrarLoteInscripciones(array $items, int $cajeroId, string $numeroFacturaBase, string $metodoPago = 'EFECTIVO'): array
    {
        $metodoNormalizado = strtoupper(trim($metodoPago));
        if (!in_array($metodoNormalizado, ['EFECTIVO', 'QR', 'EXONERADO'], true)) {
            $metodoNormalizado = 'EFECTIVO';
        }

        return DB::transaction(function () use ($items, $cajeroId, $numeroFacturaBase, $metodoNormalizado) {
            $inscripcionesGeneradas = [];
            $tarjetasGeneradas = [];
            $subtotalBaseLote = 0.0;
            $totalDescuentoLote = 0.0;
            $totalCobradoLote = 0.0;

            // 1. Crear 1 única cabecera comprobantes_pago para todo el lote
            $comprobante = ComprobantePago::create([
                'numero_factura' => trim($numeroFacturaBase),
                'tipo_comprobante' => str_starts_with(strtoupper(trim($numeroFacturaBase)), 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA',
                'metodo_pago' => $metodoNormalizado,
                'fecha_pago' => now(),
                'subtotal_base' => 0,
                'total_descuento' => 0,
                'total_cobrado' => 0,
                'cajero_id' => $cajeroId,
            ]);

            foreach ($items as $index => $item) {
                $personaId = (int) $item['persona_id'];
                $horarioCursoId = (int) $item['horario_curso_id'];
                $tarifaId = (int) $item['tarifa_id'];
                $fechaInicioStr = $item['fecha_inicio'] ?? now()->toDateString();
                $importeBase = (float) ($item['importe_base'] ?? 0);
                $descuentoPorcentaje = (float) ($item['descuento_porcentaje'] ?? 0);
                $motivoDescuento = $item['motivo_descuento'] ?? null;
                $autorizacionDescuento = $item['autorizacion_descuento'] ?? null;
                $tipoBeneficio = $item['tipo_beneficio'] ?? 'PARTICULAR';

                // Validar horario y cupos
                $horario = HorarioCurso::findOrFail($horarioCursoId);
                if (!$horario->tieneCupo()) {
                    throw new Exception("El horario seleccionado para el ítem #" . ($index + 1) . " ya no tiene cupos disponibles.");
                }

                // Fechas de vigencia y clases reales
                $fechaInicio = Carbon::parse($fechaInicioStr);
                $fechaFin = !empty($item['fecha_fin']) ? Carbon::parse($item['fecha_fin']) : (clone $fechaInicio)->addDays(30);
                if ($fechaFin->lt($fechaInicio)) {
                    throw new Exception("La fecha de vencimiento del ítem #" . ($index + 1) . " no puede ser anterior a la fecha de inicio.");
                }
                $tarifaItem = Tarifa::with('modalidad')->find($tarifaId);
                $asistenciasPermitidas = max(1, (int) ($tarifaItem?->modalidad?->cantidad_clases ?? 12));

                // Código de inscripción
                $year = date('Y');
                $ultimoId = Inscripcion::max('id') ?? 0;
                $codigoInscripcion = "INS-{$year}-" . str_pad($ultimoId + 1, 5, '0', STR_PAD_LEFT);

                // Crear inscripción
                $inscripcion = Inscripcion::create([
                    'codigo_inscripcion' => $codigoInscripcion,
                    'persona_id' => $personaId,
                    'horario_curso_id' => $horarioCursoId,
                    'tarifa_id' => $tarifaId,
                    'fecha_inscripcion' => now()->toDateString(),
                    'fecha_inicio' => $fechaInicio->toDateString(),
                    'fecha_fin' => $fechaFin->toDateString(),
                    'estado' => 'ACTIVA',
                    'usuario_creador_id' => $cajeroId,
                ]);

                // Calcular importes de la línea (soporta monto de descuento exacto para Tarifas Beneficiario / U.E.E.)
                if (isset($item['monto_descuento']) && is_numeric($item['monto_descuento']) && (float) $item['monto_descuento'] >= 0) {
                    $montoDescuento = round(min($importeBase, (float) $item['monto_descuento']), 2);
                    $descuentoPorcentaje = $importeBase > 0 ? round(($montoDescuento / $importeBase) * 100, 2) : 0;
                } else {
                    $montoDescuento = round(($importeBase * ($descuentoPorcentaje / 100)), 2);
                }
                $importeFinalCalculado = round(max(0, $importeBase - $montoDescuento), 2);

                $subtotalBaseLote += $importeBase;
                $totalDescuentoLote += $montoDescuento;
                $totalCobradoLote += $importeFinalCalculado;

                // Registrar línea en comprobante_detalles vinculada a la única cabecera
                ComprobanteDetalle::create([
                    'comprobante_id' => $comprobante->id,
                    'inscripcion_id' => $inscripcion->id,
                    'importe_base' => $importeBase,
                    'porcentaje_descuento' => $descuentoPorcentaje,
                    'monto_descuento' => $montoDescuento,
                    'importe_final' => $importeFinalCalculado,
                    'tipo_beneficio' => $tipoBeneficio,
                    'motivo_descuento' => $motivoDescuento,
                    'autorizacion_descuento' => $autorizacionDescuento,
                ]);

                // Generar Tarjeta Física con QR
                $tarjeta = TarjetaInscripcion::create([
                    'inscripcion_id' => $inscripcion->id,
                    'codigo_tarjeta' => $this->qrService->generarCodigoTarjeta(),
                    'codigo_qr' => $this->qrService->generarTokenQr(),
                    'fecha_emision' => now()->toDateString(),
                    'fecha_vencimiento' => $fechaFin->toDateString(),
                    'asistencias_permitidas' => $asistenciasPermitidas,
                    'asistencias_utilizadas' => 0,
                    'estado' => 'ACTIVA',
                    'reimpresiones_count' => 0,
                ]);

                $this->qrService->inicializarCasillasAsistencia($tarjeta, $asistenciasPermitidas);

                $inscripcion->load(['persona', 'horarioCurso.disciplina', 'horarioCurso.instructores.persona']);

                $inscripcionesGeneradas[] = $inscripcion;
                $tarjetasGeneradas[] = [
                    'tarjeta_id' => $tarjeta->id,
                    'codigo_tarjeta' => $tarjeta->codigo_tarjeta,
                    'alumno' => $inscripcion->persona->nombre_completo,
                    'disciplina' => $inscripcion->horarioCurso->disciplina?->nombre ?? 'Curso',
                    'horario' => substr($inscripcion->horarioCurso->hora_inicio, 0, 5) . ' - ' . substr($inscripcion->horarioCurso->hora_fin, 0, 5) . ' (' . $inscripcion->horarioCurso->dias_resumen . ')',
                    'vence' => $fechaFin->format('d/m/Y'),
                    'clases' => $asistenciasPermitidas,
                    'url' => route('cajas.tarjeta', ['id' => $tarjeta->id]),
                ];
            }

            // Actualizar totales exactos en la cabecera del comprobante
            $metodoFinal = $totalCobradoLote == 0.0
                ? 'EXONERADO'
                : ($metodoNormalizado === 'EXONERADO' ? 'EFECTIVO' : $metodoNormalizado);

            $comprobante->update([
                'subtotal_base' => round($subtotalBaseLote, 2),
                'total_descuento' => round($totalDescuentoLote, 2),
                'total_cobrado' => round($totalCobradoLote, 2),
                'tipo_comprobante' => $totalCobradoLote == 0.0 ? 'EXONERADO' : $comprobante->tipo_comprobante,
                'metodo_pago' => $metodoFinal,
            ]);

            return [
                'comprobante_id' => $comprobante->id,
                'total_inscripciones' => count($inscripcionesGeneradas),
                'total_cobrado' => round($totalCobradoLote, 2),
                'numero_factura' => $comprobante->numero_factura,
                'metodo_pago' => $metodoFinal,
                'inscripciones' => $inscripcionesGeneradas,
                'tarjetas' => $tarjetasGeneradas,
            ];
        });
    }
}
