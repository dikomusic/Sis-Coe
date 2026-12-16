<?php

namespace App\Modules\Cajas\Services;

use App\Models\ComprobantePago;
use App\Models\Disciplina;
use App\Models\User;
use App\Modules\Cajas\Contracts\ComprobanteRepositoryInterface;
use App\Modules\Cajas\DTOs\FiltroHistorialDTO;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HistorialCobrosService
{
    public function __construct(
        protected ComprobanteRepositoryInterface $comprobanteRepo
    ) {}

    public function obtenerDatosHistorial(FiltroHistorialDTO $filtro): array
    {
        $resumen = $this->comprobanteRepo->calcularResumenFinanciero($filtro);
        $disciplinas = Disciplina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        $comprobantes = $filtro->vista === 'comprobantes'
            ? $this->comprobanteRepo->paginarComprobantes($filtro, 15)
            : null;

        $inscripciones = $filtro->vista === 'inscripciones'
            ? $this->comprobanteRepo->paginarInscripciones($filtro, 15)
            : null;

        return [
            'filtro'        => $filtro,
            'resumen'       => $resumen,
            'disciplinas'   => $disciplinas,
            'comprobantes'  => $comprobantes,
            'inscripciones' => $inscripciones,
        ];
    }

    /**
     * Corrige N° de Factura / Recibo dejando rastro de auditoría en observacion.
     */
    public function corregirComprobante(
        int $comprobanteId,
        string $nuevoNumeroFactura,
        ?string $nota,
        int $usuarioId
    ): ComprobantePago {
        return DB::transaction(function () use ($comprobanteId, $nuevoNumeroFactura, $nota, $usuarioId) {
            $comprobante = $this->comprobanteRepo->findConDetalles($comprobanteId);
            if (!$comprobante) {
                throw new Exception('El comprobante especificado no existe.');
            }
            if ($comprobante->estaAnulado()) {
                throw new Exception('No se puede corregir un comprobante que ya fue ANULADO.');
            }

            $numeroLimpio = mb_strtoupper(trim($nuevoNumeroFactura), 'UTF-8');

            $tipoComprobante = (float) $comprobante->total_cobrado == 0.0
                ? 'EXONERADO'
                : (str_starts_with($numeroLimpio, 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

            $cambios = [];
            if ($comprobante->numero_factura !== $numeroLimpio) {
                $cambios[] = "Factura {$comprobante->numero_factura} -> {$numeroLimpio}";
            }

            if (empty($cambios) && empty(trim((string) $nota))) {
                return $comprobante;
            }

            $usuarioNombre = User::where('id', $usuarioId)->value('name') ?? "ID #{$usuarioId}";
            $registroAudit = '[' . now()->format('d/m/Y H:i') . " · {$usuarioNombre}] "
                . (implode(' | ', $cambios) ?: 'Actualización')
                . (!empty(trim((string) $nota)) ? ' — ' . trim((string) $nota) : '');

            $observacionFinal = trim(implode("\n", array_filter([$comprobante->observacion, $registroAudit])));

            $comprobante->update([
                'numero_factura'   => $numeroLimpio,
                'tipo_comprobante' => $tipoComprobante,
                'observacion'      => $observacionFinal,
            ]);

            $this->limpiarCachesCaja();

            return $comprobante->fresh();
        });
    }

    /**
     * Anula un comprobante de forma atómica: marca ANULADO el comprobante,
     * pasa sus inscripciones a ANULADA (liberando cupos) y anula sus tarjetas QR.
     */
    public function anularComprobante(int $comprobanteId, string $motivo, int $usuarioId): ComprobantePago
    {
        return DB::transaction(function () use ($comprobanteId, $motivo, $usuarioId) {
            $comprobante = $this->comprobanteRepo->findConDetalles($comprobanteId);
            if (!$comprobante) {
                throw new Exception('El comprobante especificado no existe.');
            }
            if ($comprobante->estaAnulado()) {
                throw new Exception('Este comprobante ya se encuentra anulado.');
            }

            $motivoLimpio = trim($motivo);
            if ($motivoLimpio === '') {
                throw new Exception('Debe indicar el motivo de la anulación.');
            }

            $comprobante->update([
                'estado'           => 'ANULADO',
                'motivo_anulacion' => $motivoLimpio,
                'anulado_por'      => $usuarioId,
                'anulado_en'       => now(),
            ]);

            foreach ($comprobante->detalles as $detalle) {
                $inscripcion = $detalle->inscripcion;
                if (!$inscripcion) {
                    continue;
                }

                // CRÍTICO: Si la línea corresponde a una Reposición de Tarjeta (Bs. 20),
                // anular solo el cobro de reposición SIN anular el curso ni la tarjeta activa del alumno.
                if (strtoupper((string) $detalle->tipo_beneficio) === 'REPOSICION_TARJETA') {
                    if ($inscripcion->tarjeta && (int) $inscripcion->tarjeta->reimpresiones_count > 0) {
                        $inscripcion->tarjeta->decrement('reimpresiones_count');
                    }
                    continue;
                }

                $inscripcion->update(['estado' => 'ANULADA']);

                if ($inscripcion->tarjeta) {
                    $inscripcion->tarjeta->update(['estado' => 'ANULADA']);
                }
            }

            $this->limpiarCachesCaja();

            return $comprobante->fresh(['anuladoPor', 'detalles.inscripcion.tarjeta']);
        });
    }

    protected function limpiarCachesCaja(): void
    {
        Cache::forget('cajas_stats_' . now()->toDateString());
        Cache::forget('admin_dashboard_stats');
        Cache::forget('ventanilla_horarios');
    }
}
