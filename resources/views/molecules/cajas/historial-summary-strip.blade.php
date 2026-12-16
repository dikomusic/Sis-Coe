<div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 py-2.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Vigente</p>
        <p class="text-lg font-black font-mono text-slate-900 dark:text-white leading-tight mt-0.5">
            Bs. {{ number_format($resumen['total_vigente'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-500 mt-0.5">
            {{ $resumen['emitidos_count'] ?? 0 }} comprobante(s)
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 py-2.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Facturado</p>
        <p class="text-base font-black font-mono text-emerald-700 dark:text-emerald-400 leading-tight mt-0.5">
            Bs. {{ number_format($resumen['total_facturado'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-400 mt-0.5">Facturas externas</p>
    </div>

    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 py-2.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recibos Internos</p>
        <p class="text-base font-black font-mono text-blue-700 dark:text-blue-400 leading-tight mt-0.5">
            Bs. {{ number_format($resumen['total_recibos'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-400 mt-0.5">Comprobantes COE</p>
    </div>

    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 py-2.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Control</p>
        <div class="flex items-baseline gap-2 mt-0.5">
            <span class="text-base font-black font-mono {{ ($resumen['anulados_count'] ?? 0) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300' }}">
                {{ $resumen['anulados_count'] ?? 0 }}
            </span>
            <span class="text-[11px] font-semibold text-slate-500">anulados</span>
        </div>
        <p class="text-[10px] text-slate-400 mt-0.5">
            {{ $resumen['exonerados_count'] ?? 0 }} exonerado(s)
        </p>
    </div>
</div>
