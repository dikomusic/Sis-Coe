<!-- Modal 1: Corregir N° de Factura o Método de Pago -->
<div 
    x-show="modalCorregir" 
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
>
    <div @click.away="modalCorregir = false" class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Corregir Comprobante</h3>
                <p class="text-[11px] text-slate-500">El cambio quedará registrado en la auditoría del comprobante.</p>
            </div>
            <button type="button" @click="modalCorregir = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <form method="POST" :action="formCorregir.url" class="space-y-3">
            @csrf
            @method('PATCH')

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">N° Factura / Recibo *</label>
                <input 
                    type="text" 
                    name="numero_factura" 
                    x-model="formCorregir.numero_factura" 
                    required
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-sm font-mono font-bold uppercase py-2 px-3"
                >
            </div>

            <div x-show="formCorregir.total_cobrado > 0">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Método de Pago *</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <template x-for="m in [{id:'EFECTIVO', label:'Efectivo'}, {id:'QR', label:'QR'}]" :key="m.id">
                        <button
                            type="button"
                            @click="formCorregir.metodo_pago = m.id"
                            class="py-1.5 rounded-lg text-xs font-bold border transition-colors"
                            :class="formCorregir.metodo_pago === m.id
                                ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900'
                                : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                            x-text="m.label"
                        ></button>
                    </template>
                </div>
            </div>
            <input type="hidden" name="metodo_pago" :value="formCorregir.total_cobrado === 0 ? 'EXONERADO' : formCorregir.metodo_pago">

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Nota / Motivo del cambio (opcional)</label>
                <input 
                    type="text" 
                    name="nota" 
                    x-model="formCorregir.nota"
                    placeholder="Ej. Error de tipeo en el número de factura"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs py-2 px-3"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalCorregir = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white">
                    Guardar Corrección
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Anular Comprobante (con motivo obligatorio) -->
<div 
    x-show="modalAnular" 
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
>
    <div @click.away="modalAnular = false" class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 shadow-2xl border border-rose-200 dark:border-rose-900 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-sm text-rose-700 dark:text-rose-400">Anular Comprobante</h3>
                <p class="text-[11px] text-slate-500">
                    Factura <strong class="font-mono text-slate-800 dark:text-slate-200" x-text="'#' + formAnular.numero_factura"></strong> ·
                    <strong class="font-mono" x-text="'Bs. ' + Number(formAnular.total_cobrado || 0).toFixed(2)"></strong>
                </p>
            </div>
            <button type="button" @click="modalAnular = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-xs text-rose-800 dark:text-rose-200 space-y-1">
            <p class="font-bold">Esta acción no borra el registro contable, pero:</p>
            <ul class="list-disc list-inside text-[11px] space-y-0.5">
                <li>Anulará <strong x-text="formAnular.cantidad_turnos"></strong> inscripción(es) y su(s) tarjeta(s) QR.</li>
                <li>Liberará automáticamente el cupo en el horario correspondiente.</li>
                <li>Descontará el monto del total vigente de caja.</li>
            </ul>
        </div>

        <form method="POST" :action="formAnular.url" class="space-y-3">
            @csrf
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Motivo de la Anulación *</label>
                <textarea 
                    name="motivo_anulacion" 
                    x-model="formAnular.motivo_anulacion"
                    rows="2"
                    required
                    minlength="4"
                    placeholder="Ej. Alumno se equivocó de disciplina / Cobro duplicado..."
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs py-2 px-3"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalAnular = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white">
                    Confirmar Anulación
                </button>
            </div>
        </form>
    </div>
</div>
