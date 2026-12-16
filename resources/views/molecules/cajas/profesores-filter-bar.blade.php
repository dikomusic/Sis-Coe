<!-- Molécula: Barra de Filtros y Pills Rápidas para Profesores -->
<div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 space-y-2.5">
    <div class="flex flex-wrap items-center gap-2.5">
        <!-- Buscador multipalabra -->
        <div class="relative flex-1 min-w-[220px]">
            <input
                type="text"
                x-model="busquedaProfesor"
                placeholder="Buscar profesor (ej. Andrea Ortube, Natación, 700...)..."
                class="w-full pl-3 pr-8 py-2 rounded-lg text-xs border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#FF0066]/30 focus:border-[#FF0066]"
            >
            <button
                type="button"
                x-show="busquedaProfesor.length > 0"
                @click="busquedaProfesor = ''"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-bold"
                title="Limpiar búsqueda"
            >&times;</button>
        </div>

        <!-- Filtro Área / Disciplina -->
        <select
            x-model="filtroArea"
            class="px-3 py-2 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF0066]/30"
        >
            <option value="TODAS">Todas las áreas / disciplinas</option>
            <template x-for="area in areasDisponibles" :key="area">
                <option :value="area" x-text="area"></option>
            </template>
        </select>

        <!-- Ordenamiento -->
        <select
            x-model="ordenProf"
            class="px-3 py-2 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF0066]/30"
            title="Ordenar lista de profesores"
        >
            <option value="nombre">Orden: A - Z</option>
            <option value="turnos">Orden: Más turnos</option>
            <option value="alumnos">Orden: Más alumnos</option>
        </select>

        <span class="text-[11px] font-semibold text-slate-500 ml-auto">
            Mostrando <strong class="text-slate-800 dark:text-white" x-text="profesoresFiltrados.length"></strong> de <span x-text="profesores.length"></span>
        </span>
    </div>

    <!-- Pills rápidas de estado y carga -->
    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
        <button
            type="button"
            @click="filtroRapidoProf = 'ACTIVO'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors border"
            :class="filtroRapidoProf === 'ACTIVO' ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900 dark:border-white' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
            Activos (<span x-text="conteoProfesores.activos"></span>)
        </button>

        <button
            type="button"
            @click="filtroRapidoProf = 'CON_TURNOS'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors border"
            :class="filtroRapidoProf === 'CON_TURNOS' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
            Con turnos (<span x-text="conteoProfesores.conTurnos"></span>)
        </button>

        <button
            type="button"
            @click="filtroRapidoProf = 'SIN_TURNOS'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors border"
            :class="filtroRapidoProf === 'SIN_TURNOS' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
            Sin turnos (<span x-text="conteoProfesores.sinTurnos"></span>)
        </button>

        <button
            type="button"
            @click="filtroRapidoProf = 'INACTIVO'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors border"
            :class="filtroRapidoProf === 'INACTIVO' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
            Inactivos (<span x-text="conteoProfesores.inactivos"></span>)
        </button>

        <button
            type="button"
            @click="filtroRapidoProf = 'TODOS'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors border"
            :class="filtroRapidoProf === 'TODOS' ? 'bg-[#FF0066] text-white border-[#FF0066]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
            Todos (<span x-text="conteoProfesores.todos"></span>)
        </button>

        <button
            type="button"
            x-show="busquedaProfesor.trim() !== '' || filtroArea !== 'TODAS' || filtroRapidoProf !== 'ACTIVO' || ordenProf !== 'nombre'"
            @click="limpiarFiltrosProfesores()"
            class="ml-auto text-[11px] font-bold text-[#FF0066] hover:underline"
        >
            Limpiar filtros
        </button>
    </div>
</div>
