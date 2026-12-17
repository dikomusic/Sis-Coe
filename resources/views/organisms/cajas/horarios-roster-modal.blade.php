<div 
    x-show="modalAlumnos" 
    @keydown.escape.window="modalAlumnos = false"
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
>
    <div 
        @click.away="modalAlumnos = false"
        class="bg-white dark:bg-slate-900 rounded-xl max-w-2xl w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-3.5 max-h-[82vh] flex flex-col"
    >
        <!-- Cabecera del Turno con Barra de Ocupación y Puente a Ventanilla -->
        <template x-if="turnoSeleccionado">
            <div class="space-y-2.5 border-b border-slate-100 dark:border-slate-800 pb-3 shrink-0">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 text-[10px] font-black uppercase rounded bg-slate-900 text-white dark:bg-white dark:text-slate-900" x-text="turnoSeleccionado.disciplina_nombre"></span>
                            <span class="text-xs font-mono font-black text-slate-900 dark:text-white" x-text="turnoSeleccionado.horario_str"></span>
                            <span class="text-[11px] text-slate-500" x-text="turnoSeleccionado.dias"></span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Docente: <strong class="text-slate-800 dark:text-slate-200" x-text="turnoSeleccionado.instructor_nombre"></strong>
                            <template x-if="turnoSeleccionado.ambiente">
                                <span> · <span x-text="turnoSeleccionado.ambiente"></span></span>
                            </template>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="imprimirNominaProfesor()"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 text-slate-700 dark:text-slate-200 text-[11px] font-bold"
                            title="Imprimir lista de alumnos activos para el profesor"
                        >
                            Imprimir Nómina
                        </button>
                        @if(!($soloLectura ?? false))
                            <button
                                type="button"
                                @click="modalAlumnos = false; abrirModalEditar(turnoSeleccionado)"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 text-slate-700 dark:text-slate-200 text-[11px] font-bold"
                            >
                                Editar Turno
                            </button>
                        @endif
                        <button type="button" @click="modalAlumnos = false" class="text-slate-400 hover:text-slate-700 p-1 font-bold">✕</button>
                    </div>
                </div>

                <!-- Alertas del turno (solo si existen) -->
                <template x-if="turnoSeleccionado.tiene_error && (turnoSeleccionado.alertas || []).length > 0">
                    <div class="space-y-1">
                        <template x-for="al in turnoSeleccionado.alertas" :key="'mod-al-' + al.tipo">
                            <div
                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold"
                                :class="al.nivel === 'error'
                                    ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:border-rose-900'
                                    : 'bg-amber-50 text-amber-900 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:border-amber-900'"
                            >
                                <strong class="uppercase" x-text="'⚠ ' + al.etiqueta + ': '"></strong>
                                <span x-text="al.detalle"></span>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Mini barra de ocupación del turno -->
                <template x-if="!turnoSeleccionado.es_acceso_libre">
                    <div class="flex items-center gap-3 text-[11px]">
                        <div class="flex-1 h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full"
                                 :style="'width:' + Math.min(100, turnoSeleccionado.porcentaje || 0) + '%'"
                                 :class="turnoSeleccionado.estado === 'LLENO' ? 'bg-rose-600' : (turnoSeleccionado.estado === 'CRITICO' ? 'bg-amber-500' : 'bg-emerald-500')">
                            </div>
                        </div>
                        <span class="font-mono font-bold text-slate-700 dark:text-slate-200 shrink-0"
                              x-text="turnoSeleccionado.cupo_actual + '/' + turnoSeleccionado.cupo_max + ' ocupados (' + turnoSeleccionado.cupos_libres + ' libres)'">
                        </span>
                    </div>
                </template>
            </div>
        </template>

        <!-- Pestañas: Activos Hoy vs Ex-Alumnos vs Todos -->
        <template x-if="turnoSeleccionado">
            <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="inline-flex p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    <button type="button" @click="subfiltroModal = 'ACTIVOS'"
                            class="px-3 py-1 rounded-md font-bold transition-colors"
                            :class="subfiltroModal === 'ACTIVOS' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500'">
                        Activos (<span x-text="turnoSeleccionado.total_activos"></span>)
                    </button>
                    <button type="button" @click="subfiltroModal = 'EX_ALUMNOS'"
                            class="px-3 py-1 rounded-md font-bold transition-colors"
                            :class="subfiltroModal === 'EX_ALUMNOS' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500'">
                        Ex-Alumnos (<span x-text="turnoSeleccionado.total_ex_alumnos"></span>)
                    </button>
                    <button type="button" @click="subfiltroModal = 'TODOS'"
                            class="px-3 py-1 rounded-md font-bold transition-colors"
                            :class="subfiltroModal === 'TODOS' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500'">
                        Todos (<span x-text="turnoSeleccionado.total_historico_personas"></span>)
                    </button>
                </div>

                <input
                    x-show="(turnoSeleccionado.alumnos || []).length > 4"
                    type="text"
                    x-model="busquedaAlumnoModal"
                    placeholder="Filtrar alumno..."
                    class="rounded-lg border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs py-1 px-2.5 w-48"
                >
            </div>
        </template>

        <!-- Lista de Alumnos -->
        <div class="overflow-y-auto flex-1 divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-lg">
            <template x-if="cargandoNomina">
                <div class="py-8 text-center text-xs font-semibold text-slate-400">
                    Cargando nómina del turno...
                </div>
            </template>

            <template x-if="!cargandoNomina && turnoSeleccionado && alumnosFiltradosEnModal.length === 0">
                <div class="py-8 text-center text-xs text-slate-400">
                    No hay alumnos registrados en esta pestaña.
                </div>
            </template>

            <template x-for="(alumno, idx) in alumnosFiltradosEnModal" :key="alumno.id">
                <div class="px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-slate-400 font-mono" x-text="(idx + 1) + '.'"></span>
                            <span class="font-bold text-slate-900 dark:text-white" x-text="alumno.nombre"></span>
                            <span class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase"
                                  :class="alumno.es_activo ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                  x-text="alumno.es_activo ? 'Activo' : 'Ex-Alumno'"></span>
                            <span class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300" x-text="alumno.tipo_persona"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            CI: <span class="font-mono font-semibold" x-text="alumno.ci"></span>
                            <template x-if="alumno.telefono">
                                <span> · Cel: <span class="font-mono font-semibold text-slate-700 dark:text-slate-300" x-text="alumno.telefono"></span></span>
                            </template>
                            · Fact: <span class="font-mono" x-text="alumno.factura"></span>
                            <template x-if="alumno.vence">
                                <span> · Vence: <strong x-text="alumno.vence"></strong></span>
                            </template>
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <template x-if="!alumno.es_activo">
                            <a :href="'{{ route('cajas.ventanilla') }}?persona_id=' + alumno.persona_id"
                               class="px-2.5 py-1 rounded-md bg-[#FF0066] hover:bg-[#E6005C] text-white text-[11px] font-bold">
                                Renovar
                            </a>
                        </template>
                        <a :href="'{{ url('/cajas/alumnos') }}/' + alumno.persona_id"
                           class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 text-[11px] font-bold">
                            Expediente
                        </a>
                        <template x-if="alumno.tarjeta_id">
                            <a :href="'{{ url('/cajas/tarjeta') }}/' + alumno.tarjeta_id"
                               target="_blank"
                               class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold">
                                Tarjeta
                            </a>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
