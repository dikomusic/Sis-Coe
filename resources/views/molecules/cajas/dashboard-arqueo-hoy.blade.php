<div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
    <!-- 1. Total Cobrado Hoy -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recaudación Hoy</p>
        <p class="text-xl font-black font-mono text-slate-900 dark:text-white leading-tight mt-0.5">
            Bs. {{ number_format($arqueoHoy['total_hoy'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-500 mt-0.5">
            Total vigente del día
        </p>
    </div>

    <!-- 2. Facturación Externa -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Facturas Externas</p>
        <p class="text-xl font-black font-mono text-emerald-700 dark:text-emerald-400 leading-tight mt-0.5">
            Bs. {{ number_format($arqueoHoy['facturado_hoy'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-500 mt-0.5">
            Sistema de facturación
        </p>
    </div>

    <!-- 3. Recibos Internos -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recibos Internos</p>
        <p class="text-xl font-black font-mono text-blue-700 dark:text-blue-400 leading-tight mt-0.5">
            Bs. {{ number_format($arqueoHoy['recibos_hoy'] ?? 0, 2) }}
        </p>
        <p class="text-[10px] text-slate-500 mt-0.5">
            Comprobantes internos COE
        </p>
    </div>

    <!-- 4. Comprobantes Hoy (Emitidos / Anulados) -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
        <div class="flex items-center justify-between">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Comprobantes Hoy</p>
            <a href="{{ route('cajas.historial', ['fecha_desde' => $arqueoHoy['fecha_hoy'], 'fecha_hasta' => $arqueoHoy['fecha_hoy']]) }}"
               class="text-[10px] font-bold text-[#FF0066] hover:underline">
                Ver detalle →
            </a>
        </div>
        <div class="flex items-baseline gap-2 mt-0.5">
            <span class="text-xl font-black font-mono text-slate-900 dark:text-white leading-tight">
                {{ $arqueoHoy['emitidos_hoy'] ?? 0 }}
            </span>
            <span class="text-[11px] font-semibold text-slate-500">emitidos</span>
        </div>
        <p class="text-[10px] mt-0.5 {{ ($arqueoHoy['anulados_hoy'] ?? 0) > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-slate-400' }}">
            {{ $arqueoHoy['anulados_hoy'] ?? 0 }} anulado(s) · {{ $arqueoHoy['exonerados_hoy'] ?? 0 }} exonerado(s)
        </p>
    </div>
</div>
