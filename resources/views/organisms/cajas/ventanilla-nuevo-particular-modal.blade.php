<!-- Organismo: Modal de Alta Rápida de Particular (CI Opcional, guardado en MAYÚSCULAS) -->
<div 
    x-show="abrirModalParticular" 
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
>
    <div 
        @click.away="abrirModalParticular = false"
        class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
    >
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">Alta Rápida de Particular</h3>
                <p class="text-[11px] text-slate-500">Se guarda en MAYÚSCULAS y se agrega directo a la lista.</p>
            </div>
            <button type="button" @click="abrirModalParticular = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <div class="space-y-3" @keydown.enter.prevent="guardarNuevoParticular()">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Nombres *</label>
                    <input type="text" x-ref="inputNuevoNombre" x-model="nuevoParticular.nombres" placeholder="Ej. César" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Apellidos *</label>
                    <input type="text" x-model="nuevoParticular.apellidos" placeholder="Ej. Bascopé" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Carnet de Identidad <span class="text-slate-400 font-normal normal-case">(Opcional)</span></label>
                    <input type="text" x-model="nuevoParticular.ci" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-mono font-bold py-2 px-3 uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Teléfono / Celular</label>
                    <input type="text" x-model="nuevoParticular.telefono" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
            <button type="button" @click="abrirModalParticular = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" @click="guardarNuevoParticular()" :disabled="guardandoParticular" class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white flex items-center gap-1.5">
                <template x-if="guardandoParticular">
                    @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
                </template>
                <span>Guardar y Agregar</span>
            </button>
        </div>
    </div>
</div>
