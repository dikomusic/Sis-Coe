<html>
<head>
    <meta charset="UTF-8">
</head>
<body>
    <table border="1">
        <tr>
            <th colspan="8" style="background:#0f172a;color:#ffffff;font-size:14px;">CIRCULO DE OFICIALES DEL EJERCITO — ARQUEO Y REPORTE DE CAJA</th>
        </tr>
        <tr>
            <td colspan="4"><strong>Período:</strong> {{ $etiquetaPeriodo }}</td>
            <td colspan="4"><strong>Cajero:</strong> {{ $cajeroNombre }} · <strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>Total Vigente (Bs.)</strong></td>
            <td>{{ number_format($totalRecaudado, 2, '.', '') }}</td>
            <td><strong>Facturación Externa (Bs.)</strong></td>
            <td>{{ number_format($totalFacturado, 2, '.', '') }}</td>
            <td><strong>Recibos Internos (Bs.)</strong></td>
            <td>{{ number_format($totalRecibosInternos, 2, '.', '') }}</td>
            <td><strong>Anulados</strong></td>
            <td>{{ $totalAnuladosCount }} (Bs. {{ number_format($totalAnuladosMonto, 2, '.', '') }})</td>
        </tr>
    </table>

    <br>

    <table border="1">
        <tr style="background:#e2e8f0;font-weight:bold;">
            <th>Disciplina</th>
            <th>Inscripciones</th>
            <th>Descuentos (Bs.)</th>
            <th>Total (Bs.)</th>
        </tr>
        @foreach($porDisciplina as $nombre => $info)
            <tr>
                <td>{{ $nombre }}</td>
                <td>{{ $info['cantidad'] }}</td>
                <td>{{ number_format($info['descuentos'] ?? 0, 2, '.', '') }}</td>
                <td>{{ number_format($info['total'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </table>

    <br>

    <table border="1">
        <tr style="background:#0f172a;color:#ffffff;font-weight:bold;">
            <th>Fecha Pago</th>
            <th>N° Factura / Recibo</th>
            <th>Alumno</th>
            <th>Categoría / Beneficio</th>
            <th>Disciplina</th>
            <th>Modalidad</th>
            <th>Tipo Comprobante</th>
            <th>Importe Final (Bs.)</th>
        </tr>
        @foreach($pagos as $p)
            <tr>
                <td>{{ $p->comprobante?->fecha_pago?->format('d/m/Y H:i') ?? '' }}</td>
                <td>{{ $p->comprobante?->numero_factura ?? '' }}</td>
                <td>{{ $p->inscripcion?->persona?->nombre_completo ?? '' }}</td>
                <td>{{ $p->tipo_beneficio === 'UEE' ? 'U.E.E.' : ($p->inscripcion?->persona?->tipo_persona ?? 'PARTICULAR') }}</td>
                <td>{{ $p->inscripcion?->horarioCurso?->disciplina?->nombre ?? '' }}</td>
                <td>{{ $p->inscripcion?->tarifa?->modalidad?->nombre ?? '' }}</td>
                <td>{{ $p->comprobante?->tipo_comprobante ?? 'FACTURA_EXTERNA' }}</td>
                <td>{{ number_format((float) $p->importe_final, 2, '.', '') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
