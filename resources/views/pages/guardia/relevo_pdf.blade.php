<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Relevo del Servicio de Seguridad - {{ $reporte['fecha_texto'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #19191e; font-size: 11px; margin: 26px 32px; line-height: 1.42; }
        .doc-header { border-bottom: 3px solid #e30262; padding-bottom: 10px; margin-bottom: 12px; }
        .org { font-size: 13px; font-weight: bold; letter-spacing: 0.5px; color: #111116; }
        .filial { font-size: 12px; font-weight: bold; color: #b5014d; margin-top: 2px; }
        .title-box { background: #19191e; color: #ffffff; padding: 8px 12px; border-radius: 4px; margin-top: 8px; font-size: 12px; font-weight: bold; letter-spacing: 0.6px; }
        .meta-line { margin: 4px 0; font-size: 11px; }
        .intro { margin: 10px 0 12px; color: #26262b; }
        .sec-title { margin-top: 12px; margin-bottom: 5px; padding: 4px 8px; background: #f6f4f4; border-left: 3px solid #e30262; font-size: 11.5px; font-weight: bold; color: #19191e; }
        .bullet { margin: 2px 0 2px 12px; }
        .sub-bullet { margin: 2px 0 2px 26px; }
        .area-title { margin: 6px 0 3px; font-weight: bold; font-size: 11px; color: #19191e; }
        .badge-num { display: inline-block; background: #19191e; color: #fcc803; font-weight: bold; font-size: 9.5px; padding: 1px 5px; border-radius: 3px; margin-right: 4px; }
        .ok { color: #047857; font-weight: bold; }
        .closed { color: #b91c1c; font-weight: bold; }
        .pie-fecha { margin-top: 16px; font-size: 11px; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="doc-header">
        <div class="org">CÍRCULO DE OFICIALES DEL EJÉRCITO</div>
        <div class="filial">FILIAL "LA PAZ" · BOLIVIA</div>
        <div class="title-box">RELEVO DEL SERVICIO DE SEGURIDAD</div>
    </div>

    <p class="meta-line"><strong>Fecha:</strong> {{ $reporte['fecha_texto'] }}</p>
    <p class="meta-line"><strong>Hora de relevo:</strong> {{ $reporte['hora_relevo'] }}</p>

    <p class="intro">
        En cumplimiento a normas y procedimientos en actual vigencia, se procedió con el relevo del servicio de seguridad, registrándose las siguientes novedades:
    </p>

    <!-- 1. PERSONAL -->
    <div class="sec-title">1. PERSONAL</div>
    <div class="bullet">&bull; <strong>Personal Saliente:</strong> {{ $reporte['personal_saliente'] }}</div>
    <div class="bullet">&bull; <strong>Personal Entrante:</strong> {{ $reporte['personal_entrante'] }}</div>
    <div class="bullet">&bull; <strong>Fiscal de servicio:</strong> {{ $reporte['fiscal_servicio'] }}</div>
    @if(!empty($reporte['personal_nota']))
        <div class="bullet">{{ $reporte['personal_nota'] }}</div>
    @endif

    <!-- 2. NOVEDADES DE INSTALACIONES -->
    <div class="sec-title">2. NOVEDADES DE INSTALACIONES</div>
    <div class="bullet"><span class="badge-num">1</span> {{ $reporte['puerta_peatonal'] }}</div>
    <div class="bullet"><span class="badge-num">2</span> {{ $reporte['camaras_texto'] }}</div>
    <div class="bullet"><span class="badge-num">3</span> {{ $reporte['instalaciones_encabezado'] }}</div>
    @foreach($reporte['instalaciones_detalles'] as $linea)
        @if(trim($linea) !== '')
            <div class="sub-bullet">&bull; {{ $linea }}</div>
        @endif
    @endforeach

    <!-- 3. NOVEDADES DE PARQUEO -->
    <div class="sec-title">3. NOVEDADES DE PARQUEO</div>
    <div class="bullet">&bull; <strong>Vehículos parqueados:</strong> {{ $reporte['vehiculos_parqueados'] }}</div>
    <div class="bullet">&bull; <strong>Parqueos libres:</strong> {{ $reporte['parqueos_libres'] }}</div>
    <div class="bullet">&bull; <strong>vehículos del COE:</strong> {{ str_pad((string) $reporte['vehiculos_coe'], 2, '0', STR_PAD_LEFT) }}</div>
    @foreach($reporte['vehiculos_coe_detalles'] as $detalle)
        @if(trim($detalle) !== '')
            <div class="sub-bullet">&bull; {{ $detalle }}</div>
        @endif
    @endforeach
    <div class="bullet">&bull; <strong>motos parqueados</strong> {{ str_pad((string) $reporte['motos_parqueados'], 2, '0', STR_PAD_LEFT) }}</div>

    <!-- 4. ÁREAS EN FUNCIONAMIENTO -->
    <div class="sec-title">4. ÁREAS EN FUNCIONAMIENTO</div>
    @foreach($reporte['areas_funcionamiento'] as $areaFunc)
        <div class="bullet">
            &bull; <strong>{{ $areaFunc['nombre'] }}:</strong>
            @if(!empty($areaFunc['activa']))
                <span class="ok">[✓]</span>
            @else
                <span class="closed">[✗]</span>
            @endif
        </div>
    @endforeach

    <!-- 5. EVENTOS PROGRAMADOS -->
    <div class="sec-title">5. EVENTOS PROGRAMADOS</div>
    @foreach($reporte['eventos_salones'] as $salon)
        @if(trim($salon['nombre'] ?? '') !== '')
            <div class="bullet">&bull; <strong>{{ $salon['nombre'] }}:</strong> {{ $salon['estado'] ?? 'sin novedad' }}</div>
        @endif
    @endforeach

    @if(!empty($reporte['eventos_otras_areas']))
        <div class="area-title">OTRAS AREAS:</div>
        @foreach($reporte['eventos_otras_areas'] as $area)
            @if(trim($area['nombre'] ?? '') !== '')
                @php
                    $est = mb_strtolower(trim((string) ($area['estado'] ?? '')), 'UTF-8');
                    $cls = str_contains($est, 'abierto') ? 'ok' : (str_contains($est, 'cerrado') ? 'closed' : '');
                @endphp
                <div class="bullet">&bull; <strong>{{ $area['nombre'] }}:</strong> <span class="{{ $cls }}">( {{ $area['estado'] ?? '' }} )</span></div>
            @endif
        @endforeach
    @endif

    <!-- 6. CONSIGNAS -->
    <div class="sec-title">6. CONSIGNAS</div>
    @foreach($reporte['consignas_lineas'] as $cLinea)
        @if(trim($cLinea) !== '')
            <div class="bullet">&bull; {{ $cLinea }}</div>
        @endif
    @endforeach

    <div class="pie-fecha">
        <div><strong>Fecha:</strong> {{ $reporte['fecha_corta'] }}</div>
        <div><strong>COE FILIAL "LA PAZ"</strong></div>
    </div>
</body>
</html>
