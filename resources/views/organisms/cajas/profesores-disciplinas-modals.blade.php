<!-- Organismo: Modal Crear / Editar Profesor (CAJERO y ADMIN) -->
<div
    x-show="modalProfesor"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
    @keydown.escape.window="modalProfesor = false"
>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg overflow-hidden" @click.away="modalProfesor = false">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-900 dark:text-white" x-text="formProfesor.id ? 'Editar Profesor' : 'Registrar Nuevo Profesor'"></h3>
            <button type="button" @click="modalProfesor = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold">&times;</button>
        </div>

        <form :action="formProfesor.action" method="POST" class="p-5 space-y-3.5">
            @csrf
            <template x-if="formProfesor.id">
                <input type="hidden" name="_method" value="PATCH">
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nombres *</label>
                    <input type="text" name="nombres" x-model="formProfesor.nombres" required
                           class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Apellido Paterno *</label>
                    <input type="text" name="paterno" x-model="formProfesor.paterno" required
                           class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Apellido Materno (Opcional)</label>
                    <input type="text" name="materno" x-model="formProfesor.materno"
                           class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Carnet CI (Opcional)</label>
                    <input type="text" name="ci" x-model="formProfesor.ci" placeholder="Ej. 6123456 LP"
                           class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Área / Especialidad *</label>
                    <input type="text" name="especialidad" list="lista-areas-coe" x-model="formProfesor.especialidad" required placeholder="Ej. NATACION, VOLEIBOL..."
                           class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                    <datalist id="lista-areas-coe">
                        <template x-for="area in areasDisponibles" :key="area">
                            <option :value="area"></option>
                        </template>
                    </datalist>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Teléfono / Celular</label>
                    <input type="text" name="telf_cel" x-model="formProfesor.telf_cel" placeholder="Ej. 70012345"
                           class="w-full px-3 py-2 rounded-lg text-xs border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>
            </div>

            <template x-if="formProfesor.id">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Estado</label>
                    <select name="estado" x-model="formProfesor.estado"
                            class="w-full px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
                        <option value="ACTIVO">ACTIVO</option>
                        <option value="INACTIVO">INACTIVO</option>
                    </select>
                    <p
                        x-show="formProfesor.estado === 'INACTIVO' && formProfesor.total_horarios > 0"
                        class="text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5"
                    >
                        ⚠ Este docente tiene <strong x-text="formProfesor.total_horarios"></strong> turno(s) activo(s). Reasigne o pause esos turnos antes de inactivarlo.
                    </p>
                </div>
            </template>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalProfesor = false"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm">
                    <span x-text="formProfesor.id ? 'Guardar Cambios' : 'Registrar Profesor'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

@if($esAdmin)
<!-- Organismo: Modal Crear / Editar Disciplina (SOLO ADMIN / Gerencia) -->
<div
    x-show="modalDisciplina"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
    @keydown.escape.window="modalDisciplina = false"
>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-md overflow-hidden" @click.away="modalDisciplina = false">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-900 dark:text-white" x-text="formDisciplina.id ? 'Editar Disciplina' : 'Nueva Disciplina Deportiva'"></h3>
            <button type="button" @click="modalDisciplina = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold">&times;</button>
        </div>

        <form :action="formDisciplina.action" method="POST" class="p-5 space-y-3.5">
            @csrf
            <template x-if="formDisciplina.id">
                <input type="hidden" name="_method" value="PATCH">
            </template>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nombre de la Disciplina *</label>
                <input type="text" name="nombre" x-model="formDisciplina.nombre" required placeholder="Ej. TENIS DE MESA"
                       class="w-full px-3 py-2 rounded-lg text-xs uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Descripción / Notas</label>
                <textarea name="descripcion" x-model="formDisciplina.descripcion" rows="2" placeholder="Detalle opcional para caja y gerencia..."
                          class="w-full px-3 py-2 rounded-lg text-xs border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"></textarea>
            </div>

            <template x-if="formDisciplina.id">
                <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                    <div>
                        <span class="block text-xs font-bold text-slate-800 dark:text-white">Disciplina Disponible</span>
                        <span class="block text-[10px] text-slate-400">Si se desactiva, dejará de aparecer en Ventanilla.</span>
                    </div>
                    <input type="hidden" name="activo" :value="formDisciplina.activo ? 1 : 0">
                    <button type="button" @click="formDisciplina.activo = !formDisciplina.activo"
                            class="px-3 py-1 rounded-full text-[11px] font-black transition-colors"
                            :class="formDisciplina.activo ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-700'"
                            x-text="formDisciplina.activo ? 'ACTIVA' : 'INACTIVA'">
                    </button>
                </div>
            </template>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalDisciplina = false"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm">
                    <span x-text="formDisciplina.id ? 'Guardar Cambios' : 'Crear Disciplina'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif
