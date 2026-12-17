@extends('templates.erp-layout', ['title' => 'Tarjeta Física COE (8.9 × 5.6 cm)'])

@section('content')
<style>
    @font-face {
        font-family: 'CoeCardFont';
        src: url('{{ asset('fonts/Oswald-SemiBold.ttf') }}') format('truetype');
        font-weight: 600;
        font-style: normal;
        font-display: swap;
    }

    .tarjeta-coe-font {
        font-family: 'CoeCardFont', 'Arial Narrow', Arial, sans-serif;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.04em;
        -webkit-font-smoothing: antialiased;
    }

    /* Medida real exacta del cartón verde COE: 8.9 cm ancho × 5.6 cm alto (borde verde 0.4 cm) */
    @page {
        size: 8.9cm 5.6cm;
        margin: 0;
    }

    @media print {
        html, body, main {
            width: 8.9cm !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        .no-print, aside, header, nav {
            display: none !important;
        }
        .tarjeta-print-root,
        .tarjeta-print-root > div {
            margin: 0 !important;
            padding: 0 !important;
            max-width: none !important;
        }
        .tarjeta-print-sheet {
            width: 8.9cm !important;
            height: 5.6cm !important;
            margin: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            page-break-after: always;
            break-after: page;
        }
        .tarjeta-print-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .ocultar-en-impresion {
            display: none !important;
        }
    }
</style>

<div
    x-data="{
        soloDatosCarton: true,
        caraImpresion: 'anverso',
        offsetX: parseFloat(localStorage.getItem('siscoe_card_offset_x') ?? '-4'),
        offsetY: parseFloat(localStorage.getItem('siscoe_card_offset_y') ?? '0.5'),
        guardarCalibracion() {
            localStorage.setItem('siscoe_card_offset_x', String(this.offsetX));
            localStorage.setItem('siscoe_card_offset_y', String(this.offsetY));
        },
        resetCalibracion() {
            this.offsetX = -4;
            this.offsetY = 0.5;
            this.guardarCalibracion();
        },
        imprimirCara(cara) {
            this.caraImpresion = cara;
            this.$nextTick(() => window.print());
        }
    }"
    class="tarjeta-print-root max-w-5xl mx-auto space-y-5 print:max-w-none print:space-y-0"
