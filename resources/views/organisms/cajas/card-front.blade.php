@props([
    'tarjeta' => null,
    'barcodeSvg' => '',
    'codigoBarras' => '',
    'disciplinaCorta' => '',
])

@php
    $inscripcion = $tarjeta->inscripcion;
    $persona = $inscripcion->persona;
    $pago = $inscripcion->pago;
    $comprobante = $pago?->comprobante;
    $apellidos = trim(($persona->paterno ?? '') . ' ' . ($persona->materno ?? ''));
    $fechaIns = $inscripcion->fecha_inscripcion ?? $inscripcion->created_at;
    $diaIns = $fechaIns ? $fechaIns->format('d') : '';
    $mesIns = $fechaIns ? $fechaIns->format('m') : '';
    $anioIns = $fechaIns ? $fechaIns->format('Y') : '';
    $importeFinal = (float) ($pago?->importe_final ?? 0);
    $costoTxt = fmod($importeFinal, 1.0) == 0.0
        ? ('Bs ' . number_format($importeFinal, 0))
        : ('Bs ' . number_format($importeFinal, 2));
@endphp

<!--
    ANVERSO (Cara 1) — Cartón verde COE real: 8.9 cm ancho × 5.6 cm alto
    Margen verde preimpreso: 0.4 cm en los 4 bordes
    Coordenadas exactas desde borde inferior-izquierdo (0, 0):
      • Disciplina corta: left 0.85 cm, bottom 4.45 cm (NATACION G / NATACION P / NATACION L · esquina sup-izq libre de margen Epson)
      • Código de barras: right 0.7 cm, bottom 4.3 cm  (Code 128B SVG escaneable)
      • N° Recibo:        left 2.5 cm,  bottom 3.8 cm
      • Costo:            left 7.0 cm,  bottom 3.8 cm
      • Nombres:          left 2.5 cm,  bottom 3.0 cm
      • Apellidos:        left 2.5 cm,  bottom 2.2 cm
      • Cel. Ref.:        left 2.5 cm,  bottom 1.5 cm
      • Fecha Ins:        Día left 5.25 cm | Mes left 6.05 cm | Año left 7.4 cm (todo a bottom 0.65 cm)
-->
<div
    class="tarjeta-print-sheet bg-white text-slate-900 shadow-lg relative overflow-hidden box-border"
    style="width: 8.9cm; height: 5.6cm;"
