<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $informe->numero }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #26262b;
            font-size: 10px;
            margin: 0;
            padding: 20px;
        }
        .header {
            background-color: #0b0b0d;
            color: #ffffff;
            padding: 18px 20px;
            border-bottom: 4px solid #e30262;
            margin-bottom: 16px;
        }
        .header .eyebrow {
            color: #fcc803;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 0 0 6px 0;
        }
        .header h1 {
            font-size: 15px;
            margin: 0 0 4px 0;
        }
        .header .num {
            color: #b5b5bd;
            font-size: 9px;
            margin: 0;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta td {
            padding: 5px 8px;
            border: 1px solid #ece9ea;
            vertical-align: top;
        }
        .meta .lbl {
            font-size: 8px;
            text-transform: uppercase;
            color: #8c8c94;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .section-bar {
            background-color: #19191e;
            color: #ffffff;
            padding: 6px 10px;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 12px;
            margin-bottom: 6px;
        }
        .rectifica {
            background-color: #fff8d8;
            border: 1px solid #fcc803;
            color: #6f5900;
            padding: 8px 10px;
            font-weight: bold;
            margin-bottom: 12px;
        }
        .list-item {
            padding: 5px 0;
            border-bottom: 1px solid #ece9ea;
        }
        .foto-box {
            margin-top: 6px;
            margin-bottom: 4px;
        }
        .foto-box img {
            max-width: 240px;
            max-height: 170px;
            border: 1px solid #dedbdd;
        }
        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #ece9ea;
            font-size: 8.5px;
            color: #8c8c94;
        }
    </style>
</head>
<body>
    @php
        $esSalonero = $informe->turno === 'Turno Salonero';
        $ingresos = $informe->ingresos_snapshot ?? [];
        $salidas = $informe->salidas_snapshot ?? [];
        $dentro = $informe->vehiculos_dentro_snapshot ?? [];
        $novedades = $informe->novedades_snapshot ?? [];
    @endphp

    <div class="header">
        <p class="eyebrow">CÍRCULO DE OFICIALES DEL EJÉRCITO · COE</p>
        <h1>Informe de cierre de turno – {{ $esSalonero ? 'Guardia Salonero' : 'Garaje y Guardia' }}</h1>
        <p class="num">{{ $informe->numero }}</p>
    </div>

    @if($informe->rectifica_numero)
        <div class="rectifica">
            RECTIFICACIÓN ADICIONAL DEL INFORME {{ $informe->rectifica_numero }}. El documento original permanece inalterado.
        </div>
    @endif

    <table class="meta">
        <tr>
            <td><span class="lbl">Estado</span>Cerrado</td>
            <td><span class="lbl">Turno y horario</span>{{ $informe->turno }} · {{ $informe->horario_texto }}</td>
        </tr>
        <tr>
            <td><span class="lbl">Responsable saliente</span>{{ $informe->guardia_saliente }}</td>
            <td><span class="lbl">Guardia entrante</span>{{ $informe->guardia_entrante }}</td>
        </tr>
        <tr>
            <td colspan="2"><span class="lbl">Generado</span>{{ $informe->generado_en }}</td>
        </tr>
    </table>

    <div class="section-bar">RESUMEN ESTADÍSTICO</div>
    @if($esSalonero)
        <p>
            Turno: <strong>{{ $informe->turno }}</strong> &nbsp;|&nbsp;
            Novedades registradas: <strong>{{ count($novedades) }}</strong>
        </p>
    @else
        <p>
            Ingresos: <strong>{{ count($ingresos) }}</strong> &nbsp;|&nbsp;
            Salidas: <strong>{{ count($salidas) }}</strong> &nbsp;|&nbsp;
            Vehículos dentro al cierre: <strong>{{ count($dentro) }} / {{ $capacidad }}</strong> &nbsp;|&nbsp;
            Novedades: <strong>{{ count($novedades) }}</strong>
        </p>

        <div class="section-bar">INGRESOS REGISTRADOS DURANTE EL TURNO</div>
        @forelse($ingresos as $idx => $v)
            <div class="list-item">{{ $idx + 1 }}. {{ $v['hora'] ?? '' }} | <strong>{{ $v['placa'] ?? '' }}</strong> | {{ $v['conductor'] ?? '' }} | {{ $v['categoria'] ?? '' }} | {{ $v['destino'] ?? '' }}</div>
        @empty
            <p>Sin ingresos registrados.</p>
        @endforelse

        <div class="section-bar">SALIDAS OCURRIDAS DURANTE EL TURNO</div>
        @forelse($salidas as $idx => $v)
            <div class="list-item">{{ $idx + 1 }}. {{ $v['hora'] ?? '' }} | <strong>{{ $v['placa'] ?? '' }}</strong> | {{ $v['conductor'] ?? '' }} | permanencia {{ $v['duracion'] ?? '' }}</div>
        @empty
            <p>Sin salidas registradas.</p>
        @endforelse
    @endif

    <div class="section-bar">NOVEDADES DEL TURNO</div>
    @forelse($novedades as $idx => $n)
        <div class="list-item">
            <div>{{ $idx + 1 }}. {{ $n['hora'] ?? '' }} | <strong>{{ $n['tipo'] ?? '' }}</strong> | {{ $n['descripcion'] ?? '' }} | {{ $n['responsable'] ?? '' }}</div>
            @if(!empty($n['foto']))
                <div class="foto-box">
                    <img src="{{ $n['foto'] }}" alt="Foto de novedad {{ $idx + 1 }}">
                </div>
            @endif
        </div>
    @empty
        <p>Sin novedades registradas.</p>
    @endforelse

    @if(!$esSalonero)
        <div class="section-bar">VEHÍCULOS QUE PERMANECEN DENTRO</div>
        @forelse($dentro as $idx => $v)
            <div class="list-item">{{ $idx + 1 }}. <strong>{{ $v['placa'] ?? '' }}</strong> | {{ $v['conductor'] ?? '' }} | ingreso {{ $v['ingreso'] ?? '' }} | {{ $v['destino'] ?? '' }}</div>
        @empty
            <p>Ningún vehículo permanece dentro.</p>
        @endforelse
    @endif

    <div class="section-bar">OBSERVACIONES DEL TURNO</div>
    <p>{{ $informe->observaciones ?: 'Sin observaciones.' }}</p>
    @if($informe->novedades_importantes)
        <p><strong>Novedades importantes:</strong> {{ $informe->novedades_importantes }}</p>
    @endif

    <div class="footer">
        SIRECOE · Círculo de Oficiales del Ejército (COE)
    </div>
</body>
</html>
