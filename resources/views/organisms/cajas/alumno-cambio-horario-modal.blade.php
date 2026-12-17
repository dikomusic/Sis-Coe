<!-- Organismo: Modal UI/UX Ultra Rápido de Cambio de Horario y Docente (1 sola vez, sin evidencia ni motivo) -->
<div
    x-show="modalCambioHorario"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    @keydown.escape.window="modalCambioHorario = false"
>
    <div @click.away="modalCambioHorario = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <!-- Cabecera limpia -->
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-black text-sm text-slate-900 dark:text-white">Cambiar Horario y Docente</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800">
                        Cambio único (1/1)
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">Cambio directo en 2 clics · Sujeto a cupo libre · Sin evidencia ni motivo.</p>
            </div>
            <button type="button" @click="modalCambioHorario = false" class="text-slate-400 hover:text-slate-700 p-1 font-bold">✕</button>
        </div>

        <form method="POST" action="{{ route('cajas.reprogramaciones.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="tarjeta_inscripcion_id" :value="cambioHorario.tarjetaId">
            <input type="hidden" name="tipo_reprogramacion" value="CAMBIO_HORARIO_DOCENTE">
            <input type="hidden" name="nuevo_horario_id" :value="cambioHorario.nuevoHorarioId">

            <!-- Turno Actual -->
            <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2 text-xs">
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Turno Actual</span>
                    <p class="font-black text-slate-900 dark:text-white truncate">
                        <span x-text="cambioHorario.disciplina"></span> ·
                        <span class="font-mono" x-text="cambioHorario.horarioActual"></span>
                    </p>
                    <p class="text-[11px] text-slate-500 truncate" x-text="cambioHorario.diasActual + ' · Prof. ' + cambioHorario.profesorActual"></p>
                </div>
                <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-[10px] font-bold text-slate-600 dark:text-slate-300 shrink-0">Actual</span>
            </div>

            <!-- Buscador + Toggle de disciplina -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative flex-1 min-w-[200px]">
                    <input
                        type="text"
                        x-model="cambioHorario.busqueda"
                        placeholder="Filtrar por hora (ej. 15:00) o profesor..."
                        class="w-full pl-3 pr-7 py-2 rounded-lg text-xs border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white focus:border-[#FF0066] focus:ring-1 focus:ring-[#FF0066]"
                    >
                    <button type="button" x-show="cambioHorario.busqueda" @click="cambioHorario.busqueda = ''" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-700 text-xs font-bold">✕</button>
                </div>

                <button
                    type="button"
                    @click="cambioHorario.soloMismaDisciplina = !cambioHorario.soloMismaDisciplina"
                    class="px-3 py-2 rounded-lg text-[11px] font-bold border transition-colors shrink-0"
                    :class="cambioHorario.soloMismaDisciplina
                        ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900'
                        : 'bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                    x-text="cambioHorario.soloMismaDisciplina ? ('Solo ' + cambioHorario.disciplina) : 'Todas las disciplinas'"
                ></button>
            </div>

            <!-- Lista Visual Clickeable de Turnos con Cupo -->
            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-xl border border-slate-200 dark:border-slate-800">
                <template x-if="horariosParaCambio.length === 0">
                    <div class="p-6 text-center text-xs text-slate-400">
                        No hay otros horarios disponibles con esos filtros.
                    </div>
                </template>

                <template x-for="h in horariosParaCambio" :key="h.id">
                    <button
                        type="button"
                        @click="h.cupos_disponibles > 0 && (cambioHorario.nuevoHorarioId = h.id)"
                        :disabled="h.cupos_disponibles <= 0"
                        class="w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-3 transition-colors text-xs"
                        :class="h.cupos_disponibles <= 0
                            ? 'opacity-45 cursor-not-allowed bg-slate-50 dark:bg-slate-950'
                            : (String(cambioHorario.nuevoHorarioId) === String(h.id)
                                ? 'bg-[#FF0066]/8 dark:bg-[#FF0066]/15 ring-1 ring-inset ring-[#FF0066]/40'
                                : 'hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer')"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="h-4 w-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                                :class="String(cambioHorario.nuevoHorarioId) === String(h.id) ? 'border-[#FF0066] bg-[#FF0066]' : 'border-slate-300 dark:border-slate-600'"
                            >
                                <span x-show="String(cambioHorario.nuevoHorarioId) === String(h.id)" class="h-1.5 w-1.5 rounded-full bg-white"></span>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono font-black text-slate-900 dark:text-white" x-text="h.rango_horario"></span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300" x-text="h.dias"></span>
                                    <span x-show="!cambioHorario.soloMismaDisciplina" class="text-[10px] font-black text-[#FF0066]" x-text="h.disciplina_nombre"></span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="'Prof. ' + (h.instructor || 'Sin asignar')"></p>
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <span
                                class="px-2 py-0.5 rounded-md text-[10px] font-black border"
                                :class="h.cupos_disponibles <= 0
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : (h.cupos_disponibles <= 3
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : 'bg-emerald-50 text-emerald-700 border-emerald-200')"
                                x-text="h.cupos_disponibles <= 0 ? 'LLENO' : (h.cupos_disponibles >= 900 ? 'LIBRE' : h.cupos_disponibles + ' libres')"
                            ></span>
                        </div>
                    </button>
                </template>
            </div>

            <!-- Pie con vista previa y botón de confirmación -->
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500">
                    <template x-if="horarioElegidoCambio">
                        <span>
                            Nuevo: <strong class="font-mono text-slate-900 dark:text-white" x-text="horarioElegidoCambio.rango_horario"></strong>
                            (<span x-text="horarioElegidoCambio.instructor"></span>)
                        </span>
                    </template>
                    <template x-if="!horarioElegidoCambio">
                        <span>Seleccione un horario con cupo arriba.</span>
                    </template>
                </span>

                <div class="flex items-center gap-2">
                    <button type="button" @click="modalCambioHorario = false" class="px-3.5 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :disabled="!cambioHorario.nuevoHorarioId"
                        class="px-4 py-2 rounded-lg text-xs font-black transition-colors shadow-sm"
                        :class="cambioHorario.nuevoHorarioId
                            ? 'bg-[#FF0066] hover:bg-[#E6005C] text-white cursor-pointer'
                            : 'bg-slate-200 dark:bg-slate-800 text-slate-400 cursor-not-allowed'"
                    >
                        Confirmar Cambio
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
