<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Verificación de credencial · SISCOE</title>
<style>
    body { margin: 0; background: #0f172a; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1e293b; }
    header { display: flex; align-items: center; gap: 12px; padding: 20px; color: #fff; max-width: 480px; margin: 0 auto; }
    header strong { display: block; font-size: 18px; letter-spacing: .04em; }
    header span { font-size: 12px; color: #EDD00A; font-weight: 700; }
    main { background: #f8fafc; border-radius: 22px 22px 0 0; min-height: calc(100vh - 100px); padding: 24px 20px; box-sizing: border-box; max-width: 480px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
    .banda { display: flex; gap: 14px; align-items: center; padding: 18px; border-radius: 14px; border: 1px solid transparent; }
    .banda strong { display: block; font-size: 20px; }
    .vigente { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .anulada { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
    .vencida { background: #fffbeb; border-color: #fde68a; color: #92400e; }
    .caja { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 18px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
    .caja strong { font-size: 18px; color: #0f172a; }
    .caja p { margin: 4px 0 0; color: #64748b; font-size: 14px; }
    dl { margin: 0; display: grid; grid-template-columns: auto 1fr; }
    dt, dd { padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
    dt { color: #64748b; } dd { margin: 0; text-align: right; font-weight: 700; color: #0f172a; }
    dl > :nth-last-child(-n+2) { border-bottom: 0; }
    small { color: #64748b; font-size: 12px; line-height: 1.5; }
</style>
</head>
<body>
<header>
    @php($escudoPath = file_exists(resource_path('images/coe-escudo.jpg')) ? resource_path('images/coe-escudo.jpg') : public_path('images/logo-coe.jpg'))
    <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents($escudoPath)) }}" alt="Escudo COE" width="44" height="60" style="object-fit: cover; border-radius: 6px">
    <div><strong>VERIFICACIÓN</strong><span>Círculo de Oficiales del Ejército</span></div>
</header>
<main>
    <div class="banda {{ $estado }}" role="status">
        <svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $estado === 'vigente' ? 'M5 12.5l4.5 4.5L19 7' : 'M6 6l12 12M18 6L6 18' }}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <div>
            <strong>Credencial {{ $estado }}</strong>
            @if ($estado === 'vigente')
                La persona está habilitada.
            @elseif ($estado === 'vencida')
                Venció el {{ $credencial->fecha_vencimiento?->format('d/m/Y') }}.
            @else
                Estado inactivo ({{ $credencial->motivo }}).
            @endif
        </div>
    </div>
    <div class="caja">
        <strong>{{ $nombre }}</strong>
        <p>{{ $rol }}</p>
        @if ($ci) <p>CI {{ $ci }}</p> @endif
    </div>
    <dl class="caja">
        <dt>Credencial</dt><dd>N.º {{ $numero }}</dd>
        <dt>Emitida</dt><dd>{{ $credencial->fecha_emision?->format('d/m/Y') }}</dd>
        <dt>Vence</dt><dd>{{ $credencial->fecha_vencimiento?->format('d/m/Y') }}</dd>
    </dl>
    <small>Consultado el {{ now()->format('d/m/Y H:i') }}. Esta página muestra solo lo necesario para verificar la credencial.</small>
</main>
</body>
</html>
