<!-- Organismo: Lista Compacta de Profesores con Acordeón de Turnos (Dual Layout Desktop + Móvil) -->
<div x-show="tab === 'profesores'" x-cloak class="space-y-3">
    <!-- Barra de Filtros y Pills -->
    @include('molecules.cajas.profesores-filter-bar')

    <!-- Estado vacío -->
    <template x-if="profesoresFiltrados.length === 0">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-8 text-center">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No se encontraron profesores con esos filtros.</p>
            <p class="text-xs text-slate-400 mt-1">Pruebe cambiando la pestaña rápida (Activos / Todos) o limpiando el buscador.</p>
            <button
                type="button"
                @click="limpiarFiltrosProfesores()"
                class="mt-3 px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200"
            >
                Restablecer filtros
            </button>
        </div>
    </template>

    <!-- VISTA DESKTOP: Tabla Compacta con Fila Expandible Inline -->
    <div x-show="profesoresFiltrados.length > 0" class="hidden md:block bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-800/60 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <th class="py-2.5 pl-4 pr-3">Profesor</th>
                        <th class="py-2.5 px-3">Área / Disciplinas</th>
                        <th class="py-2.5 px-3">CI / Celular</th>
                        <th class="py-2.5 px-3">Carga ({{ $temporadaActiva }})</th>
                        <th class="py-2.5 px-3 text-center">Estado</th>
                        <th class="py-2.5 pl-3 pr-4 text-right">Acciones</th>
                    </tr>
                </thead>

                <template x-for="prof in profesoresFiltrados" :key="prof.id">
                    <tbody class="border-b border-slate-100 dark:border-slate-800 last:border-b-0">
                        <!-- Fila Principal Compacta -->
                        <tr
                            class="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-800/40"
                            :class="prof.estado !== 'ACTIVO' ? 'opacity-70 bg-slate-50/50 dark:bg-slate-900/50' : ''"
                        >
                            <!-- Profesor -->
                            <td class="py-2.5 pl-4 pr-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div
                                        class="h-8 w-8 rounded-lg flex items-center justify-center text-[11px] font-black shrink-0"
                                        :class="prof.estado === 'ACTIVO' ? 'bg-slate-900 text-white dark:bg-slate-700' : 'bg-slate-200 text-slate-500 dark:bg-slate-800'"
                                    >
                                        <span x-text="(prof.nombres || 'P').substring(0, 1) + (prof.paterno || '').substring(0, 1)"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-black text-slate-900 dark:text-white leading-tight" x-text="prof.nombre_completo"></span>
                                            <span
                                                x-show="contarChoquesProfesor(prof.id) > 0"
                                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-700 border border-rose-200"
                                                :title="contarChoquesProfesor(prof.id) + ' turno(s) con choque docente en el mapa'"
                                            >
                                                ⚠ Choque (<span x-text="contarChoquesProfesor(prof.id)"></span>)
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Área / Especialidad -->
                            <td class="py-2.5 px-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#FF0066]/10 text-[#FF0066]" x-text="prof.especialidad"></span>
                                    <template x-for="disc in (prof.disciplinas_asignadas || []).filter(d => d !== prof.especialidad)" :key="disc">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300" x-text="disc"></span>
                                    </template>
                                </div>
                            </td>

                            <!-- CI / Celular -->
                            <td class="py-2.5 px-3 text-[11px]">
                                <div class="font-mono font-semibold text-slate-700 dark:text-slate-200" x-text="prof.ci_completo"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="prof.telf_cel ? ('Cel: ' + prof.telf_cel) : 'Sin celular'"></div>
                            </td>

                            <!-- Carga Operativa -->
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <template x-if="prof.total_horarios > 0">
                                        <button
                                            type="button"
                                            @click="profExpandido[prof.id] = !profExpandido[prof.id]"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors"
                                            :class="profExpandido[prof.id]
                                                ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900'
                                                : 'bg-slate-50 text-slate-800 border-slate-200 hover:border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700'"
                                        >
                                            <span x-text="prof.total_horarios + (prof.total_horarios === 1 ? ' turno' : ' turnos')"></span>
                                            <span class="text-[10px]" x-text="profExpandido[prof.id] ? '▴' : '▾'"></span>
                                        </button>
                                    </template>
                                    <template x-if="prof.total_horarios === 0">
                                        <span class="text-[11px] text-slate-400 italic">0 turnos</span>
                                    </template>

                                    <span
                                        class="text-[11px] font-mono font-bold"
                                        :class="prof.total_alumnos_activos > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400'"
                                        x-text="prof.total_alumnos_activos + ' alum.'"
                                    ></span>
                                </div>
                            </td>

                            <!-- Estado -->
                            <td class="py-2.5 px-3 text-center">
                                <span
                                    class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black uppercase"
                                    :class="prof.estado === 'ACTIVO'
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                        : 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'"
                                    x-text="prof.estado"
                                ></span>
                            </td>

                            <!-- Acciones -->
                            <td class="py-2.5 pl-3 pr-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        x-show="prof.estado === 'ACTIVO'"
                                        @click="abrirModalCrearConProfesor(prof)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors"
                                        :class="prof.total_horarios === 0
                                            ? 'bg-[#FF0066] hover:bg-[#E6005C] text-white'
                                            : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200'"
                                    >
                                        + Turno
                                    </button>
                                    <button
                                        type="button"
                                        @click="abrirModalEditarProfesor(prof)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                    >
                                        Editar
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Sub-fila Acordeón Inline: Turnos del Profesor -->
                        <tr x-show="profExpandido[prof.id] && prof.horarios.length > 0" x-cloak class="bg-slate-50/70 dark:bg-slate-950/40">
                            <td colspan="6" class="px-4 py-3">
                                <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                                    <div class="px-3 py-2 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-black uppercase text-slate-600 dark:text-slate-300">
                                            Turnos asignados a <span class="text-slate-900 dark:text-white" x-text="prof.nombre_completo"></span>
                                        </span>
                                        <div class="flex items-center gap-3">
                                            <a
                                                :href="urlMapaProfesor(prof.nombre_completo)"
                                                class="text-[11px] font-bold text-[#FF0066] hover:underline"
                                            >
                                                Ver en Mapa Horario →
                                            </a>
                                        </div>
                                    </div>

                                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="h in prof.horarios" :key="h.id">
                                            <div class="px-3 py-2 flex items-center justify-between gap-3 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                <div class="flex items-center gap-3 min-w-0 flex-wrap">
                                                    <span class="font-mono font-black text-slate-900 dark:text-white w-[92px] shrink-0" x-text="h.hora_inicio + ' - ' + h.hora_fin"></span>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200" x-text="h.disciplina"></span>
                                                    <span class="text-[11px] text-slate-500 dark:text-slate-400" x-text="h.dias"></span>
                                                    <span class="text-[11px] text-slate-400">· <span x-text="h.ambiente"></span></span>
                                                    <span
                                                        x-show="tieneAlertaTurno(h.id)"
                                                        class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-amber-100 text-amber-800 border border-amber-300"
                                                    >
                                                        ⚠ Con alerta
                                                    </span>
                                                </div>

                                                <div class="flex items-center gap-2 shrink-0">
                                                    <template x-if="h.es_acceso_libre">
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">LIBRE</span>
                                                    </template>
                                                    <template x-if="!h.es_acceso_libre">
                                                        <span
                                                            class="px-2 py-0.5 rounded text-[10px] font-mono font-bold border"
                                                            :class="h.alumnos_activos >= h.capacidad_maxima
                                                                ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                                : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                                            x-text="h.alumnos_activos + '/' + h.capacidad_maxima"
                                                        ></span>
                                                    </template>

                                                    <button
                                                        type="button"
                                                        @click="abrirTurnoPorId(h.id, 'nomina')"
                                                        class="px-2 py-1 rounded-md text-[11px] font-bold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100"
                                                    >
                                                        Nómina
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="abrirTurnoPorId(h.id, 'editar')"
                                                        class="px-2 py-1 rounded-md text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40"
                                                    >
                                                        Editar
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </template>
            </table>
        </div>
    </div>

    <!-- VISTA MÓVIL: Lista Compacta de 1 Columna (Táctil) -->
    <div x-show="profesoresFiltrados.length > 0" class="md:hidden space-y-2.5">
        <template x-for="prof in profesoresFiltrados" :key="'mob-' + prof.id">
            <div
                class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 space-y-2.5"
                :class="prof.estado !== 'ACTIVO' ? 'opacity-70 bg-slate-50 dark:bg-slate-900/60' : ''"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h3 class="text-xs font-black text-slate-900 dark:text-white leading-snug" x-text="prof.nombre_completo"></h3>
                            <span
                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                :class="prof.estado === 'ACTIVO' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                x-text="prof.estado"
                            ></span>
                            <span
                                x-show="contarChoquesProfesor(prof.id) > 0"
                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-700"
                            >
                                ⚠ Choque
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px] text-slate-500">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-[#FF0066]/10 text-[#FF0066]" x-text="prof.especialidad"></span>
                            <span class="font-mono" x-text="prof.ci_completo"></span>
                            <span x-show="prof.telf_cel" class="font-mono" x-text="'· ' + prof.telf_cel"></span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="abrirModalEditarProfesor(prof)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shrink-0"
                    >
                        Editar
                    </button>
                </div>

                <!-- Barra inferior táctil -->
                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        x-show="prof.total_horarios > 0"
                        @click="profExpandido[prof.id] = !profExpandido[prof.id]"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200"
                    >
                        <span x-text="prof.total_horarios + (prof.total_horarios === 1 ? ' turno' : ' turnos') + ' · ' + prof.total_alumnos_activos + ' alum.'"></span>
                        <span x-text="profExpandido[prof.id] ? ' ▴' : ' ▾'"></span>
                    </button>
                    <span x-show="prof.total_horarios === 0" class="text-[11px] text-slate-400">Sin turnos en {{ $temporadaActiva }}</span>

                    <button
                        type="button"
                        x-show="prof.estado === 'ACTIVO'"
                        @click="abrirModalCrearConProfesor(prof)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-[#FF0066] text-white"
                    >
                        + Turno
                    </button>
                </div>

                <!-- Acordeón móvil de turnos -->
                <div x-show="profExpandido[prof.id] && prof.horarios.length > 0" x-cloak class="space-y-1.5 pt-1">
                    <template x-for="h in prof.horarios" :key="'mob-h-' + h.id">
                        <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[11px] font-mono font-black text-slate-900 dark:text-white">
                                    <span x-text="h.hora_inicio + ' - ' + h.hora_fin"></span>
                                    <span class="font-sans text-[10px] font-bold text-slate-500 ml-1" x-text="h.disciplina"></span>
                                </div>
                                <div class="text-[10px] text-slate-400 truncate" x-text="h.dias + ' · ' + h.ambiente"></div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="abrirTurnoPorId(h.id, 'nomina')"
                                    class="px-2 py-1 rounded text-[10px] font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200"
                                >
                                    Nómina (<span x-text="h.alumnos_activos"></span>)
                                </button>
                                <button
                                    type="button"
                                    @click="abrirTurnoPorId(h.id, 'editar')"
                                    class="px-2 py-1 rounded text-[10px] font-bold text-indigo-600 dark:text-indigo-400"
                                >
                                    Editar
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
