<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Credenciales</title>
<style>
    @font-face { font-family: 'Oswald'; font-weight: 600; src: url('{{ resource_path('fonts/Oswald-SemiBold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: 400; src: url('{{ resource_path('fonts/Inter-Regular.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: 600; src: url('{{ resource_path('fonts/Inter-SemiBold.ttf') }}') format('truetype'); }

    @page { margin: 0; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Inter', sans-serif; font-size: 6pt; }

    .lado { position: relative; width: 85.6mm; height: 53.9mm; page-break-after: always; }
    .fondo { left: -0.5mm; top: -0.5mm; width: 86.6mm; height: 55mm; }
    .lado.ultimo { page-break-after: auto; }
    .abs { position: absolute; }

    /* Anverso */
    .anverso { color: #FFFFFF; }
    .anverso .fondo { background: #0E0E11; }
    .marco { left: 2.2mm; top: 2.2mm; width: 80.0mm; height: 48.4mm; border: 0.6mm solid #E40261; border-radius: 2.5mm; }
    .foto { left: 5mm; top: 5.5mm; width: 21mm; height: 27mm; border-radius: 1.2mm; background: #2A2A30; }
    .foto img { width: 21mm; height: 27mm; border-radius: 1.2mm; }
    .sin-foto { padding-top: 11.5mm; text-align: center; color: #8E8D96; font-size: 5.5pt; }
    .tipo { left: 5mm; top: 34mm; width: 21mm; text-align: center; padding: 0.6mm 0; border-radius: 1mm; font-family: 'Oswald'; font-weight: 600; font-size: 6pt; letter-spacing: 0.3pt; }
    .tipo.socio { background: #D7AE36; color: #0E0E11; }
    .tipo.beneficiario { background: #E40261; color: #FFFFFF; }
    .encabezado { left: 30mm; top: 5.2mm; width: 51mm; color: #D7AE36; font-family: 'Oswald'; font-weight: 600; font-size: 6.2pt; letter-spacing: 0.3pt; }
    .encabezado img { width: 2.8mm; height: 2.8mm; vertical-align: -0.6mm; margin-right: 0.8mm; }
    .nombre { left: 30mm; top: 10.5mm; width: 51mm; font-family: 'Oswald'; font-weight: 600; line-height: 1.08; }
    .rol { left: 30mm; top: 25mm; width: 51mm; font-size: 5.6pt; color: #E6E5EA; }
    .dato { top: 33.5mm; }
    .dato .etiqueta { font-size: 4.8pt; color: #B4B3BA; letter-spacing: 0.3pt; }
    .dato .valor { font-size: 7pt; font-weight: 600; margin-top: 0.4mm; }
    .vence .valor { color: #D7AE36; }
    .pie { left: 30mm; top: 44.5mm; width: 51mm; font-size: 4.8pt; color: #8E8D96; }

    /* Reverso */
    .reverso { color: #1A1A1F; }
    .reverso .fondo { background: #FFFFFF; }
    .marco-r { left: 2.2mm; top: 2.2mm; width: 80.0mm; height: 48.4mm; border: 0.6mm solid #0E0E11; border-radius: 2.5mm; }
    .escudo { left: 5mm; top: 5mm; width: 10mm; height: 13.6mm; }
    .titulo-r { left: 17.5mm; top: 5.6mm; width: 36mm; font-family: 'Oswald'; font-weight: 600; font-size: 7pt; line-height: 1.15; }
    .texto-r { left: 5mm; top: 20.5mm; width: 49mm; font-size: 5.4pt; line-height: 1.4; }
    .datos-r { left: 5mm; top: 30mm; width: 49mm; font-size: 5.4pt; line-height: 1.5; }
    .firma { left: 5mm; top: 43.5mm; width: 36mm; border-top: 0.25mm solid #1A1A1F; padding-top: 0.6mm; font-size: 4.8pt; color: #5F5E66; }
    .qr { left: 57mm; top: 7mm; width: 24mm; height: 24mm; }
    .qr-texto { left: 55mm; top: 32.5mm; width: 28mm; text-align: center; font-size: 4.8pt; color: #5F5E66; line-height: 1.4; }
    b { font-weight: 600; }
    .qr-texto b { color: #1A1A1F; font-size: 5.6pt; letter-spacing: 0.4pt; }
</style>
</head>
<body>
@foreach ($tarjetas as $t)
    <div class="lado anverso{{ $loop->last && ! $reverso ? ' ultimo' : '' }}">
        <div class="abs fondo"></div>
        <div class="abs marco"></div>
        <div class="abs foto">
            @if ($t['foto'])
                <img src="{{ $t['foto'] }}" alt="">
            @else
                <div class="sin-foto">SIN FOTO</div>
            @endif
        </div>
        <div class="abs tipo {{ strtolower($t['tipo']) }}">{{ $t['tipo'] }}</div>
        <div class="abs encabezado"><img src="{{ $estrella }}" alt="">CÍRCULO DE OFICIALES DEL EJÉRCITO</div>
        <div class="abs nombre" style="font-size: {{ $t['tamano_nombre'] }}pt">{{ $t['apellidos'] }}<br>{{ $t['nombres'] }}</div>
        <div class="abs rol">{{ $t['rol'] }}</div>
        <div class="abs dato" style="left: 30mm; width: 22mm"><div class="etiqueta">CI</div><div class="valor">{{ $t['ci'] }}</div></div>
        <div class="abs dato" style="left: 53mm; width: 11mm"><div class="etiqueta">SANGRE</div><div class="valor">{{ $t['sangre'] }}</div></div>
        <div class="abs dato vence" style="left: 65mm; width: 17mm"><div class="etiqueta">VENCE</div><div class="valor">{{ $t['vence'] }}</div></div>
        <div class="abs pie">N.º {{ $t['numero'] }} · Emitida {{ $t['emitida'] }}</div>
    </div>

    @if ($reverso)
        <div class="lado reverso{{ $loop->last ? ' ultimo' : '' }}">
            <div class="abs fondo"></div>
            <div class="abs marco-r"></div>
            <img class="abs escudo" src="{{ $escudo }}" alt="">
            <div class="abs titulo-r">CÍRCULO DE OFICIALES<br>DEL EJÉRCITO</div>
            <div class="abs texto-r">Credencial personal e intransferible. Si la encuentra, devuélvala a la secretaría del Círculo.</div>
            <div class="abs datos-r">
                COSSMIL: <b>{{ $t['cossmil'] }}</b><br>
                Credencial N.º <b>{{ $t['numero'] }}</b>
            </div>
            <div class="abs firma">Firma y sello</div>
            <img class="abs qr" src="{{ $t['qr'] }}" alt="">
            <div class="abs qr-texto">Escanee para verificar<br><b>{{ $t['codigo_corto'] }}</b></div>
        </div>
    @endif
@endforeach
</body>
</html>
