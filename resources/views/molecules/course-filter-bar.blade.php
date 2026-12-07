<div class="space-y-2">
    <!-- Barra de 2 Filtros Instantáneos: Profesor/Deporte + Desde Hora en Adelante -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
        <!-- Filtro A: Buscador por Profesor, Disciplina o Día -->
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input 
                type="text" 
                x-ref="inputBusquedaCurso"
                x-model="busquedaCurso"
                @keydown.escape="busquedaCurso = ''"
                placeholder="Buscar profesor, deporte o día (ej. Micaela, Roberto, Ballet, Sábado)..."
                autocomplete="off"
                class="block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 py-2 pl-9 pr-8 text-xs sm:text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-slate-900 dark:focus:border-slate-400 focus:ring-1 focus:ring-slate-900"
            >
            <button 
                type="button" 
                x-show="busquedaCurso.length > 0" 
                @click="busquedaCurso = ''; $refs.inputBusquedaCurso.focus()" 
                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700 text-xs font-bold"
                title="Limpiar texto"
            >✕</button>
        </div>

        <!-- Filtro B: Desde esta hora en adelante (hasta el último turno del día) -->
        <div class="flex items-center gap-1.5 shrink-0">
            <select 
                x-model="desdeHora"
                class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 py-2 pl-2.5 pr-7 text-xs font-bold text-slate-800 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
                title="Mostrar desde esta hora en adelante hasta el cierre"
            >
                <option value="">Desde cualquier hora</option>
                @foreach($horasDisponibles as $hora)
                    <option value="{{ $hora }}">Desde {{ $hora }} →</option>
                @endforeach
            </select>

            <button 
                type="button"
                x-show="busquedaCurso.length > 0 || desdeHora !== '' || filtroDisciplinaId !== ''"
                @click="limpiarFiltrosCurso()"
                class="px-2.5 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                title="Quitar todos los filtros"
            >
                Limpiar
            </button>
        </div>
    </div>

    <!-- Accesos rápidos de 1 clic por Disciplina (opcionales y combinables con el buscador y la hora) -->
    <div class="flex flex-wrap items-center gap-1">
        <button 
            type="button"
            @click="filtroDisciplinaId = ''"
            class="px-2 py-0.5 rounded text-[11px] font-bold transition-colors"
            :class="filtroDisciplinaId === '' 
                ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' 
                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
        >
            Todas
        </button>
        @foreach($disciplinas as $disciplina)
            <button 
                type="button"
                @click="filtroDisciplinaId = (String(filtroDisciplinaId) === '{{ $disciplina->id }}' ? '' : '{{ $disciplina->id }}')"
                class="px-2 py-0.5 rounded text-[11px] font-bold transition-colors"
                :class="String(filtroDisciplinaId) === '{{ $disciplina->id }}'
                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                    : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
            >
                {{ $disciplina->nombre }}
            </button>
        @endforeach
    </div>
</div>
