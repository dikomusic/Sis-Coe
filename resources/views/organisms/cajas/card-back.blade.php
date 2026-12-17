@props([
    'tarjeta' => null,
    'qrSvg' => null,
])

@php
    $inscripcion = $tarjeta->inscripcion;
    $horario = $inscripcion->horarioCurso;
    $fechaInicio = $inscripcion->fecha_inicio;
    $fechaFin = $tarjeta->fecha_vencimiento ?? $inscripcion->fecha_fin;

    $diaIni = $fechaInicio ? $fechaInicio->format('d') : '';
    $mesIni = $fechaInicio ? $fechaInicio->format('m') : '';
    $anioIni = $fechaInicio ? $fechaInicio->format('Y') : '';

    $diaFin = $fechaFin ? $fechaFin->format('d') : '';
    $mesFin = $fechaFin ? $fechaFin->format('m') : '';
    $anioFin = $fechaFin ? $fechaFin->format('Y') : '';

    $rangoHora = $horario ? (substr($horario->hora_inicio, 0, 5) . ' - ' . substr($horario->hora_fin, 0, 5)) : '';
    $profesor = trim((string) ($horario?->nombre_instructores ?: 'ACCESO LIBRE'));
    $clasesTxt = $inscripcion->tarifa?->modalidad?->nombre
        ?? ($tarjeta->asistencias_permitidas . ' CLASES');
    $profFontSize = mb_strlen($profesor) > 20 ? '8.5px' : '9.5px';
@endphp

<!--
    REVERSO (Cara 2) — Cartón verde COE real: 8.9 cm ancho × 5.6 cm alto
    Márgenes verdes preimpresos (casillas 1..31): 0.4 cm en los 4 bordes
    Coordenadas exactas desde borde inferior-izquierdo (0, 0):
      • Fecha de Inicio:       bottom 4.40 cm | Día left 4.0 cm | Mes left 5.3 cm  | Año left 6.4 cm
      • Fecha de Finalización: bottom 3.65 cm | Día left 4.5 cm | Mes left 5.75 cm | Año left 7.0 cm (barras / en 5.2 y 6.7 cm)
      • N° de Clases:          bottom 2.90 cm | left 2.5 cm
      • Horario:               bottom 2.20 cm | left 1.5 cm (espacio: 2.4 cm)
      • Prof.:                 bottom 2.20 cm | left 5.0 cm (espacio: 3.2 cm)
-->
<div
    class="tarjeta-print-sheet bg-white text-slate-900 shadow-lg relative overflow-hidden box-border"
    style="width: 8.9cm; height: 5.6cm;"
