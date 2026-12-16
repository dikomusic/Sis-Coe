<!-- Organismo: Modal Reposición / Renovación de Tarjeta Perdida (Bs. 20.00 oficial COE) -->
<div
    x-show="modalReposicion"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    @keydown.escape.window="modalReposicion = false"
>
    <div @click.away="modalReposicion = false" class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-black text-sm text-slate-900 dark:text-white">Reposición de Tarjeta Física</h3>
                <p class="text-[11px] text-slate-500">Sustitución / renovación por pérdida o deterioro (tarifa oficial COE).</p>
            </div>
            <button type="button" @click="modalReposicion = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <form method="POST" :action="reposicion.url" class="space-y-3.5">
            @csrf

            <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-center justify-between text-xs">
                <div>
                    <span class="font-black text-slate-900 dark:text-white block" x-text="reposicion.disciplina"></span>
                    <span class="font-mono text-[11px] text-slate-600 dark:text-slate-300" x-text="reposicion.codigoTarjeta"></span>
                </div>
                <div class="text-right">
                    <span class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-300">Costo Oficial</span>
                    <span class="text-lg font-black font-mono text-slate-900 dark:text-white">Bs. 20.00</span>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">N° Factura / Recibo *</label>
                <input
                    type="text"
                    name="numero_factura"
                    x-model="reposicion.numeroFactura"
                    required
                    placeholder="Ej. 1085"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold uppercase py-2 px-3"
                >
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Motivo</label>
                <input
                    type="text"
                    name="motivo"
                    x-model="reposicion.motivo"
                    placeholder="Reposición por pérdida de tarjeta física"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalReposicion = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm">
                    Cobrar Bs. 20.00 y Habilitar
                </button>
            </div>
        </form>
    </div>
</div>
