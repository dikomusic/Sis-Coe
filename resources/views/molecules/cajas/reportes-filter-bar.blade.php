<!-- Molécula: Barra de Filtros de Período y Exportación (PDF / Excel / Imprimir) -->
<div class="flex flex-wrap items-center gap-2 no-print">
    <!-- Píldoras de Período Rápido -->
    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800/80 p-1 border border-slate-200 dark:border-slate-700">
        <a href="{{ route('cajas.reportes', ['filtro' => 'todo']) }}" 
           class="px-3 py-1.5 rounded-lg text-xs font-black transition-all {{ $filtro === 'todo' ? 'bg-[#FF0066] text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
            Histórico Total
        </a>
        <a href="{{ route('cajas.reportes', ['filtro' => 'mes', 'fecha' => $fecha]) }}" 
           class="px-3 py-1.5 rounded-lg text-xs font-black transition-all {{ $filtro === 'mes' ? 'bg-[#FF0066] text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
            Este Mes
        </a>
        <a href="{{ route('cajas.reportes', ['filtro' => 'dia', 'fecha' => now()->toDateString()]) }}" 
           class="px-3 py-1.5 rounded-lg text-xs font-black transition-all {{ $filtro === 'dia' && $fecha === now()->toDateString() ? 'bg-[#FF0066] text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
            Cierre Hoy
        </a>
    </div>

    <!-- Selector de Fecha Puntual -->
    <form method="GET" action="{{ route('cajas.reportes') }}" class="flex items-center">
        <input type="hidden" name="filtro" value="dia">
        @if($disciplinaFiltro)
            <input type="hidden" name="disciplina" value="{{ $disciplinaFiltro }}">
        @endif
        <input 
            type="date" 
            name="fecha" 
            value="{{ $fecha }}" 
            onchange="this.form.submit()"
            title="Seleccionar fecha para cierre diario"
            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#FF0066] focus:ring-[#FF0066]"
        >
    </form>

    <!-- Filtro Desplegable de Disciplina -->
    <form method="GET" action="{{ route('cajas.reportes') }}" class="flex items-center">
        <input type="hidden" name="filtro" value="{{ $filtro }}">
        <input type="hidden" name="fecha" value="{{ $fecha }}">
        <select 
            name="disciplina" 
            onchange="this.form.submit()" 
            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-bold text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#FF0066] focus:ring-[#FF0066]"
        >
            <option value="">Todas las Disciplinas</option>
            @foreach($disciplinas as $d)
                <option value="{{ $d->nombre }}" {{ $disciplinaFiltro === $d->nombre ? 'selected' : '' }}>
                    {{ $d->nombre }}
                </option>
            @endforeach
        </select>
    </form>

    <!-- Botones Oficiales de Exportación (PDF con Firmas + Excel) -->
    @php
        $exportParams = array_filter([
            'filtro'     => $filtro,
            'fecha'      => $fecha,
            'disciplina' => $disciplinaFiltro,
        ]);
    @endphp
    <a href="{{ route('cajas.reportes.pdf', $exportParams) }}"
       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-colors">
        Descargar PDF
    </a>
    <a href="{{ route('cajas.reportes.excel', $exportParams) }}"
       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-colors">
        Exportar Excel
    </a>
    <button 
        type="button" 
        onclick="window.print()" 
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs border border-slate-700 shadow-sm transition-all"
    >
        Imprimir
    </button>
</div>
