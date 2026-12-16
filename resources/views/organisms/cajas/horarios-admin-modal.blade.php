@if($catalogosAdmin)
<!-- Organismo: Modal Unificado CRUD de Horarios / Cursos (Crear, Editar y Eliminar/Archivar — CAJERO y ADMIN) -->
<div 
    x-show="modalAdmin" 
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
    @keydown.escape.window="modalAdmin = false"
>
    <div @click.away="modalAdmin = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-start justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-black text-sm text-slate-900 dark:text-white" x-text="modoAdmin === 'crear' ? 'Nuevo Horario / Curso' : 'Editar Horario / Curso'"></h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Cambios aplicados en tiempo real en Ventanilla, Cupos y Nóminas.</p>
            </div>
            <button type="button" @click="modalAdmin = false" class="text-slate-400 hover:text-slate-600 p-1 font-bold">✕</button>
        </div>

        <form method="POST" :action="formAdmin.url" class="space-y-3.5">
            @csrf
            <template x-if="modoAdmin === 'editar'">
                <input type="hidden" name="_method" value="PATCH">
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Disciplina *</label>
                    <select name="disciplina_id" x-model="formAdmin.disciplina_id" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold py-2 px-2.5">
                        @foreach($disciplinas as $d)
                            <option value="{{ $d->id }}">{{ $d->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Docente / Profesor</label>
                    <select name="instructor_id" x-model="formAdmin.instructor_id" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold py-2 px-2.5">
                        <option value="">Sin profesor (Acceso Libre)</option>
                        @foreach($catalogosAdmin['instructores'] as $inst)
                            <option value="{{ $inst->id }}">{{ $inst->persona?->nombre_completo ?? ('Instructor #' . $inst->id) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Ambiente</label>
                    <select name="ambiente_id" x-model="formAdmin.ambiente_id" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-semibold py-2 px-2.5">
                        <option value="">Sin especificar</option>
                        @foreach($catalogosAdmin['ambientes'] as $amb)
                            <option value="{{ $amb->id }}">{{ $amb->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Nivel</label>
                    <select name="nivel_id" x-model="formAdmin.nivel_id" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-semibold py-2 px-2.5">
                        <option value="">GENERAL</option>
                        @foreach($catalogosAdmin['niveles'] as $niv)
                            <option value="{{ $niv->id }}">{{ $niv->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Días con presets en 1 clic -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Días de Clase *</label>
                    <div class="flex flex-wrap items-center gap-1">
                        <template x-for="preset in ['MARTES A VIERNES', 'LUNES A VIERNES', 'LUNES A SABADO', 'SABADOS', 'HORARIO LIBRE']" :key="preset">
                            <button type="button" @click="formAdmin.dias_resumen = preset"
                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold transition-colors border"
                                    :class="formAdmin.dias_resumen === preset ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200'"
                                    x-text="preset === 'MARTES A VIERNES' ? 'Mar-Vie' : (preset === 'LUNES A VIERNES' ? 'Lun-Vie' : (preset === 'LUNES A SABADO' ? 'Lun-Sáb' : (preset === 'SABADOS' ? 'Sábados' : 'Libre')))">
                            </button>
                        </template>
                    </div>
                </div>
                <input type="text" name="dias_resumen" x-model="formAdmin.dias_resumen" required placeholder="Ej. MARTES A VIERNES, SABADOS o HORARIO LIBRE" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3">
            </div>

            <!-- Hora Inicio (auto +1h) / Hora Fin / Cupo Máximo con presets -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Hora Inicio *</label>
                    <input type="time" name="hora_inicio" x-model="formAdmin.hora_inicio" @change="ajustarHoraFinAutomatica()" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-2.5">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Hora Fin *</label>
                    <input type="time" name="hora_fin" x-model="formAdmin.hora_fin" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-2.5">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Cupo Máx. *</label>
                        <div class="flex items-center gap-0.5">
                            <template x-for="c in [18, 25, 60]" :key="c">
                                <button type="button" @click="formAdmin.capacidad_maxima = c"
                                        class="px-1 py-0.5 rounded text-[9px] font-mono font-bold border"
                                        :class="Number(formAdmin.capacidad_maxima) === c ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                                        x-text="c"></button>
                            </template>
                        </div>
                    </div>
                    <input type="number" name="capacidad_maxima" x-model="formAdmin.capacidad_maxima" min="1" max="999" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-2.5">
                </div>
            </div>

            <template x-if="modoAdmin === 'crear'">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Temporada *</label>
                    <select name="temporada" x-model="formAdmin.temporada" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold py-2 px-2.5">
                        <option value="REGULAR">REGULAR</option>
                        <option value="VACACIONES">VACACIONES</option>
                    </select>
                </div>
            </template>

            <template x-if="modoAdmin === 'editar'">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300 pt-1">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" x-model="formAdmin.activo" class="rounded border-slate-300 text-slate-900">
                    <span>Turno activo y visible en Ventanilla</span>
                </label>
            </template>

            <!-- Botones principales de guardado -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <div>
                    <template x-if="modoAdmin === 'editar' && !confirmandoEliminarTurno">
                        <button type="button" @click="confirmandoEliminarTurno = true" class="px-3 py-2 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors">
                            Eliminar / Archivar
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" @click="modalAdmin = false" class="px-3.5 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm" x-text="modoAdmin === 'crear' ? 'Crear Turno' : 'Guardar Cambios'"></button>
                </div>
            </div>
        </form>

        <!-- Confirmación Inline Segura de Eliminación / Archivado (fuera del form principal) -->
        <template x-if="modoAdmin === 'editar' && confirmandoEliminarTurno">
            <form method="POST" :action="formAdmin.url" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 flex flex-wrap items-center justify-between gap-2 text-xs">
                @csrf
                @method('DELETE')
                <div class="text-rose-800 dark:text-rose-200">
                    <strong class="block">¿Eliminar este turno?</strong>
                    <span class="text-[10px]">Si tiene historial se archivará; si tiene alumnos activos se bloqueará.</span>
                </div>
                <div class="flex items-center gap-1.5 ml-auto">
                    <button type="button" @click="confirmandoEliminarTurno = false" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200">
                        No
                    </button>
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-[11px] font-black bg-rose-600 hover:bg-rose-700 text-white">
                        Sí, Eliminar
                    </button>
                </div>
            </form>
        </template>
    </div>
</div>
@endif
