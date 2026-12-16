<!-- Organismo Compartido: Modal de Edición Rápida de Datos del Alumno (MAYÚSCULAS, CI opcional) -->
<div
    x-show="modalEditar"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    @keydown.escape.window="modalEditar = false"
>
    <div @click.away="modalEditar = false" class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Modificar Información del Alumno</h3>
                <p class="text-[11px] text-slate-500" x-text="form.esParticular ? 'Se guarda en MAYÚSCULAS (CI opcional).' : 'Socio / Beneficiario: solo contacto editable desde Caja.'"></p>
            </div>
            <button type="button" @click="modalEditar = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-bold text-rose-700 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" :action="form.url" class="space-y-3">
            @csrf
            @method('PATCH')

            <template x-if="form.esParticular">
                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Nombres *</label>
                        <input type="text" name="nombres" x-model="form.nombres" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Apellido Paterno</label>
                            <input type="text" name="paterno" x-model="form.paterno" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Apellido Materno</label>
                            <input type="text" name="materno" x-model="form.materno" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Carnet CI <span class="text-slate-400 font-normal normal-case">(Opcional)</span>
                        </label>
                        <input type="text" name="ci" x-model="form.ci" placeholder="Dejar vacío si no tiene" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold uppercase py-2 px-3">
                    </div>
                </div>
            </template>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Celular</label>
                    <input type="text" name="telf_cel" x-model="form.telf_cel" placeholder="Ej. 71234567" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold py-2 px-3">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dirección</label>
                    <input type="text" name="direccion" x-model="form.direccion" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs uppercase py-2 px-3">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalEditar = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
