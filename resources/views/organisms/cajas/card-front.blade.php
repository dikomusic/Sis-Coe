@props([
    'tarjeta' => null,
])

@php
    $inscripcion = $tarjeta->inscripcion;
    $persona = $inscripcion->persona;
    $pago = $inscripcion->pago;
    $comprobante = $pago?->comprobante;
    $apellidos = trim(($persona->paterno ?? '') . ' ' . ($persona->materno ?? ''));
    $fechaIns = $inscripcion->fecha_inscripcion ?? $inscripcion->created_at;
@endphp

<!-- ANVERSO (Cara 1) — Calibrado exactamente a 12.7 cm × 8.0 cm con márgenes oficiales COE -->
<!-- Sup: 0.9 cm · Der: 0.5 cm · Inf: 0.6 cm · Izq: 0.4 cm · Encabezado: 0.3 cm · Pie: 0.3 cm -->
<div
    class="tarjeta-print-sheet bg-white text-slate-900 rounded-md shadow-lg border-[4px] border-emerald-600 relative overflow-hidden box-border flex flex-col justify-between"
    style="width: 12.7cm; height: 8cm; padding: 0.9cm 0.5cm 0.6cm 0.4cm;"
    :class="soloDatosCarton ? 'print:border-transparent' : ''"
>
    <!-- Zona Encabezado (0.3 cm) -->
    <div style="height: 0.3cm;" class="shrink-0 flex items-center justify-end text-[8px] font-mono text-slate-400" :class="soloDatosCarton ? 'print:invisible' : ''">
        <span>{{ $tarjeta->codigo_tarjeta }}</span>
    </div>

    <!-- Cuerpo de Datos Imprimibles (con micro-calibración X/Y en mm) -->
    <div
        class="flex-1 flex flex-col justify-between py-1 text-[11px] leading-tight"
        :style="'transform: translate(' + offsetX + 'mm, ' + offsetY + 'mm);'"
    >
        <!-- Línea 1: N° Recibo + Costo -->
        <div class="grid grid-cols-12 gap-3 items-baseline">
            <div class="col-span-7 flex items-baseline gap-1.5">
                <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">N° Recibo:</span>
                <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-black text-slate-900 px-1 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                    {{ $comprobante?->numero_factura ?? 'S/F' }}
                </span>
            </div>
            <div class="col-span-5 flex items-baseline gap-1.5">
                <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Costo:</span>
                <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-black text-slate-900 px-1" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                    Bs. {{ number_format((float) ($pago?->importe_final ?? 0), 2) }}
                </span>
            </div>
        </div>

        <!-- Línea 2: Nombres -->
        <div class="flex items-baseline gap-1.5">
            <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Nombres:</span>
            <span class="flex-1 border-b border-dotted border-slate-400 font-black uppercase text-slate-900 px-1 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                {{ $persona->nombres }}
            </span>
        </div>

        <!-- Línea 3: Apellidos -->
        <div class="flex items-baseline gap-1.5">
            <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Apellidos:</span>
            <span class="flex-1 border-b border-dotted border-slate-400 font-black uppercase text-slate-900 px-1 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                {{ $apellidos ?: '—' }}
            </span>
        </div>

        <!-- Línea 4: Cel. Ref. -->
        <div class="flex items-baseline gap-1.5">
            <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Cel. Ref.:</span>
            <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-bold text-slate-900 px-1 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                {{ $persona->telf_cel ?: ($persona->ci ? 'CI ' . $persona->ci : '') }}
            </span>
        </div>

        <!-- Línea 5: Fecha de Inscripción -->
        <div class="flex items-baseline gap-1.5">
            <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Fecha de Inscripción:</span>
            <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-bold text-slate-900 px-1 text-center" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                {{ $fechaIns ? $fechaIns->format('d / m / Y') : '' }}
            </span>
        </div>
    </div>

    <!-- Zona Pie de Página (0.3 cm) -->
    <div style="height: 0.3cm;" class="shrink-0"></div>
</div>