>
    <!-- MARCO VERDE PREIMPRESO CON CASILLAS 1–31 (0.4 cm en los 4 lados; oculto al imprimir sobre cartulina) -->
    <div
        class="absolute inset-0 pointer-events-none select-none"
        :class="soloDatosCarton ? 'print:hidden' : ''"
    >
        <!-- Borde superior: días 1 al 9 (0.4 cm) -->
        <div
            class="absolute top-0 left-0 right-0 grid grid-cols-9 bg-emerald-600 text-white text-[6.5px] font-black text-center leading-none"
            style="height: 0.4cm;"
        >
            @for($d = 1; $d <= 9; $d++)
                <div class="flex items-center justify-center border-r last:border-r-0 border-emerald-500">{{ $d }}</div>
            @endfor
        </div>

        <!-- Borde inferior: días 25 al 16 (0.4 cm) -->
        <div
            class="absolute bottom-0 left-0 right-0 grid grid-cols-10 bg-emerald-600 text-white text-[6.5px] font-black text-center leading-none"
            style="height: 0.4cm;"
        >
            @foreach([25, 24, 23, 22, 21, 20, 19, 18, 17, 16] as $d)
                <div class="flex items-center justify-center border-r last:border-r-0 border-emerald-500">{{ $d }}</div>
            @endforeach
        </div>

        <!-- Borde izquierdo: días 31 al 26 (0.4 cm) -->
        <div
            class="absolute left-0 bg-emerald-600 text-white text-[6.5px] font-black flex flex-col justify-between text-center"
            style="top: 0.4cm; bottom: 0.4cm; width: 0.4cm;"
        >
            @foreach([31, 30, 29, 28, 27, 26] as $d)
                <div class="flex-1 flex items-center justify-center border-b last:border-b-0 border-emerald-500">{{ $d }}</div>
            @endforeach
        </div>

        <!-- Borde derecho: días 10 al 15 (0.4 cm) -->
        <div
            class="absolute right-0 bg-emerald-600 text-white text-[6.5px] font-black flex flex-col justify-between text-center"
            style="top: 0.4cm; bottom: 0.4cm; width: 0.4cm;"
        >
            @foreach([10, 11, 12, 13, 14, 15] as $d)
                <div class="flex-1 flex items-center justify-center border-b last:border-b-0 border-emerald-500">{{ $d }}</div>
            @endforeach
        </div>

        <!-- GUÍAS DE TEXTO PREIMPRESO DEL CARTÓN (ocultas al imprimir sobre cartulina) -->
        <div class="absolute inset-0 text-[8.5px] font-semibold text-slate-500 leading-none">
            <!-- Fecha de Inicio (4.4 cm arriba) -->
            <span class="absolute" style="left: 0.55cm; bottom: 4.4cm;">Fecha de Inicio:</span>
            <span class="absolute border-b border-dotted border-slate-400" style="left: 3.1cm; bottom: 4.36cm; width: 5.2cm;"></span>
            <span class="absolute text-slate-400" style="left: 4.85cm; bottom: 4.4cm;">/</span>
            <span class="absolute text-slate-400" style="left: 6.0cm; bottom: 4.4cm;">/</span>

            <!-- Fecha de Finalización (3.65 cm arriba · barras / en 5.2 cm y 6.7 cm) -->
            <span class="absolute" style="left: 0.55cm; bottom: 3.65cm;">Fecha de Finalización:</span>
            <span class="absolute border-b border-dotted border-slate-400" style="left: 3.85cm; bottom: 3.61cm; width: 4.5cm;"></span>
            <span class="absolute text-slate-400" style="left: 5.2cm; bottom: 3.65cm;">/</span>
            <span class="absolute text-slate-400" style="left: 6.7cm; bottom: 3.65cm;">/</span>

            <!-- N° de Clases (2.9 cm arriba) -->
            <span class="absolute" style="left: 0.55cm; bottom: 2.9cm;">N° de Clases:</span>
            <span class="absolute border-b border-dotted border-slate-400" style="left: 2.4cm; bottom: 2.86cm; width: 5.95cm;"></span>

            <!-- Horario (2.2 cm arriba, espacio 2.4 cm) + Prof. (2.2 cm arriba, espacio 3.2 cm) -->
            <span class="absolute" style="left: 0.55cm; bottom: 2.2cm;">Horario:</span>
            <span class="absolute border-b border-dotted border-slate-400" style="left: 1.5cm; bottom: 2.16cm; width: 2.4cm;"></span>
            <span class="absolute" style="left: 4.15cm; bottom: 2.2cm;">Prof.:</span>
            <span class="absolute border-b border-dotted border-slate-400" style="left: 5.0cm; bottom: 2.16cm; width: 3.2cm;"></span>

            <!-- Pie fijo del cartón verde COE -->
            <div class="absolute space-y-0.5 text-center" style="left: 0.55cm; right: 0.55cm; bottom: 0.55cm;">
                <p class="text-[6px] text-emerald-700 font-bold leading-none">
                    Comunícate con nosotros... 62375732 · 2794913
                </p>
                <p class="bg-slate-800 text-white text-[5.5px] font-bold px-1 py-0.5 rounded-xs leading-none">
                    NOTA: En caso de pérdida, deberá pagar 20 bs por la sustitución de la tarjeta.
                </p>
            </div>
        </div>
    </div>

    <!-- CAPA DE DATOS IMPRIMIBLES (tipografía unificada CoeCardFont + coordenadas exactas + micro-calibración X/Y) -->
    <div
        class="tarjeta-coe-font absolute inset-0 leading-none text-slate-950 text-[12px]"
        :style="'transform: translate(' + offsetX + 'mm, ' + offsetY + 'mm);'"
    >
        <!-- 1. Fecha de Inicio (altura 4.4 cm): Día 4.0 cm · Mes 5.3 cm · Año 6.4 cm -->
        <span class="absolute" style="left: 4.0cm; bottom: 4.4cm;">{{ $diaIni }}</span>
        <span class="absolute" style="left: 5.3cm; bottom: 4.4cm;">{{ $mesIni }}</span>
        <span class="absolute" style="left: 6.4cm; bottom: 4.4cm;">{{ $anioIni }}</span>

        <!-- 2. Fecha de Finalización (altura 3.65 cm · barras / en 5.2 y 6.7 cm): Día 4.5 cm · Mes 5.75 cm · Año 7.0 cm -->
        <span class="absolute" style="left: 4.5cm; bottom: 3.65cm;">{{ $diaFin }}</span>
        <span class="absolute" style="left: 5.75cm; bottom: 3.65cm;">{{ $mesFin }}</span>
        <span class="absolute" style="left: 7.0cm; bottom: 3.65cm;">{{ $anioFin }}</span>

        <!-- 3. N° de Clases (altura 2.9 cm, derecha 2.5 cm) -->
        <span
            class="absolute uppercase truncate"
            style="left: 2.5cm; bottom: 2.9cm; max-width: 5.8cm;"
        >
            {{ $clasesTxt }}
        </span>

        <!-- 4. Horario (altura 2.2 cm, derecha 1.5 cm, espacio 2.4 cm) -->
        <span
            class="absolute truncate"
            style="left: 1.5cm; bottom: 2.2cm; width: 2.4cm; max-width: 2.4cm; font-size: 9.5px;"
        >
            {{ $rangoHora }}
        </span>

        <!-- 5. Prof. (altura 2.2 cm, derecha 5.0 cm, espacio 3.2 cm) -->
        <span
            class="absolute uppercase truncate"
            style="left: 5.0cm; bottom: 2.2cm; width: 3.2cm; max-width: 3.2cm; font-size: {{ $profFontSize }};"
        >
            {{ $profesor }}
        </span>
    </div>
</div>
