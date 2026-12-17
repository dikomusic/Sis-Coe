<?php

namespace App\Modules\Cajas\Services;

use App\Models\ComprobanteDetalle;
use App\Models\ComprobantePago;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportesCajaService
{
    /**
     * Genera los datos consolidados de Arqueo y Reportes Financieros de Caja.
     * Excluye comprobantes ANULADOS de los montos vigentes y reporta anulados por separado.
     */
    public function generarReporte(?string $filtro, ?string $fecha, ?string $disciplinaFiltro): array
    {
        if (!$filtro) {
            if ($fecha) {
                $filtro = 'dia';
            } else {
                $hoyTienePagos = ComprobantePago::where('estado', 'EMITIDO')
                    ->whereDate('fecha_pago', now()->toDateString())
                    ->exists();
                $filtro = $hoyTienePagos ? 'dia' : 'todo';
                $fecha = now()->toDateString();
            }
        } elseif (!$fecha) {
            $fecha = now()->toDateString();
        }

        $aplicarPeriodoComprobante = function ($q) use ($filtro, $fecha) {
            if ($filtro === 'dia') {
                $q->whereDate('fecha_pago', $fecha);
            } elseif ($filtro === 'mes') {
                $mesActual = substr($fecha, 0, 7);
                $q->whereRaw("TO_CHAR(fecha_pago, 'YYYY-MM') = ?", [$mesActual]);
            }
        };

        if ($filtro === 'dia') {
            $etiquetaPeriodo = 'Cierre Diario: ' . date('d/m/Y', strtotime($fecha));
        } elseif ($filtro === 'mes') {
            $etiquetaPeriodo = 'Mes: ' . date('m/Y', strtotime($fecha));
        } else {
            $filtro = 'todo';
            $etiquetaPeriodo = 'Histórico Total Consolidado';
        }

        // Detalles de comprobantes EMITIDOS
        $query = ComprobanteDetalle::with([
            'comprobante.cajero',
            'inscripcion.persona',
            'inscripcion.horarioCurso.disciplina',
            'inscripcion.tarifa.modalidad',
        ])->whereHas('comprobante', function ($q) use ($aplicarPeriodoComprobante) {
            $q->where('estado', 'EMITIDO');
            $aplicarPeriodoComprobante($q);
        });

        if ($disciplinaFiltro) {
            $query->whereHas('inscripcion.horarioCurso.disciplina', fn($q) => $q->where('nombre', $disciplinaFiltro));
        }

        $pagos = $query->latest('id')->get();

        $totalRecaudado = (float) $pagos->sum('importe_final');
        $totalDescuentos = (float) $pagos->sum('monto_descuento');
        $totalInscripciones = $pagos->count();

        // Desglose por Tipo de Comprobante (Factura Externa vs Recibo Interno vs Exonerado/Becado)
        $totalFacturado = (float) $pagos->filter(fn($p) => ($p->comprobante?->tipo_comprobante ?? 'FACTURA_EXTERNA') === 'FACTURA_EXTERNA')->sum('importe_final');
        $totalRecibosInternos = (float) $pagos->filter(fn($p) => ($p->comprobante?->tipo_comprobante ?? '') === 'RECIBO_INTERNO')->sum('importe_final');
        $totalExonerados = $pagos->filter(fn($p) => ($p->comprobante?->tipo_comprobante ?? '') === 'EXONERADO' || (float) $p->importe_final === 0.0)->count();

        // Rango de facturas emitidas en el período
        $facturasEmitidas = $pagos->map(fn($p) => $p->comprobante?->numero_factura)->filter()->unique()->values();
        $primeraFactura = $facturasEmitidas->last();
        $ultimaFactura = $facturasEmitidas->first();
        $totalComprobantesEmitidos = $facturasEmitidas->count();

        // Comprobantes ANULADOS en el período (para auditoría del cierre)
        $anuladosQuery = ComprobantePago::where('estado', 'ANULADO');
        $aplicarPeriodoComprobante($anuladosQuery);
        $totalAnuladosCount = $anuladosQuery->count();
        $totalAnuladosMonto = (float) $anuladosQuery->sum('total_cobrado');

        // Agrupado por disciplina
        $porDisciplina = $pagos
            ->groupBy(fn($p) => $p->inscripcion?->horarioCurso?->disciplina?->nombre ?? 'Sin Disciplina')
            ->map(fn($group) => [
                'cantidad'   => $group->count(),
                'descuentos' => (float) $group->sum('monto_descuento'),
                'total'      => (float) $group->sum('importe_final'),
            ])
            ->sortByDesc('total');

        // Agrupado por tipo de persona / beneficio
        $porTipoPersona = $pagos
            ->groupBy(fn($p) => $p->tipo_beneficio === 'UEE' ? 'U.E.E.' : ($p->inscripcion?->persona?->tipo_persona ?? 'PARTICULAR'))
            ->map(fn($group) => [
                'cantidad' => $group->count(),
                'total'    => (float) $group->sum('importe_final'),
            ])
            ->sortByDesc('total');

        // Tendencia
        $tendencia = [];
        if ($filtro === 'todo') {
            $porMes = DB::table('comprobante_detalles as cd')
                ->join('comprobantes_pago as cp', 'cp.id', '=', 'cd.comprobante_id')
                ->where('cp.estado', 'EMITIDO')
                ->selectRaw("TO_CHAR(cp.fecha_pago, 'YYYY-MM') as mes, SUM(cd.importe_final) as total, COUNT(*) as cantidad")
                ->groupBy('mes')
                ->orderBy('mes', 'asc')
                ->get();

            $mesesNombres = [
                '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr',
                '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
                '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
            ];

            foreach ($porMes as $pm) {
                $partes = explode('-', (string) $pm->mes);
                $mesNum = $partes[1] ?? '01';
                $anio = $partes[0] ?? '';
                $tendencia[] = [
                    'dia'   => ($mesesNombres[$mesNum] ?? $mesNum) . ' ' . substr($anio, 2),
                    'fecha' => $pm->mes,
                    'total' => (float) $pm->total,
                ];
            }
        } else {
            $fechaBase = Carbon::parse($fecha);
            for ($i = 6; $i >= 0; $i--) {
                $diaCarbon = $fechaBase->copy()->subDays($i);
                $diaFecha = $diaCarbon->format('Y-m-d');
                $diaNombre = $diaCarbon->locale('es')->isoFormat('ddd D');
                $subtotal = (float) $pagos
                    ->filter(fn($p) => $p->comprobante?->fecha_pago?->format('Y-m-d') === $diaFecha)
                    ->sum('importe_final');
                $tendencia[] = [
                    'dia'   => ucfirst($diaNombre),
                    'fecha' => $diaFecha,
                    'total' => $subtotal,
                ];
            }
        }

        $disciplinas = DB::table('disciplinas')->where('activo', true)->orderBy('nombre')->get();
        $comprobantesPaginados = $pagos->take(100);
        $cajeroNombre = auth()->user()?->name ?? 'Cajero COE';

        return compact(
            'pagos',
            'comprobantesPaginados',
            'filtro',
            'fecha',
            'etiquetaPeriodo',
            'disciplinaFiltro',
            'disciplinas',
            'totalRecaudado',
            'totalFacturado',
            'totalRecibosInternos',
            'totalExonerados',
            'totalDescuentos',
            'totalInscripciones',
            'totalComprobantesEmitidos',
            'primeraFactura',
            'ultimaFactura',
            'totalAnuladosCount',
            'totalAnuladosMonto',
            'porDisciplina',
            'porTipoPersona',
            'tendencia',
            'cajeroNombre'
        );
    }
}
