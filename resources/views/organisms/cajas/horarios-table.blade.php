<!-- Organismo Multipantalla: Lista de Consulta de Horarios y Cupos (SOLO VISUALIZACIÓN) -->
<div x-show="vistaTurnos === 'lista'" x-cloak class="space-y-3">
    <!-- Servicios de Acceso Libre -->
    <template x-if="turnosAccesoLibre.length > 0">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <template x-for="libre in turnosAccesoLibre" :key="libre.id">
                <div
                    @click="abrirListaAlumnos(libre)"
                    class="rounded-xl border border-sky-200 dark:border-sky-900/70 bg-sky-50/50 dark:bg-sky-950/20 px-4 py-3 flex items-center justify-between gap-3 cursor-pointer hover:border-sky-300 dark:hover:border-sky-700 transition-colors"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-sky-600 text-white">Acceso Libre</span>
                            <span class="font-black text-xs text-slate-900 dark:text-white truncate" x-text="libre.disciplina_nombre"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            <span class="font-mono font-bold text-slate-700 dark:text-slate-200" x-text="libre.horario_str"></span> ·
                            <span x-text="libre.ambiente || 'Instalación COE'"></span> ·
                            <strong class="text-sky-700 dark:text-sky-300" x-text="libre.cupo_actual + ' activo(s)'"></strong>
                        </p>
                    </div>
                    <span class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shrink-0">
                        Ver Nómina (<span x-text="libre.cupo_actual"></span>)
                    </span>
                </div>
            </template>
        </div>
    </template>

    <!-- VISTA MÓVIL (< md): Tarjetas Limpias de Solo Consulta -->
    <div class="md:hidden space-y-2.5">
        <template x-for="item in turnosConCupo" :key="'mob-' + item.id">
            <div
                @click="abrirListaAlumnos(item)"
                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5 shadow-xs space-y-2 cursor-pointer hover:border-slate-300"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-black text-sm text-slate-900 dark:text-white" x-text="item.horario_str"></span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300" x-text="item.dias"></span>
                        </div>
                        <p class="font-black text-xs text-[#FF0066] mt-0.5" x-text="item.disciplina_nombre + (item.ambiente ? ' · ' + item.ambiente : '')"></p>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" x-text="'Docente: ' + item.instructor_nombre"></p>
                        <template x-if="item.tiene_error">
                            <div class="flex flex-wrap gap-1 mt-1">
                                <template x-for="al in item.alertas" :key="'mob-lt-al-' + item.id + '-' + al.tipo">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                          :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'"
                                          :title="al.detalle"
                                          x-text="'⚠ ' + al.etiqueta"></span>
                                </template>
                            </div>
                        </template>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-black text-xs block"
                              :class="item.estado === 'LLENO' ? 'text-rose-600' : (item.estado === 'CRITICO' ? 'text-amber-700' : 'text-emerald-700')"
                              x-text="item.estado === 'LLENO' ? 'LLENO' : (item.cupos_libres + ' libres')"></span>
                        <span class="font-mono text-[10px] text-slate-400" x-text="item.cupo_actual + '/' + item.cupo_max"></span>
                    </div>
                </div>

                <!-- Barra de ocupación -->
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full"
                         :style="'width:' + Math.min(100, item.porcentaje || 0) + '%'"
                         :class="item.estado === 'LLENO' ? 'bg-rose-600' : (item.estado === 'CRITICO' ? 'bg-amber-500' : 'bg-emerald-500')"></div>
                </div>
            </div>
        </template>

        <template x-if="turnosConCupo.length === 0">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 text-center text-xs text-slate-400">
                <span x-text="turnosAccesoLibre.length > 0 ? 'Solo se muestran los servicios de Acceso Libre arriba.' : 'No hay horarios que coincidan con los filtros seleccionados.'"></span>
            </div>
        </template>
    </div>

    <!-- VISTA DESKTOP (>= md): Tabla de Consulta Rápida (Solo Visualización) -->
    <div class="hidden md:block rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Horario</th>
                        <th class="px-4 py-3">Disciplina & Ambiente</th>
                        <th class="px-4 py-3">Días / Nivel</th>
                        <th class="px-4 py-3">Docente</th>
                        <th class="px-4 py-3 w-48">Ocupación / Cupos</th>
                        <th class="px-4 py-3 text-right">Nómina</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="item in turnosConCupo" :key="item.id">
                        <tr
                            @click="abrirListaAlumnos(item)"
                            class="cursor-pointer transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                        >
                            <!-- Horario -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-mono font-black text-slate-900 dark:text-white text-[13px]" x-text="item.horario_str"></span>
                            </td>

                            <!-- Disciplina & Ambiente + Alertas -->
                            <td class="px-4 py-3">
                                <span class="font-black text-slate-900 dark:text-white block" x-text="item.disciplina_nombre"></span>
                                <span class="text-[10px] text-slate-400 block" x-text="item.ambiente || 'Sin ambiente'"></span>
                                <template x-if="item.tiene_error">
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        <template x-for="al in item.alertas" :key="'dt-lt-al-' + item.id + '-' + al.tipo">
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                                  :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'"
                                                  :title="al.detalle"
                                                  x-text="'⚠ ' + al.etiqueta"></span>
                                        </template>
                                    </div>
                                </template>
                            </td>

                            <!-- Días / Nivel -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-semibold text-slate-700 dark:text-slate-300 block" x-text="item.dias"></span>
                                <span class="text-[10px] text-slate-400 uppercase" x-text="item.nivel"></span>
                            </td>

                            <!-- Docente -->
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-800 dark:text-slate-200 block truncate max-w-[220px]" :title="item.instructor_nombre" x-text="item.instructor_nombre"></span>
                            </td>

                            <!-- Barra de Ocupación -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-black"
                                              :class="{
                                                  'text-emerald-700 dark:text-emerald-400': item.estado === 'DISPONIBLE',
                                                  'text-amber-700 dark:text-amber-400': item.estado === 'CRITICO',
                                                  'text-rose-700 dark:text-rose-400': item.estado === 'LLENO'
                                              }"
                                              x-text="item.estado === 'LLENO' ? 'LLENO' : (item.cupos_libres + ' libres')">
                                        </span>
                                        <span class="font-mono text-[10px] text-slate-400 font-bold" x-text="item.cupo_actual + '/' + item.cupo_max"></span>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :style="'width:' + Math.min(100, item.porcentaje || 0) + '%'"
                                            :class="{
                                                'bg-emerald-500': item.estado === 'DISPONIBLE',
                                                'bg-amber-500': item.estado === 'CRITICO',
                                                'bg-rose-600': item.estado === 'LLENO'
                                            }"
                                        ></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Solo Consulta Nómina -->
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    @click.stop="abrirListaAlumnos(item)"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors"
                                >
                                    Ver Nómina (<span x-text="item.cupo_actual"></span>)
                                </button>
                            </td>
                        </tr>
                    </template>

                    <template x-if="turnosConCupo.length === 0">
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                <span x-text="turnosAccesoLibre.length > 0 ? 'Solo se muestran los servicios de Acceso Libre arriba.' : 'No hay horarios que coincidan con los filtros seleccionados.'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
