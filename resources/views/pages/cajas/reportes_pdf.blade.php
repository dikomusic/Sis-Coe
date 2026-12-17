<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Arqueo de Caja - COE</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 18px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        .header p { margin: 2px 0 0; font-size: 9.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 7px 9px; width: 25%; vertical-align: top; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-value { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; background: #f1f5f9; padding: 5px 8px; border-left: 3px solid #0f172a; margin: 12px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #0f172a; color: #fff; font-size: 8.5px; text-transform: uppercase; padding: 5px 6px; text-align: left; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 4.5px 6px; font-size: 8.5px; }
        .num { text-align: right; font-family: DejaVu Sans Mono, monospace; }
        .firmas { width: 100%; margin-top: 36px; border-collapse: collapse; }
        .firmas td { width: 50%; text-align: center; padding-top: 28px; }
        .linea { border-top: 1px solid #334155; width: 70%; margin: 0 auto 4px; }
        .small { font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Círculo de Oficiales del Ejército — Arqueo de Caja</h1>
        <p>
            <strong>Período:</strong> {{ $etiquetaPeriodo }}
            @if($disciplinaFiltro) · <strong>Disciplina:</strong> {{ $disciplinaFiltro }} @endif
            · <strong>Cajero:</strong> {{ $cajeroNombre }}
            · <strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}
        </p>
        @if($primeraFactura || $ultimaFactura)
            <p><strong>Rango de Comprobantes:</strong> {{ $primeraFactura ?? '-' }} al {{ $ultimaFactura ?? '-' }} ({{ $totalComprobantesEmitidos }} emitidos · {{ $totalAnuladosCount }} anulados por Bs. {{ number_format($totalAnuladosMonto, 2) }})</p>
        @endif
    </div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Vigente</div>
                <div class="kpi-value">Bs. {{ number_format($totalRecaudado, 2) }}</div>
                <div class="small">{{ $totalInscripciones }} inscripción(es)</div>
            </td>
            <td>
                <div class="kpi-label">Facturación Externa</div>
                <div class="kpi-value">Bs. {{ number_format($totalFacturado, 2) }}</div>
                <div class="small">Facturas oficiales</div>
            </td>
            <td>
                <div class="kpi-label">Recibos Internos</div>
                <div class="kpi-value">Bs. {{ number_format($totalRecibosInternos, 2) }}</div>
                <div class="small">Comprobantes internos COE</div>
            </td>
            <td>
                <div class="kpi-label">Control / Descuentos</div>
                <div class="kpi-value">Bs. {{ number_format($totalDescuentos, 2) }}</div>
                <div class="small">{{ $totalAnuladosCount }} anulado(s) · {{ $totalExonerados }} exonerado(s)</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Resumen por Disciplina</div>
    <table class="data">
        <thead>
            <tr>
                <th>Disciplina</th>
                <th class="num">Inscripciones</th>
                <th class="num">Descuentos Bs.</th>
                <th class="num">Total Bs.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($porDisciplina as $nombre => $info)
                <tr>
                    <td><strong>{{ $nombre }}</strong></td>
                    <td class="num">{{ $info['cantidad'] }}</td>
                    <td class="num">{{ number_format($info['descuentos'] ?? 0, 2) }}</td>
                    <td class="num"><strong>{{ number_format($info['total'], 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Detalle de Cobros Vigentes ({{ $pagos->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Factura</th>
                <th>Alumno</th>
                <th>Disciplina / Modalidad</th>
                <th>Tipo</th>
                <th class="num">Desc.</th>
                <th class="num">Importe Bs.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pagos->take(250) as $p)
                <tr>
                    <td>{{ $p->comprobante?->fecha_pago?->format('d/m/Y H:i') ?? $p->created_at?->format('d/m/Y') }}</td>
                    <td>{{ $p->comprobante?->numero_factura ?? '-' }}</td>
                    <td>{{ $p->inscripcion?->persona?->nombre_completo ?? 'N/A' }}</td>
                    <td>{{ $p->inscripcion?->horarioCurso?->disciplina?->nombre ?? '-' }} ({{ $p->inscripcion?->tarifa?->modalidad?->nombre ?? 'Regular' }})</td>
                    <td>{{ $p->comprobante?->tipo_comprobante ?? 'FACTURA_EXTERNA' }}</td>
                    <td class="num">{{ number_format((float) $p->monto_descuento, 2) }}</td>
                    <td class="num"><strong>{{ number_format((float) $p->importe_final, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="firmas">
        <tr>
            <td>
                <div class="linea"></div>
                <strong>{{ $cajeroNombre }}</strong><br>
                <span class="small">Entregué Conforme · Cajero COE</span>
            </td>
            <td>
                <div class="linea"></div>
                <strong>V°B° Gerencia / Administración</strong><br>
                <span class="small">Recibí Conforme · Revisión de Arqueo</span>
            </td>
        </tr>
    </table>
</body>
</html>
