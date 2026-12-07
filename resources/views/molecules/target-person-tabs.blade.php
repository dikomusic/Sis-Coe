<div 
    x-show="personasSeleccionadas.length > 1" 
    x-cloak
    class="flex flex-wrap items-center gap-1.5 px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700"
>
    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mr-1">Asignar a:</span>

    <button 
        type="button"
        @click="destinoPersonaId = 'TODOS'"
        class="px-2.5 py-1 rounded-md text-xs font-bold transition-colors"
        :class="destinoPersonaId === 'TODOS'
            ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
            : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100'"
    >
        Todos (<span x-text="personasSeleccionadas.length"></span>)
    </button>

    <template x-for="(p, idx) in personasSeleccionadas" :key="p.id">
        <button 
            type="button"
            @click="destinoPersonaId = p.id"
            class="px-2.5 py-1 rounded-md text-xs font-bold transition-colors inline-flex items-center gap-1"
            :class="destinoPersonaId === p.id
                ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100'"
        >
            <span x-text="(idx + 1) + '. ' + p.nombre_completo.split(' ')[0]"></span>
            <span 
                class="px-1 rounded text-[10px] font-mono"
                :class="contarAsignacionesPersona(p.id) > 0 
                    ? 'bg-emerald-500 text-white' 
                    : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                x-text="contarAsignacionesPersona(p.id)"
            ></span>
        </button>
    </template>
</div>
