<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <!-- Encabezado funcional del Paso 2 -->
    <div class="flex flex-wrap items-center justify-between gap-2">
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
    @include('molecules.cajas.target-person-tabs')

    <!-- Molécula: Filtro instantáneo (Profesor/Deporte + Desde esta hora en adelante) -->
    @include('molecules.cajas.course-filter-bar')

    <!-- VISTA ESCRITORIO (md+): Tabla compacta de turnos -->
    <div class="hidden md:block overflow-x-auto max-h-72 overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-800">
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
                    @include('molecules.cajas.schedule-table-row')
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

    <!-- VISTA MÓVIL (< md): Tarjetas táctiles de turnos sin scroll horizontal -->
    <div class="md:hidden max-h-80 overflow-y-auto space-y-2 pr-0.5">
        <template x-for="horario in horariosFiltrados" :key="'mob-h-' + horario.id">
            <button
                type="button"
                @click="toggleAsignacionHorario(horario)"
                :disabled="!horario.es_acceso_libre && horario.cupos_disponibles <= 0 && !estaHorarioAsignadoADestino(horario.id)"
                class="w-full text-left rounded-lg border p-2.5 transition-colors flex items-start justify-between gap-2"
                :class="estaHorarioAsignadoADestino(horario.id)
                    ? 'border-[#FF0066] bg-[#FF0066]/5 dark:bg-[#FF0066]/10 ring-1 ring-[#FF0066]'
                    : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50'"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="font-mono text-xs font-black text-slate-900 dark:text-white" x-text="horario.rango_horario"></span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[9px] font-bold text-slate-600 dark:text-slate-300 uppercase" x-text="horario.dias"></span>
                    </div>
                    <p class="text-xs font-black text-slate-800 dark:text-slate-100 uppercase mt-0.5" x-text="horario.disciplina_nombre"></p>
                    <p class="text-[11px] text-slate-500 truncate" x-text="horario.instructor"></p>
                </div>
                <div class="shrink-0 text-right">
                    <span
                        class="inline-block px-2 py-0.5 rounded font-mono text-[10px] font-black"
                        :class="horario.es_acceso_libre
                            ? 'bg-sky-100 text-sky-800'
                            : (horario.cupos_disponibles <= 0 ? 'bg-rose-100 text-rose-700' : (horario.cupos_disponibles <= 3 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'))"
                        x-text="horario.es_acceso_libre ? 'LIBRE' : (horario.cupos_disponibles + ' cup.')"
                    ></span>
                    <span x-show="estaHorarioAsignadoADestino(horario.id)" class="block text-[10px] font-black text-[#FF0066] mt-1">✓ Elegido</span>
                </div>
            </button>
        </template>

        <template x-if="horariosFiltrados.length === 0">
            <div class="p-4 text-center text-xs text-slate-400 rounded-lg border border-dashed border-slate-200 dark:border-slate-800">
                No hay horarios que coincidan con ese profesor, deporte o rango de hora.
            </div>
        </template>
    </div>

    <!-- Molécula: Turnos asignados + Auto-Tarifa + Beneficio individual + Vigencia por ítem -->
    @include('molecules.cajas.tariff-strip')
</div>
