<!-- Molécula: Franja de Arqueo (Facturado vs Recibos, Rango de Facturas, Anulados) y KPIs Financieros -->
<div class="space-y-4">
    <!-- Arqueo de Caja -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Facturación Externa</span>
            <p class="text-lg font-black font-mono text-emerald-700 dark:text-emerald-400 mt-0.5">Bs. {{ number_format($totalFacturado ?? 0, 2) }}</p>
            <span class="text-[10px] text-slate-400">Facturas oficiales emitidas</span>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recibos Internos</span>
            <p class="text-lg font-black font-mono text-blue-700 dark:text-blue-400 mt-0.5">Bs. {{ number_format($totalRecibosInternos ?? 0, 2) }}</p>
            <span class="text-[10px] text-slate-400">{{ $totalExonerados ?? 0 }} becado(s)/exonerado(s)</span>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rango de Comprobantes</span>
            <p class="text-xs font-mono font-black text-slate-900 dark:text-white mt-1 truncate" title="{{ ($primeraFactura ?? null) ? ($primeraFactura . ' → ' . $ultimaFactura) : '' }}">
                {{ ($primeraFactura ?? null) ? ($primeraFactura . ' → ' . $ultimaFactura) : 'Sin comprobantes' }}
            </p>
            <span class="text-[10px] text-slate-400">{{ $totalComprobantesEmitidos ?? 0 }} emitido(s)</span>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Anulados en Período</span>
            <p class="text-lg font-black font-mono {{ ($totalAnuladosCount ?? 0) > 0 ? 'text-rose-600' : 'text-slate-600 dark:text-slate-300' }} mt-0.5">
                {{ $totalAnuladosCount ?? 0 }}
            </p>
            <span class="text-[10px] text-slate-400">Bs. {{ number_format($totalAnuladosMonto ?? 0, 2) }} excluidos</span>
        </div>
    </div>

    @if($totalInscripciones == 0)
        <div class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200">
            <div>
                <p class="font-bold">No se registraron cobros en: {{ $etiquetaPeriodo }}.</p>
                <p class="text-amber-700 dark:text-amber-400 mt-0.5">Puede cambiar la fecha o alternar al Histórico Total consolidado.</p>
            </div>
            <a href="{{ route('cajas.reportes', ['filtro' => 'todo']) }}" class="px-3.5 py-2 rounded-lg bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shrink-0 text-center">
                Ver Histórico Total
            </a>
        </div>
    @endif

    <!-- KPIs Financieros Consolidados -->
    @php $promedio = $totalInscripciones > 0 ? ($totalRecaudado / $totalInscripciones) : 0; @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Recaudado</span>
            <p class="text-2xl font-black font-mono text-[#FF0066] mt-1">Bs. {{ number_format($totalRecaudado, 2) }}</p>
            <span class="text-[10px] text-slate-500 mt-0.5 block">
                {{ $filtro === 'todo' ? 'Consolidado histórico' : ($filtro === 'mes' ? 'Mes seleccionado' : 'Fecha: ' . date('d/m/Y', strtotime($fecha))) }}
            </span>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Inscripciones Vigentes</span>
            <p class="text-2xl font-black font-mono text-slate-900 dark:text-white mt-1">{{ number_format($totalInscripciones) }}</p>
            <span class="text-[10px] text-slate-500 mt-0.5 block">Turnos cobrados en período</span>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Descuentos Oficiales</span>
            <p class="text-2xl font-black font-mono text-emerald-600 mt-1">Bs. {{ number_format($totalDescuentos, 2) }}</p>
            <span class="text-[10px] text-slate-500 mt-0.5 block">Beneficiario y U.E.E.</span>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ticket Promedio</span>
            <p class="text-2xl font-black font-mono text-slate-900 dark:text-white mt-1">Bs. {{ number_format($promedio, 2) }}</p>
            <span class="text-[10px] text-slate-500 mt-0.5 block">Promedio por inscripción</span>
        </div>
    </div>
</div>