>
    <!-- Marco verde preimpreso (0.4 cm) — solo referencia visual en pantalla; oculto al imprimir sobre cartulina -->
    <div
        class="absolute inset-0 pointer-events-none border-emerald-600"
        style="border-width: 0.4cm; border-style: solid;"
        :class="soloDatosCarton ? 'print:hidden' : ''"
    ></div>

    <!-- Guías de texto preimpreso del cartón (ocultas al imprimir sobre cartulina) -->
    <div
        class="absolute inset-0 pointer-events-none text-[8.5px] font-semibold text-slate-500 leading-none select-none"
        :class="soloDatosCarton ? 'print:hidden' : ''"
    >
        <!-- Línea N° Recibo + Costo (3.8 cm arriba) -->
        <span class="absolute" style="left: 0.55cm; bottom: 3.8cm;">N° Recibo:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 2.35cm; bottom: 3.76cm; width: 3.5cm;"></span>
        <span class="absolute" style="left: 6.0cm; bottom: 3.8cm;">Costo:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 6.95cm; bottom: 3.76cm; width: 1.45cm;"></span>

        <!-- Línea Nombres (3.0 cm arriba) -->
        <span class="absolute" style="left: 0.55cm; bottom: 3.0cm;">Nombres:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 2.35cm; bottom: 2.96cm; width: 6.0cm;"></span>

        <!-- Línea Apellidos (2.2 cm arriba) -->
        <span class="absolute" style="left: 0.55cm; bottom: 2.2cm;">Apellidos:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 2.35cm; bottom: 2.16cm; width: 6.0cm;"></span>

        <!-- Línea Cel. Ref. (1.5 cm arriba) -->
        <span class="absolute" style="left: 0.55cm; bottom: 1.5cm;">Cel. Ref.:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 2.35cm; bottom: 1.46cm; width: 6.0cm;"></span>

        <!-- Línea Fecha de Inscripción (0.65 cm arriba) -->
        <span class="absolute" style="left: 0.55cm; bottom: 0.65cm;">Fecha de Inscripción:</span>
        <span class="absolute border-b border-dotted border-slate-400" style="left: 3.65cm; bottom: 0.61cm; width: 4.7cm;"></span>
        <span class="absolute text-slate-400" style="left: 5.78cm; bottom: 0.65cm;">/</span>
        <span class="absolute text-slate-400" style="left: 7.08cm; bottom: 0.65cm;">/</span>
    </div>

    <!-- CAPA DE DATOS IMPRIMIBLES (tipografía unificada CoeCardFont + coordenadas exactas + micro-calibración X/Y) -->
    <div
        class="tarjeta-coe-font absolute inset-0 leading-none text-slate-950 text-[13.5px]"
        :style="'transform: translate(' + offsetX + 'mm, ' + offsetY + 'mm);'"
    >
        <!-- Banda Superior: Disciplina grande en esquina superior izquierda (0.85 cm para librar margen físico Epson) + Código de Barras derecha -->
        @if($disciplinaCorta !== '')
            <span
                class="absolute uppercase text-slate-950 truncate"
                style="left: 0.85cm; bottom: 4.45cm; max-width: 4.6cm; font-size: 22px; letter-spacing: 0.04em;"
            >
                {{ $disciplinaCorta }}
            </span>
        @endif

        @if(!empty($barcodeSvg))
            <div
                class="absolute flex flex-col items-center"
                style="right: 0.7cm; bottom: 4.3cm; width: 2.6cm;"
            >
                <div style="width: 2.6cm; height: 0.48cm;">
                    {!! $barcodeSvg !!}
                </div>
                <span class="text-slate-900 leading-none" style="font-size: 6.5px; letter-spacing: 0.18em; margin-top: 1.5px;">
                    {{ $codigoBarras ?: $tarjeta->id }}
                </span>
            </div>
        @endif

        <!-- N° Recibo: 2.5 cm derecha, 3.8 cm arriba -->
        <span
            class="absolute truncate"
            style="left: 2.5cm; bottom: 3.8cm; max-width: 3.3cm; font-size: 14px;"
        >
            {{ $comprobante?->numero_factura ?? 'S/F' }}
        </span>

        <!-- Costo: 7.0 cm derecha, 3.8 cm arriba -->
        <span
            class="absolute truncate"
            style="left: 7.0cm; bottom: 3.8cm; max-width: 1.45cm; font-size: 12.5px;"
        >
            {{ $costoTxt }}
        </span>

        <!-- Nombres: 2.5 cm derecha, 3.0 cm arriba -->
        <span
            class="absolute uppercase truncate"
            style="left: 2.5cm; bottom: 3.0cm; max-width: 5.9cm; font-size: 14.5px;"
        >
            {{ $persona->nombres }}
        </span>

        <!-- Apellidos: 2.5 cm derecha, 2.2 cm arriba -->
        <span
            class="absolute uppercase truncate"
            style="left: 2.5cm; bottom: 2.2cm; max-width: 5.9cm; font-size: 14.5px;"
        >
            {{ $apellidos ?: '—' }}
        </span>

        <!-- Cel. Ref.: 2.5 cm derecha, 1.5 cm arriba -->
        <span
            class="absolute truncate"
            style="left: 2.5cm; bottom: 1.5cm; max-width: 5.9cm; font-size: 13px;"
        >
            {{ $persona->telf_cel ?: ($persona->ci ? 'CI ' . $persona->ci : '') }}
        </span>

        <!-- Fecha de Inscripción (todo a 0.65 cm arriba): Día 5.25 cm · Mes 6.05 cm · Año 7.4 cm -->
        <span
            class="absolute"
            style="left: 5.25cm; bottom: 0.65cm; font-size: 14px;"
        >
            {{ $diaIns }}
        </span>
        <span
            class="absolute"
            style="left: 6.05cm; bottom: 0.65cm; font-size: 14px;"
        >
            {{ $mesIns }}
        </span>
        <span
            class="absolute"
            style="left: 7.4cm; bottom: 0.65cm; font-size: 14px;"
        >
            {{ $anioIns }}
        </span>
    </div>
</div>
