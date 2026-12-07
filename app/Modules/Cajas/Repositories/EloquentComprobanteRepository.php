<?php

namespace App\Modules\Cajas\Repositories;

use App\Models\ComprobantePago;
use App\Models\Inscripcion;
use App\Modules\Cajas\Contracts\ComprobanteRepositoryInterface;
use App\Modules\Cajas\DTOs\FiltroHistorialDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentComprobanteRepository implements ComprobanteRepositoryInterface
{
    public function paginarComprobantes(FiltroHistorialDTO $filtro, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseComprobantesQuery($filtro)
            ->with([
                'cajero:id,name',
                'anuladoPor:id,name',
                'detalles.inscripcion.persona',
                'detalles.inscripcion.horarioCurso.disciplina',
                'detalles.inscripcion.horarioCurso.instructores.persona',
                'detalles.inscripcion.tarifa.modalidad',
                'detalles.inscripcion.tarjeta',
            ])
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id');

        return $query->paginate($perPage)->withQueryString();
    }

    public function paginarInscripciones(FiltroHistorialDTO $filtro, int $perPage = 15): LengthAwarePaginator
    {
        $query = Inscripcion::query()
            ->with([
                'persona',
                'horarioCurso.disciplina',
                'horarioCurso.instructores.persona',
                'tarifa.modalidad',
                'pago.comprobante' => fn($q) => $q->withCount('detalles')->with('cajero:id,name'),
                'tarjeta',
            ]);

        if ($filtro->buscar !== '') {
            $b = $filtro->buscar;
            $query->where(function (Builder $q) use ($b) {
                $q->where('codigo_inscripcion', 'ilike', "%{$b}%")
                    ->orWhereHas('persona', function (Builder $pq) use ($b) {
                        $pq->where('ci', 'ilike', "%{$b}%")
                            ->orWhere('nombres', 'ilike', "%{$b}%")
                            ->orWhere('paterno', 'ilike', "%{$b}%")
                            ->orWhere('materno', 'ilike', "%{$b}%");
                    })
                    ->orWhereHas('pago.comprobante', function (Builder $cq) use ($b) {
                        $cq->where('numero_factura', 'ilike', "%{$b}%");
                    });
            });
        }

        if ($filtro->fechaDesde !== null) {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->whereDate('fecha_pago', '>=', $filtro->fechaDesde));
        }
        if ($filtro->fechaHasta !== null) {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->whereDate('fecha_pago', '<=', $filtro->fechaHasta));
        }

        if ($filtro->metodoPago !== '') {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->where('metodo_pago', $filtro->metodoPago));
        }

        if ($filtro->disciplinaId !== null) {
            $query->whereHas('horarioCurso', fn(Builder $q) => $q->where('disciplina_id', $filtro->disciplinaId));
        }

        if ($filtro->estado !== '') {
            if ($filtro->estado === 'ANULADO' || $filtro->estado === 'ANULADA') {
                $query->where('estado', 'ANULADA');
            } elseif ($filtro->estado === 'EMITIDO') {
                $query->where('estado', '!=', 'ANULADA');
            } else {
                $query->where('estado', $filtro->estado);
            }
        }

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function calcularResumenFinanciero(FiltroHistorialDTO $filtro): array
    {
        $base = $this->baseComprobantesQuery($filtro);

        $row = (clone $base)
            ->selectRaw("
                COUNT(*) FILTER (WHERE estado = 'EMITIDO') AS emitidos_count,
                COUNT(*) FILTER (WHERE estado = 'ANULADO') AS anulados_count,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO'), 0) AS total_vigente,
                COALESCE(SUM(total_descuento) FILTER (WHERE estado = 'EMITIDO'), 0) AS total_descuentos,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND metodo_pago = 'EFECTIVO'), 0) AS total_efectivo,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND metodo_pago = 'QR'), 0) AS total_qr,
                COUNT(*) FILTER (WHERE estado = 'EMITIDO' AND metodo_pago = 'EXONERADO') AS exonerados_count
            ")
            ->first();

        return [
            'emitidos_count'      => (int) ($row->emitidos_count ?? 0),
            'anulados_count'      => (int) ($row->anulados_count ?? 0),
            'total_vigente'       => (float) ($row->total_vigente ?? 0),
            'total_descuentos'    => (float) ($row->total_descuentos ?? 0),
            'total_efectivo'      => (float) ($row->total_efectivo ?? 0),
            'total_qr'            => (float) ($row->total_qr ?? 0),
            'exonerados_count'    => (int) ($row->exonerados_count ?? 0),
        ];
    }

    public function findConDetalles(int $id): ?ComprobantePago
    {
        return ComprobantePago::with([
            'detalles.inscripcion.tarjeta',
            'cajero:id,name',
            'anuladoPor:id,name',
        ])->find($id);
    }

    protected function baseComprobantesQuery(FiltroHistorialDTO $filtro): Builder
    {
        $query = ComprobantePago::query();

        if ($filtro->buscar !== '') {
            $b = $filtro->buscar;
            $query->where(function (Builder $q) use ($b) {
                $q->where('numero_factura', 'ilike', "%{$b}%")
                    ->orWhereHas('detalles.inscripcion', function (Builder $iq) use ($b) {
                        $iq->where('codigo_inscripcion', 'ilike', "%{$b}%")
                            ->orWhereHas('persona', function (Builder $pq) use ($b) {
                                $pq->where('ci', 'ilike', "%{$b}%")
                                    ->orWhere('nombres', 'ilike', "%{$b}%")
                                    ->orWhere('paterno', 'ilike', "%{$b}%")
                                    ->orWhere('materno', 'ilike', "%{$b}%");
                            });
                    });
            });
        }

        if ($filtro->fechaDesde !== null) {
            $query->whereDate('fecha_pago', '>=', $filtro->fechaDesde);
        }
        if ($filtro->fechaHasta !== null) {
            $query->whereDate('fecha_pago', '<=', $filtro->fechaHasta);
        }

        if ($filtro->metodoPago !== '') {
            $query->where('metodo_pago', $filtro->metodoPago);
        }

        if ($filtro->disciplinaId !== null) {
            $query->whereHas('detalles.inscripcion.horarioCurso', fn(Builder $q) => $q->where('disciplina_id', $filtro->disciplinaId));
        }

        if ($filtro->estado !== '') {
            if (in_array($filtro->estado, ['EMITIDO', 'ANULADO'], true)) {
                $query->where('estado', $filtro->estado);
            } elseif ($filtro->estado === 'ANULADA') {
                $query->where('estado', 'ANULADO');
            } else {
                $query->whereHas('detalles.inscripcion', fn(Builder $q) => $q->where('estado', $filtro->estado));
            }
        }

        return $query;
    }
}
