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
            $palabras = array_values(array_filter(preg_split('/\s+/', trim($filtro->buscar)) ?: []));
            foreach ($palabras as $palabra) {
                $query->where(function (Builder $q) use ($palabra) {
                    $q->where('codigo_inscripcion', 'ilike', "%{$palabra}%")
                        ->orWhereHas('persona', function (Builder $pq) use ($palabra) {
                            $pq->where('ci', 'ilike', "%{$palabra}%")
                                ->orWhere('nombres', 'ilike', "%{$palabra}%")
                                ->orWhere('paterno', 'ilike', "%{$palabra}%")
                                ->orWhere('materno', 'ilike', "%{$palabra}%");
                        })
                        ->orWhereHas('pago.comprobante', function (Builder $cq) use ($palabra) {
                            $cq->where('numero_factura', 'ilike', "%{$palabra}%");
                        });
                });
            }
        }

        if ($filtro->fechaDesde !== null) {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->whereDate('fecha_pago', '>=', $filtro->fechaDesde));
        }
        if ($filtro->fechaHasta !== null) {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->whereDate('fecha_pago', '<=', $filtro->fechaHasta));
        }

        if ($filtro->tipoComprobante !== '') {
            $query->whereHas('pago.comprobante', fn(Builder $q) => $q->where('tipo_comprobante', $filtro->tipoComprobante));
        }

        if ($filtro->disciplinaId !== null) {
            $query->whereHas('horarioCurso', fn(Builder $q) => $q->where('disciplina_id', $filtro->disciplinaId));
        }

        if ($filtro->estado !== '') {
            $hoy = now()->toDateString();
            if ($filtro->estado === 'ANULADO' || $filtro->estado === 'ANULADA') {
                $query->where('estado', 'ANULADA');
            } elseif ($filtro->estado === 'EMITIDO') {
                $query->where('estado', '!=', 'ANULADA');
            } elseif ($filtro->estado === 'ACTIVA') {
                $query->where('estado', 'ACTIVA')
                    ->where(function (Builder $fq) use ($hoy) {
                        $fq->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy);
                    });
            } elseif ($filtro->estado === 'VENCIDA' || $filtro->estado === 'FINALIZADA') {
                $query->where(function (Builder $vq) use ($hoy) {
                    $vq->where('estado', 'FINALIZADA')
                        ->orWhere(function (Builder $sub) use ($hoy) {
                            $sub->where('estado', 'ACTIVA')
                                ->whereNotNull('fecha_fin')
                                ->where('fecha_fin', '<', $hoy);
                        });
                });
            } else {
                $query->where('estado', $filtro->estado);
            }
        }

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function calcularResumenFinanciero(FiltroHistorialDTO $filtro): array
    {
        $base = $this->baseComprobantesQuery($filtro);

        // Si se filtró por disciplina específica, sumar solo las líneas de esa disciplina (evita inflar facturas mixtas)
        if ($filtro->disciplinaId !== null) {
            $idsBase = (clone $base)->pluck('id');
            $counts = (clone $base)
                ->selectRaw("
                    COUNT(*) FILTER (WHERE estado = 'EMITIDO') AS emitidos_count,
                    COUNT(*) FILTER (WHERE estado = 'ANULADO') AS anulados_count,
                    COUNT(*) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'EXONERADO') AS exonerados_count
                ")
                ->first();

            $montos = \Illuminate\Support\Facades\DB::table('comprobante_detalles as cd')
                ->join('comprobantes_pago as cp', 'cp.id', '=', 'cd.comprobante_id')
                ->join('inscripciones as ins', 'ins.id', '=', 'cd.inscripcion_id')
                ->join('horarios_cursos as hc', 'hc.id', '=', 'ins.horario_curso_id')
                ->whereIn('cp.id', $idsBase)
                ->where('cp.estado', 'EMITIDO')
                ->where('hc.disciplina_id', $filtro->disciplinaId)
                ->selectRaw("
                    COALESCE(SUM(cd.importe_final), 0) AS total_vigente,
                    COALESCE(SUM(cd.monto_descuento), 0) AS total_descuentos,
                    COALESCE(SUM(cd.importe_final) FILTER (WHERE cp.tipo_comprobante = 'FACTURA_EXTERNA'), 0) AS total_facturado,
                    COALESCE(SUM(cd.importe_final) FILTER (WHERE cp.tipo_comprobante = 'RECIBO_INTERNO'), 0) AS total_recibos
                ")
                ->first();

            return [
                'emitidos_count'   => (int) ($counts->emitidos_count ?? 0),
                'anulados_count'   => (int) ($counts->anulados_count ?? 0),
                'total_vigente'    => (float) ($montos->total_vigente ?? 0),
                'total_descuentos' => (float) ($montos->total_descuentos ?? 0),
                'total_facturado'  => (float) ($montos->total_facturado ?? 0),
                'total_recibos'    => (float) ($montos->total_recibos ?? 0),
                'exonerados_count' => (int) ($counts->exonerados_count ?? 0),
            ];
        }

        $row = (clone $base)
            ->selectRaw("
                COUNT(*) FILTER (WHERE estado = 'EMITIDO') AS emitidos_count,
                COUNT(*) FILTER (WHERE estado = 'ANULADO') AS anulados_count,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO'), 0) AS total_vigente,
                COALESCE(SUM(total_descuento) FILTER (WHERE estado = 'EMITIDO'), 0) AS total_descuentos,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'FACTURA_EXTERNA'), 0) AS total_facturado,
                COALESCE(SUM(total_cobrado) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'RECIBO_INTERNO'), 0) AS total_recibos,
                COUNT(*) FILTER (WHERE estado = 'EMITIDO' AND tipo_comprobante = 'EXONERADO') AS exonerados_count
            ")
            ->first();

        return [
            'emitidos_count'   => (int) ($row->emitidos_count ?? 0),
            'anulados_count'   => (int) ($row->anulados_count ?? 0),
            'total_vigente'    => (float) ($row->total_vigente ?? 0),
            'total_descuentos' => (float) ($row->total_descuentos ?? 0),
            'total_facturado'  => (float) ($row->total_facturado ?? 0),
            'total_recibos'    => (float) ($row->total_recibos ?? 0),
            'exonerados_count' => (int) ($row->exonerados_count ?? 0),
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
            $palabras = array_values(array_filter(preg_split('/\s+/', trim($filtro->buscar)) ?: []));
            foreach ($palabras as $palabra) {
                $query->where(function (Builder $q) use ($palabra) {
                    $q->where('numero_factura', 'ilike', "%{$palabra}%")
                        ->orWhereHas('detalles.inscripcion', function (Builder $iq) use ($palabra) {
                            $iq->where('codigo_inscripcion', 'ilike', "%{$palabra}%")
                                ->orWhereHas('persona', function (Builder $pq) use ($palabra) {
                                    $pq->where('ci', 'ilike', "%{$palabra}%")
                                        ->orWhere('nombres', 'ilike', "%{$palabra}%")
                                        ->orWhere('paterno', 'ilike', "%{$palabra}%")
                                        ->orWhere('materno', 'ilike', "%{$palabra}%");
                                });
                        });
                });
            }
        }

        if ($filtro->fechaDesde !== null) {
            $query->whereDate('fecha_pago', '>=', $filtro->fechaDesde);
        }
        if ($filtro->fechaHasta !== null) {
            $query->whereDate('fecha_pago', '<=', $filtro->fechaHasta);
        }

        if ($filtro->tipoComprobante !== '') {
            $query->where('tipo_comprobante', $filtro->tipoComprobante);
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
