<?php

namespace App\Modules\Cajas\Services;

use App\Modules\Cajas\DTOs\CrearInscripcionDTO;
use App\Modules\Cajas\DTOs\GuardarLoteInscripcionDTO;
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
            // 1. Validar Horario y Cupos con bloqueo pesimista contra sobreventa
            $horario = HorarioCurso::lockForUpdate()->findOrFail($dto->horarioCursoId);
            if (!$horario->tieneCupo()) {
                throw new Exception("El horario seleccionado ya no tiene cupos disponibles ({$horario->inscritos_count}/{$horario->capacidad_maxima}).");
            }

            // 2. Fechas de vigencia y clases reales según modalidad
            $fechaInicio = Carbon::parse($dto->fechaInicio);
            $fechaFin = $dto->fechaFin ? Carbon::parse($dto->fechaFin) : (clone $fechaInicio)->addDays(30);
            if ($fechaFin->lt($fechaInicio)) {
                throw new Exception('La fecha de vencimiento no puede ser anterior a la fecha de inicio.');
            }

            $tarifa = Tarifa::with('modalidad')->findOrFail($dto->tarifaId);
            $asistenciasPermitidas = max(1, (int) ($tarifa->modalidad?->cantidad_clases ?? 12));
            $importeBase = (float) $tarifa->costo;

            // 3. Crear Inscripción con código atómico sin colisión por concurrencia
            $year = date('Y');
            $inscripcion = Inscripcion::create([
                'codigo_inscripcion' => 'TMP-' . bin2hex(random_bytes(6)),
                'persona_id' => $dto->personaId,
                'horario_curso_id' => $dto->horarioCursoId,
                'tarifa_id' => $dto->tarifaId,
                'fecha_inscripcion' => now()->toDateString(),
                'fecha_inicio' => $fechaInicio->toDateString(),
                'fecha_fin' => $fechaFin->toDateString(),
                'estado' => 'ACTIVA',
                'usuario_creador_id' => $dto->cajeroId,
            ]);
            $inscripcion->update([
                'codigo_inscripcion' => "INS-{$year}-" . str_pad((string) $inscripcion->id, 5, '0', STR_PAD_LEFT),
            ]);

            // 4. Calcular importes validados en servidor
            $montoDescuento = round(min($importeBase, max(0.0, $importeBase * ($dto->descuentoPorcentaje / 100))), 2);
            $importeFinalCalculado = round(max(0, $importeBase - $montoDescuento), 2);

            // 5. Crear Cabecera Comprobante + Detalle (NDB 1:N, sin metodo_pago)
            $tipoComprobante = $importeFinalCalculado == 0.0
                ? 'EXONERADO'
                : (str_starts_with(strtoupper($dto->numeroFactura), 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

            $comprobante = ComprobantePago::create([
                'numero_factura' => mb_strtoupper(trim($dto->numeroFactura), 'UTF-8'),
                'tipo_comprobante' => $tipoComprobante,
                'fecha_pago' => now(),
                'subtotal_base' => $importeBase,
                'total_descuento' => $montoDescuento,
                'total_cobrado' => $importeFinalCalculado,
                'cajero_id' => $dto->cajeroId,
            ]);

            ComprobanteDetalle::create([
                'comprobante_id' => $comprobante->id,
                'inscripcion_id' => $inscripcion->id,
                'importe_base' => $importeBase,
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
     * Entrada tipada desde VentanillaController (DTO validado por GuardarLoteInscripcionRequest).
     */
    public function registrarLoteDesdeDTO(GuardarLoteInscripcionDTO $dto): array
    {
        return $this->registrarLoteInscripciones($dto->items, $dto->cajeroId, $dto->numeroFactura);
    }

    /**
     * Procesar un lote de inscripciones (hermanos o múltiples horas) bajo 1 SOLO ComprobantePago (NDB 1:N).
     * Revalida tarifas y descuentos en servidor y bloquea cupos con lockForUpdate().
     */
    public function registrarLoteInscripciones(array $items, int $cajeroId, string $numeroFacturaBase = ''): array
    {
        if (empty($items)) {
            throw new Exception('No se proporcionaron alumnos en la bandeja para cobrar.');
        }

        return DB::transaction(function () use ($items, $cajeroId, $numeroFacturaBase) {
            $inscripcionesGeneradas = [];
            $tarjetasGeneradas = [];
            $subtotalBaseLote = 0.0;
            $totalDescuentoLote = 0.0;
            $totalCobradoLote = 0.0;
            $hayBecado = false;

            $numeroFacturaLimpio = mb_strtoupper(trim($numeroFacturaBase), 'UTF-8');

            // 1. Crear 1 única cabecera comprobantes_pago para todo el lote (número temporal si viene vacío por beca)
            $comprobante = ComprobantePago::create([
                'numero_factura' => $numeroFacturaLimpio !== '' ? $numeroFacturaLimpio : ('TMP-' . date('YmdHis')),
                'tipo_comprobante' => str_starts_with($numeroFacturaLimpio, 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA',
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
                $motivoDescuento = $item['motivo_descuento'] ?? null;
                $autorizacionDescuento = $item['autorizacion_descuento'] ?? null;
                $tipoBeneficio = strtoupper(trim((string) ($item['tipo_beneficio'] ?? 'PARTICULAR')));

                if ($tipoBeneficio === 'BECADO' || strtoupper((string) ($item['beneficio_aplicado'] ?? '')) === 'BECADO') {
                    $hayBecado = true;
                }

                // Bloqueo pesimista sobre el turno para evitar sobreventa concurrente
                $horario = HorarioCurso::lockForUpdate()->findOrFail($horarioCursoId);
                if (!$horario->tieneCupo()) {
                    throw new Exception("El horario seleccionado para el ítem #" . ($index + 1) . " ya no tiene cupos disponibles.");
                }

                // Fechas de vigencia por ítem (permite combinar 1 Sesión + Natación 4 semanas en la misma factura)
                $fechaInicio = Carbon::parse($fechaInicioStr);
                $fechaFin = !empty($item['fecha_fin']) ? Carbon::parse($item['fecha_fin']) : (clone $fechaInicio)->addDays(30);
                if ($fechaFin->lt($fechaInicio)) {
                    throw new Exception("La fecha de vencimiento del ítem #" . ($index + 1) . " no puede ser anterior a la fecha de inicio.");
                }

                // Revalidación autoritativa de precio base y descuentos contra la tabla tarifas
                $tarifaItem = Tarifa::with('modalidad')->findOrFail($tarifaId);
                $asistenciasPermitidas = max(1, (int) ($tarifaItem->modalidad?->cantidad_clases ?? 12));
                $calculo = $this->resolverImportesServidor($tarifaItem, $item);

                $importeBase = $calculo['importe_base'];
                $montoDescuento = $calculo['monto_descuento'];
                $descuentoPorcentaje = $calculo['descuento_porcentaje'];
                $importeFinalCalculado = $calculo['importe_final'];

                // Crear inscripción con código atómico sin colisiones
                $year = date('Y');
                $inscripcion = Inscripcion::create([
                    'codigo_inscripcion' => 'TMP-' . bin2hex(random_bytes(6)),
                    'persona_id' => $personaId,
                    'horario_curso_id' => $horarioCursoId,
                    'tarifa_id' => $tarifaId,
                    'fecha_inscripcion' => now()->toDateString(),
                    'fecha_inicio' => $fechaInicio->toDateString(),
                    'fecha_fin' => $fechaFin->toDateString(),
                    'estado' => 'ACTIVA',
                    'usuario_creador_id' => $cajeroId,
                ]);
                $inscripcion->update([
                    'codigo_inscripcion' => "INS-{$year}-" . str_pad((string) $inscripcion->id, 5, '0', STR_PAD_LEFT),
                ]);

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

                // Generar Tarjeta Física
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
                    'horario_curso_id' => $horarioCursoId,
                    'vence' => $fechaFin->format('d/m/Y'),
                    'clases' => $asistenciasPermitidas,
                    'url' => route('cajas.tarjeta', ['id' => $tarjeta->id]),
                ];
            }

            // Resolver N° de factura y tipo de comprobante según total real recalculado en servidor
            $totalFinalRedondeado = round($totalCobradoLote, 2);
            if ($numeroFacturaLimpio === '') {
                if ($totalFinalRedondeado <= 0.0) {
                    $numeroFacturaLimpio = ($hayBecado ? 'BECA-' : 'EXON-') . date('Ymd-His');
                } else {
                    throw new Exception('Debe ingresar el número de factura o recibo oficial.');
                }
            }

            $tipoComprobanteFinal = $totalFinalRedondeado <= 0.0
                ? 'EXONERADO'
                : (str_starts_with($numeroFacturaLimpio, 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

            $comprobante->update([
                'numero_factura' => $numeroFacturaLimpio,
                'subtotal_base' => round($subtotalBaseLote, 2),
                'total_descuento' => round($totalDescuentoLote, 2),
                'total_cobrado' => $totalFinalRedondeado,
                'tipo_comprobante' => $tipoComprobanteFinal,
            ]);

            return [
                'comprobante_id' => $comprobante->id,
                'total_inscripciones' => count($inscripcionesGeneradas),
                'total_cobrado' => $totalFinalRedondeado,
                'numero_factura' => $comprobante->numero_factura,
                'tipo_comprobante' => $tipoComprobanteFinal,
                'siguiente_factura_sugerida' => $this->inscripcionRepo->getSiguienteNumeroFactura(),
                'inscripciones' => $inscripcionesGeneradas,
                'tarjetas' => $tarjetasGeneradas,
            ];
        });
    }

    /**
     * Revalida en servidor el precio base contra el tarifario oficial y calcula el descuento legítimo.
     */
    protected function resolverImportesServidor(Tarifa $tarifaItem, array $item): array
    {
        $importeBase = round((float) $tarifaItem->costo, 2);
        $exoneradoVigente = !empty($item['exonerado_vigente']);
        $beneficio = strtoupper(trim((string) ($item['beneficio_aplicado'] ?? '')));
        $tipoBeneficio = strtoupper(trim((string) ($item['tipo_beneficio'] ?? '')));

        // 1. Exoneración total por tarjeta vigente o Beca autorizada por Jefatura
        if ($exoneradoVigente || $beneficio === 'BECADO' || $tipoBeneficio === 'BECADO') {
            return [
                'importe_base' => $importeBase,
                'monto_descuento' => $importeBase,
                'descuento_porcentaje' => $importeBase > 0 ? 100.0 : 0.0,
                'importe_final' => 0.0,
            ];
        }

        // 2. Descuento oficial U.E.E. validado contra tarifario oficial
        if ($beneficio === 'UEE' || $tipoBeneficio === 'UEE') {
            $tarifaUee = Tarifa::where('modalidad_id', $tarifaItem->modalidad_id)
                ->where('tipo_persona', 'UEE')
                ->where('activo', true)
                ->first();

            if ($tarifaUee) {
                $final = round(min($importeBase, (float) $tarifaUee->costo), 2);
                $desc = round(max(0.0, $importeBase - $final), 2);
                return [
                    'importe_base' => $importeBase,
                    'monto_descuento' => $desc,
                    'descuento_porcentaje' => $importeBase > 0 ? round(($desc / $importeBase) * 100, 2) : 0.0,
                    'importe_final' => $final,
                ];
            }
        }

        // 3. Descuento oficial Beneficiario aplicado sobre una tarifa Particular
        if (($beneficio === 'BENEFICIARIO' || $tipoBeneficio === 'BENEFICIARIO_FAMILIAR')
            && strtoupper((string) $tarifaItem->tipo_persona) === 'PARTICULAR'
        ) {
            $tarifaBenef = Tarifa::where('modalidad_id', $tarifaItem->modalidad_id)
                ->where('tipo_persona', 'BENEFICIARIO')
                ->where('activo', true)
                ->first();

            if ($tarifaBenef && (float) $tarifaBenef->costo < $importeBase) {
                $final = round((float) $tarifaBenef->costo, 2);
                $desc = round(max(0.0, $importeBase - $final), 2);
                return [
                    'importe_base' => $importeBase,
                    'monto_descuento' => $desc,
                    'descuento_porcentaje' => $importeBase > 0 ? round(($desc / $importeBase) * 100, 2) : 0.0,
                    'importe_final' => $final,
                ];
            }
        }

        // 4. Exoneración explícita del 100% o descuento acotado (compatibilidad con reglas de tarjeta vigente)
        if (isset($item['monto_descuento']) && is_numeric($item['monto_descuento']) && (float) $item['monto_descuento'] > 0) {
            $desc = round(min($importeBase, max(0.0, (float) $item['monto_descuento'])), 2);
            $pct = $importeBase > 0 ? round(($desc / $importeBase) * 100, 2) : 0.0;
        } else {
            $pct = min(100.0, max(0.0, (float) ($item['descuento_porcentaje'] ?? 0)));
            $desc = round(($importeBase * ($pct / 100)), 2);
        }

        return [
            'importe_base' => $importeBase,
            'monto_descuento' => $desc,
            'descuento_porcentaje' => $pct,
            'importe_final' => round(max(0.0, $importeBase - $desc), 2),
        ];
    }
}
