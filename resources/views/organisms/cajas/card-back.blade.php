@props([
    'tarjeta' => null,
    'qrSvg' => null,
])

@php
    $inscripcion = $tarjeta->inscripcion;
    $horario = $inscripcion->horarioCurso;
    $disciplina = $horario?->disciplina?->nombre ?? '';
    $rangoHora = $horario ? (substr($horario->hora_inicio, 0, 5) . ' - ' . substr($horario->hora_fin, 0, 5)) : '';
    $profesor = $horario?->nombre_instructores ?: 'ACCESO LIBRE';
    $clasesTxt = ($inscripcion->tarifa?->modalidad?->nombre ?? ($tarjeta->asistencias_permitidas . ' CLASES'))
        . ($disciplina ? ' (' . $disciplina . ')' : '');
@endphp

<!-- REVERSO (Cara 2) — Calibrado exactamente a 12.7 cm × 8.0 cm con casillas 1..31 y márgenes oficiales COE -->
<div
    class="tarjeta-print-sheet bg-white text-slate-900 rounded-md shadow-lg border border-emerald-700 relative overflow-hidden box-border flex flex-col justify-between"
    style="width: 12.7cm; height: 8cm;"
    :class="soloDatosCarton ? 'print:border-transparent' : ''"
>
    <!-- Borde superior preimpreso: días 1 al 9 -->
    <div class="grid grid-cols-9 bg-emerald-600 text-white text-[8px] font-black text-center leading-tight shrink-0"
         style="height: 0.6cm;"
         :class="soloDatosCarton ? 'print:invisible' : ''">
        @for($d = 1; $d <= 9; $d++)
            <div class="flex items-center justify-center border-r last:border-r-0 border-emerald-500">{{ $d }}</div>
        @endfor
    </div>

    <!-- Cuerpo central con bordes laterales preimpresos (izq 31..26, der 10..15) -->
    <div class="flex flex-1 min-h-0">
        <!-- Columna izquierda: 31..26 -->
        <div class="bg-emerald-600 text-white text-[7.5px] font-black flex flex-col justify-between text-center shrink-0"
             style="width: 0.65cm;"
             :class="soloDatosCarton ? 'print:invisible' : ''">
            @foreach([31, 30, 29, 28, 27, 26] as $d)
                <div class="flex-1 flex items-center justify-center border-b last:border-b-0 border-emerald-500">{{ $d }}</div>
            @endforeach
        </div>

        <!-- Interior de datos impresos (respetando márgenes y micro-calibración X/Y en mm) -->
        <div
            class="flex-1 flex flex-col justify-between text-[10.5px] leading-tight"
            style="padding: 0.3cm 0.35cm 0.15cm 0.3cm;"
        >
            <div
                class="flex-1 flex flex-col justify-between py-0.5"
                :style="'transform: translate(' + offsetX + 'mm, ' + offsetY + 'mm);'"
            >
                <div class="flex items-baseline gap-1.5">
                    <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Fecha de Inicio:</span>
                    <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-bold text-center text-slate-900" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                        {{ $inscripcion->fecha_inicio ? $inscripcion->fecha_inicio->format('d / m / Y') : '' }}
                    </span>
                </div>

                <div class="flex items-baseline gap-1.5">
                    <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Fecha de Finalización:</span>
                    <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-bold text-center text-slate-900" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                        {{ $tarjeta->fecha_vencimiento ? $tarjeta->fecha_vencimiento->format('d / m / Y') : '' }}
                    </span>
                </div>

                <div class="flex items-baseline gap-1.5">
                    <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">N° de Clases:</span>
                    <span class="flex-1 border-b border-dotted border-slate-400 font-bold uppercase text-slate-900 px-1 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                        {{ $clasesTxt }}
                    </span>
                </div>

                <div class="grid grid-cols-12 gap-1.5 items-baseline">
                    <div class="col-span-5 flex items-baseline gap-1">
                        <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Horario:</span>
                        <span class="flex-1 border-b border-dotted border-slate-400 font-mono font-bold text-slate-900 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                            {{ $rangoHora }}
                        </span>
                    </div>
                    <div class="col-span-7 flex items-baseline gap-1">
                        <span class="font-semibold text-slate-600 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">Prof.:</span>
                        <span class="flex-1 border-b border-dotted border-slate-400 font-bold uppercase text-slate-900 truncate" :class="soloDatosCarton ? 'print:border-transparent' : ''">
                            {{ $profesor }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Pie fijo del cartón verde COE (se oculta al imprimir sobre cartón preimpreso) -->
            <div class="space-y-0.5 pt-1 shrink-0" :class="soloDatosCarton ? 'print:invisible' : ''">
                <p class="text-[7.5px] text-emerald-700 font-bold text-center">
                    Comunícate con nosotros... 62375732 · 2794913
                </p>
                <p class="bg-slate-800 text-white text-[7px] font-bold text-center px-1.5 py-0.5 rounded-sm leading-tight">
                    NOTA: En caso de pérdida, deberá pagar 20 bs por la sustitución de la tarjeta.
                </p>
            </div>
        </div>

        <!-- Columna derecha: 10..15 -->
        <div class="bg-emerald-600 text-white text-[7.5px] font-black flex flex-col justify-between text-center shrink-0"
             style="width: 0.65cm;"
             :class="soloDatosCarton ? 'print:invisible' : ''">
            @foreach([10, 11, 12, 13, 14, 15] as $d)
                <div class="flex-1 flex items-center justify-center border-b last:border-b-0 border-emerald-500">{{ $d }}</div>
            @endforeach
        </div>
    </div>

    <!-- Borde inferior preimpreso: días 25 al 16 -->
    <div class="grid grid-cols-10 bg-emerald-600 text-white text-[8px] font-black text-center leading-tight shrink-0"
         style="height: 0.6cm;"
         :class="soloDatosCarton ? 'print:invisible' : ''">
        @foreach([25, 24, 23, 22, 21, 20, 19, 18, 17, 16] as $d)
            <div class="flex items-center justify-center border-r last:border-r-0 border-emerald-500">{{ $d }}</div>
        @endforeach
    </div>
</div>
