<!-- Molécula: Barra de Filtros Inteligentes (Sin scroll horizontal + Franjas rápidas) -->
<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <!-- Fila 1: Buscador + Franja Horaria Rápida + Ambiente + Estado -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center">
        <!-- Buscador instantáneo -->
        <div class="lg:col-span-4 relative">
            <input 
                type="text" 
                x-model="criterio" 
                placeholder="Buscar profesor, disciplina, hora o días..." 
                class="block w-full pl-3 pr-8 py-2 rounded-lg border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-medium text-slate-900 dark:text-white placeholder-slate-400 focus:border-[#FF0066] focus:ring-1 focus:ring-[#FF0066]"
            >
            <button type="button" x-show="criterio.length > 0" @click="criterio = ''" class="absolute inset-y-0 right-0 pr-2.5 text-slate-400 hover:text-slate-700 text-xs font-bold">✕</button>
        </div>

        <!-- Franjas Horarias Rápidas -->
        <div class="lg:col-span-4 flex items-center gap-1 p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700">
            <template x-for="f in [
                {id:'TODAS', label:'Todo el día'},
                {id:'MANANA', label:'Mañana'},
                {id:'TARDE', label:'Tarde'},
                {id:'NOCHE', label:'Noche'},
                {id:'SABADOS', label:'Sábados'}
            ]" :key="f.id">
                <button
                    type="button"
                    @click="filtroFranja = f.id"
                    class="flex-1 py-1.5 px-1.5 rounded-md text-[11px] font-bold transition-colors whitespace-nowrap"
                    :class="filtroFranja === f.id
                        ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs'
                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
                    x-text="f.label"
                ></button>
            </template>
        </div>

        <!-- Ambiente -->
        <div class="lg:col-span-2">
            <select x-model="filtroAmbiente" class="block w-full py-2 px-2.5 rounded-lg border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-900 dark:text-white">
                <option value="">Todos ambientes</option>
                @foreach($ambientesFiltro as $amb)
                    <option value="{{ $amb }}">{{ $amb }}</option>
                @endforeach
            </select>
        </div>

        <!-- Estado de Aforo -->
        <div class="lg:col-span-2">
            <select x-model="filtroEstado" class="block w-full py-2 px-2.5 rounded-lg border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-900 dark:text-white">
                <option value="TODOS">Todos los cupos</option>
                <option value="DISPONIBLE">Solo con cupo</option>
                <option value="CRITICO">Críticos (últimos)</option>
                <option value="LLENO">Llenos (sin cupo)</option>
                <option value="CON_ERROR">⚠ Con alertas / conflictos</option>
            </select>
        </div>
    </div>

    <!-- Fila 2: Chips de Disciplinas con flex-wrap limpio (CERO scroll horizontal) -->
    <div class="flex flex-wrap items-center gap-1.5 pt-1">
        <button 
            type="button" 
            @click="filtroDisciplina = 'TODAS'" 
            class="px-2.5 py-1 rounded-lg font-bold text-[11px] transition-colors border"
            :class="filtroDisciplina === 'TODAS' ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100'"
        >
            Todas (<span x-text="todos.length"></span>)
        </button>

        @foreach($disciplinas as $d)
            @if($d->horariosCursos->count() > 0)
                <button 
                    type="button" 
                    @click="filtroDisciplina = @js($d->nombre)" 
                    class="px-2.5 py-1 rounded-lg font-bold text-[11px] transition-colors border"
                    :class="filtroDisciplina === @js($d->nombre) ? 'bg-[#FF0066] text-white border-[#FF0066] shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100'"
                >
                    {{ $d->nombre }} <span class="opacity-75">({{ $d->horariosCursos->count() }})</span>
                </button>
            @endif
        @endforeach
    </div>

    <!-- Barra de Conteo + Selector Mapa / Lista + Limpiar -->
    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800">
        <div class="flex flex-wrap items-center gap-2.5">
            <span>
                Mostrando <strong class="text-slate-900 dark:text-white" x-text="turnosFiltrados.length"></strong> turno(s)
            </span>
            <button type="button" x-show="tieneFiltrosActivos" x-cloak @click="resetearFiltros()" class="font-bold text-rose-600 hover:underline">
                Limpiar filtros
            </button>
        </div>

        <!-- Switch instantáneo: Mapa Horario vs Lista -->
        <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            <button
                type="button"
                @click="cambiarVistaTurnos('mapa')"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-black transition-colors"
                :class="vistaTurnos === 'mapa'
                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-xs'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span>Mapa Horario</span>
                <span
                    x-show="resumenAlertasMapa.total > 0"
                    class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-rose-500 text-white"
                    x-text="resumenAlertasMapa.total"
                ></span>
            </button>
            <button
                type="button"
                @click="cambiarVistaTurnos('lista')"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-black transition-colors"
                :class="vistaTurnos === 'lista'
                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-xs'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Lista</span>
            </button>
        </div>
    </div>
</div>
