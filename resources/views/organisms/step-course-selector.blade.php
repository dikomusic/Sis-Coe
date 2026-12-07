<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <!-- Encabezado funcional del Paso 2 -->
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            @include('atoms.step-badge', ['number' => 2, 'active' => true])
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Buscar Turno y Horario
            </h3>
            <span class="text-[11px] font-semibold text-slate-400">
                (<span x-text="horariosFiltrados.length"></span> turnos)
            </span>
        </div>

        <span class="hidden sm:inline text-[11px] text-slate-400 font-medium">
            F4 Buscar turno · Clic para marcar 1 o varias horas
        </span>
    </div>

    <!-- Aviso si todavía no eligió cliente en Paso 1 -->
    <div 
        x-show="personasSeleccionadas.length === 0" 
        class="px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400"
    >
        Seleccione al menos 1 cliente en el Paso 1 para asignar turnos (puede ir consultando horarios y cupos abajo).
    </div>

    <!-- Aviso de validación de cupos -->
    <div 
        x-show="avisoCupo" 
        x-transition 
        x-cloak
        class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-semibold text-rose-700 dark:text-rose-300"
        x-text="avisoCupo"
    ></div>

    <!-- Molécula: Barra de destino cuando hay N > 1 clientes (Todos vs individual) -->
    @include('molecules.target-person-tabs')

    <!-- Molécula: Filtro instantáneo (Profesor/Deporte + Desde esta hora en adelante) -->
    @include('molecules.course-filter-bar')

    <!-- Tabla compacta de turnos (1 fila por turno, ordenada cronológicamente) -->
    <div class="overflow-x-auto max-h-72 overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-800">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-[10px] uppercase tracking-wider font-bold text-slate-500">
                <tr>
                    <th class="px-3 py-1.5 w-8 text-center">Sel</th>
                    <th class="px-2.5 py-1.5">Horario</th>
                    <th class="px-2.5 py-1.5">Días / Nivel</th>
                    <th class="px-2.5 py-1.5">Disciplina</th>
                    <th class="px-2.5 py-1.5">Profesor</th>
                    <th class="px-3 py-1.5 text-right">Cupos</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <template x-for="horario in horariosFiltrados" :key="horario.id">
                    @include('molecules.schedule-table-row')
                </template>

                <template x-if="horariosFiltrados.length === 0">
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-400">
                            No hay horarios que coincidan con ese profesor, deporte o rango de hora.
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Molécula: Turnos asignados + Auto-Tarifa (0 clics en 90% de casos, 1 clic en Natación semana) -->
    @include('molecules.tariff-strip')
</div>