>
    <!-- Barra de Control e Impresión Calibrada (oculta al imprimir) -->
    <div class="no-print bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                        Cartón Preimpreso 8.9 × 5.6 cm
                    </span>
                    <span class="text-[11px] font-mono text-slate-500">
                        Borde verde: 0.4 cm · En Chrome: Márgenes Ninguno · Escala 100%
                    </span>
                </div>
                <h2 class="text-lg font-black text-slate-900 dark:text-white mt-1">Impresión Calibrada de Tarjeta COE</h2>
                <p class="text-xs text-slate-500">
                    Folio: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $tarjeta->codigo_tarjeta }}</strong>
                    · Recibo: <strong class="font-mono text-slate-800 dark:text-slate-200">{{ $tarjeta->inscripcion->pago?->comprobante?->numero_factura ?? 'S/F' }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cajas.ventanilla') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition-colors">
                    ← Ventanilla
                </a>
                <button
                    type="button"
                    @click="imprimirCara('anverso')"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white font-black text-xs shadow-sm transition-colors"
                >
                    Imprimir Anverso (1)
                </button>
                <button
                    type="button"
                    @click="imprimirCara('reverso')"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition-colors"
                >
                    Imprimir Reverso (2)
                </button>
                <button
                    type="button"
                    @click="imprimirCara('ambas')"
                    class="px-4 py-2 rounded-xl bg-[#FF0066] hover:bg-[#E6005C] text-white font-black text-xs shadow-md shadow-[#FF0066]/20 transition-colors"
                >
                    Ambas Caras (2 pág.)
                </button>
            </div>
        </div>

        <!-- Opciones de Calibración Fina en mm (guardada en el navegador de Caja) -->
        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
            <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                <input type="checkbox" x-model="soloDatosCarton" class="rounded border-slate-300 text-emerald-600">
                <span>Solo texto sobre cartulina preimpresa</span>
            </label>

            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                <span class="font-bold text-slate-500">Ajuste fino:</span>
                <label class="inline-flex items-center gap-1 bg-slate-50 dark:bg-slate-800 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700">
                    <span class="font-bold text-slate-500">X (mm):</span>
                    <input type="number" step="0.5" min="-15" max="15" x-model.number="offsetX" @change="guardarCalibracion()" class="w-14 border-0 bg-transparent p-0 font-mono font-bold text-slate-900 dark:text-white text-right focus:ring-0">
                </label>
                <label class="inline-flex items-center gap-1 bg-slate-50 dark:bg-slate-800 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700">
                    <span class="font-bold text-slate-500">Y (mm):</span>
                    <input type="number" step="0.5" min="-15" max="15" x-model.number="offsetY" @change="guardarCalibracion()" class="w-14 border-0 bg-transparent p-0 font-mono font-bold text-slate-900 dark:text-white text-right focus:ring-0">
                </label>
                <button type="button" x-show="offsetX !== -4 || offsetY !== 0.5" @click="resetCalibracion()" class="font-bold text-rose-600 hover:underline">
                    Reset Epson
                </button>
            </div>
        </div>
    </div>

    <!-- Vista Previa + Hojas de Impresión (8.9 cm × 5.6 cm exactos) -->
    <div class="flex flex-col xl:flex-row items-center justify-center gap-8 py-4 print:block print:p-0">
        <!-- Cara 1: Anverso -->
        <div class="flex flex-col items-center print:block" :class="caraImpresion === 'reverso' ? 'ocultar-en-impresion' : ''">
            <span class="no-print text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">
                Cara 1 · Anverso (8.9 × 5.6 cm)
            </span>
            @include('organisms.cajas.card-front', [
                'tarjeta' => $tarjeta,
                'barcodeSvg' => $barcodeSvg ?? '',
                'codigoBarras' => $codigoBarras ?? '',
                'disciplinaCorta' => $disciplinaCorta ?? '',
            ])
        </div>

        <!-- Cara 2: Reverso -->
        <div class="flex flex-col items-center print:block" :class="caraImpresion === 'anverso' ? 'ocultar-en-impresion' : ''">
            <span class="no-print text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">
                Cara 2 · Reverso · Casillas 1–31 (8.9 × 5.6 cm)
            </span>
            @include('organisms.cajas.card-back', ['tarjeta' => $tarjeta, 'qrSvg' => $qrSvg])
        </div>
    </div>

    <!-- Resumen de Auditoría (no imprimible) -->
    <div class="no-print bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-3">Detalle Financiero Registrado</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-slate-400 block">Importe Base:</span>
                <span class="font-bold font-mono text-slate-800 dark:text-white">Bs. {{ number_format($tarjeta->inscripcion->pago?->importe_base ?? 0, 2) }}</span>
            </div>
            <div>
                <span class="text-slate-400 block">Descuento:</span>
                <span class="font-bold font-mono text-emerald-600">Bs. {{ number_format($tarjeta->inscripcion->pago?->monto_descuento ?? 0, 2) }} ({{ $tarjeta->inscripcion->pago?->porcentaje_descuento ?? 0 }}%)</span>
            </div>
            <div>
                <span class="text-slate-400 block">Total Pagado:</span>
                <span class="font-black font-mono text-[#FF0066] text-sm">Bs. {{ number_format($tarjeta->inscripcion->pago?->importe_final ?? 0, 2) }}</span>
            </div>
            <div>
                <span class="text-slate-400 block">Cajero:</span>
                <span class="font-bold text-slate-800 dark:text-white">{{ $tarjeta->inscripcion->pago?->comprobante?->cajero?->name ?? 'Sistema' }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
