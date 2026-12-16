<!-- Organismo: Modal de Edición Rápida de Cliente ahí mismo en Ventanilla (AJAX, sin perder turnos) -->
<div
    x-show="abrirModalEditarCliente"
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
    @keydown.escape.window="abrirModalEditarCliente = false"
>
    <div
        @click.away="abrirModalEditarCliente = false"
        class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
    >
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">Corregir Datos del Cliente</h3>
                <p class="text-[11px] text-slate-500" x-text="editandoCliente.es_particular ? 'Corrija nombres, apellidos o CI sin perder los turnos elegidos (MAYÚSCULAS).' : 'Socio / Beneficiario: solo celular editable desde Ventanilla.'"></p>
            </div>
            <button type="button" @click="abrirModalEditarCliente = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <div class="space-y-3" @keydown.enter.prevent="guardarEdicionCliente()">
            <template x-if="editandoCliente.es_particular">
                <div class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Nombres *</label>
                        <input type="text" x-ref="inputEditarNombre" x-model="editandoCliente.nombres" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Apellido Paterno</label>
                            <input type="text" x-model="editandoCliente.paterno" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Apellido Materno</label>
                            <input type="text" x-model="editandoCliente.materno" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Carnet CI <span class="text-slate-400 font-normal normal-case">(Opcional)</span></label>
                        <input type="text" x-model="editandoCliente.ci" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-mono font-bold py-2 px-3 uppercase">
                    </div>
                </div>
            </template>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Teléfono / Celular</label>
                <input type="text" x-model="editandoCliente.telf_cel" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3">
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
            <button type="button" @click="abrirModalEditarCliente = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" @click="guardarEdicionCliente()" :disabled="guardandoEdicionCliente" class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white flex items-center gap-1.5">
                <template x-if="guardandoEdicionCliente">
                    @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
                </template>
                <span>Guardar Cambios</span>
            </button>
        </div>
    </div>
</div>
