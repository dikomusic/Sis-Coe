<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Movimientos - {{ $dia }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #26262b; font-size: 9px; margin: 0; padding: 16px; }
        .header { background-color: #0b0b0d; color: #fff; padding: 14px 18px; border-bottom: 4px solid #e30262; margin-bottom: 12px; }
        .eyebrow { color: #fcc803; font-size: 8px; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; margin: 0 0 4px 0; }
        .header h1 { font-size: 14px; margin: 0; }
        .sub { color: #b5b5bd; font-size: 8.5px; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background-color: #19191e; color: #fff; padding: 6px; text-align: left; font-size: 8px; text-transform: uppercase; }
        td { padding: 5px 6px; border-bottom: 1px solid #e5e5e7; vertical-align: top; }
        .badge-in { color: #059669; font-weight: bold; }
        .badge-out { color: #e30262; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <p class="eyebrow">CÍRCULO DE OFICIALES DEL EJÉRCITO · SIRECOE</p>
        <h1>Registro de Ingresos y Salidas – Garaje y Guardia</h1>
        <p class="sub">
            Fecha: {{ $dia }}
            @if($q !== '') · Filtro: "{{ $q }}" @endif
            · Total listados: {{ $movimientos->count() }} · En sitio ahora: {{ $enSitio }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Grado</th>
                <th>Nombre Completo</th>
                <th>Celular</th>
                <th>Placa</th>
                <th>Vehículo</th>
                <th>Categoría</th>
                <th>Lugar de ingreso</th>
                <th>Ingreso</th>
                <th>Salida</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movimientos as $m)
                <tr>
                    <td>{{ $m->grado ?? 'Civil' }}</td>
                    <td><strong>{{ $m->conductor }}</strong></td>
                    <td>{{ $m->telefono ?: '—' }}</td>
                    <td><strong>{{ $m->placa_display }}</strong></td>
                    <td>{{ $m->tipo_vehiculo }}</td>
                    <td>{{ $m->categoria }}</td>
                    <td>{{ $m->destino }}</td>
                    <td>{{ $m->fecha_ingreso->format('d/m H:i') }}</td>
                    <td>{{ $m->fecha_salida ? $m->fecha_salida->format('d/m H:i') : '—' }}</td>
                    <td class="{{ $m->estado === 'DENTRO' ? 'badge-in' : 'badge-out' }}">
                        {{ $m->estado === 'DENTRO' ? 'EN SITIO' : 'SALIÓ' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px;">No existen movimientos para los criterios seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
