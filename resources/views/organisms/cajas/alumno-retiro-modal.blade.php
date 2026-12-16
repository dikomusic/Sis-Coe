<!-- Organismo: Modal Retiro / Baja de 1 Disciplina con Devolución Proporcional y Refacturación -->
<div
    x-show="modalRetiro"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    @keydown.escape.window="modalRetiro = false"
>
    <div @click.away="modalRetiro = false" class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-black text-sm text-slate-900 dark:text-white">Retiro de Disciplina y Devolución Proporcional</h3>
                <p class="text-[11px] text-slate-500">
                    Anula la factura original, descuenta las clases asistidas y refactura las inscripciones vigentes restantes.
                </p>
            </div>
            <button type="button" @click="modalRetiro = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
        </div>

        <form method="POST" :action="retiro.url" class="space-y-3.5">
            @csrf

            <!-- Resumen del curso que se da de baja -->
            <div class="p-3 rounded-lg bg-rose-50/60 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900 text-xs space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-black text-slate-900 dark:text-white" x-text="retiro.disciplina + ' · ' + retiro.modalidad"></span>
                    <span class="font-mono font-black text-slate-900 dark:text-white" x-text="'Pagó Bs. ' + Number(retiro.importePagado).toFixed(2)"></span>
                </div>
                <p class="text-[11px] text-slate-600 dark:text-slate-300">
                    Factura original: <strong class="font-mono" x-text="retiro.facturaOriginal"></strong> ·
                    Paquete: <strong x-text="retiro.clasesTotales + ' clase(s)'"></strong>
                </p>
            </div>

            <!-- Otras inscripciones en la misma factura que seguirán ACTIVAS -->
            <template x-if="retiro.otrosActivos.length > 0">
                <div class="p-3 rounded-lg bg-blue-50/60 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-900 text-xs space-y-1.5">
                    <p class="text-[10px] font-black uppercase tracking-wider text-blue-800 dark:text-blue-300">
                        Otras inscripciones en esta misma factura que seguirán ACTIVAS (<span x-text="retiro.otrosActivos.length"></span>):
                    </p>
                    <ul class="space-y-1">
                        <template x-for="otro in retiro.otrosActivos" :key="otro.id">
                            <li class="flex items-center justify-between text-[11px] text-slate-700 dark:text-slate-200">
                                <span x-text="otro.alumno + ' · ' + otro.disciplina"></span>
                                <span class="font-mono font-bold" x-text="'Bs. ' + Number(otro.importe).toFixed(2)"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>

            <!-- Clases que vino + Retenido -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Clases que vino el alumno *
                    </label>
                    <input
                        type="number"
                        name="clases_asistidas"
                        x-model.number="retiro.clasesAsistidas"
                        @input="recalcularRetiro()"
                        min="0"
                        :max="retiro.clasesTotales"
                        required
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-black py-2 px-3"
                    >
                    <span class="text-[10px] text-slate-400" x-text="'De 0 hasta ' + retiro.clasesTotales + ' clases'"></span>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Cobro por clases asistidas (Bs.)
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        name="monto_retenido"
                        x-model.number="retiro.montoRetenido"
                        min="0"
                        :max="retiro.importePagado"
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-black py-2 px-3"
                    >
                    <span class="text-[10px] text-slate-400">Calculado proporcional (editable)</span>
                </div>
            </div>

            <!-- Liquidación en vivo -->
            <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 grid grid-cols-2 gap-3 text-xs">
                <div>
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Devolución al Cliente</span>
                    <span class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400" x-text="'Bs. ' + montoDevolverRetiro.toFixed(2)"></span>
                </div>
                <div class="text-right">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Total Nueva Factura</span>
                    <span class="text-base font-black font-mono text-slate-900 dark:text-white" x-text="'Bs. ' + totalNuevaFacturaRetiro.toFixed(2)"></span>
                </div>
            </div>

            <!-- Nueva Factura (obligatoria cuando quedan restantes > 0 o clases tomadas > 0) -->
            <template x-if="totalNuevaFacturaRetiro > 0">
                <div class="p-3 rounded-lg border border-amber-200 dark:border-amber-900 bg-amber-50/40 dark:bg-amber-950/20">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 mb-1">
                        N° Nueva Factura *
                    </label>
                    <input
                        type="text"
                        name="nueva_factura"
                        x-model="retiro.nuevaFactura"
                        required
                        placeholder="Ej. FAC-001245"
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold uppercase py-2 px-3"
                    >
                </div>
            </template>

            <template x-if="totalNuevaFacturaRetiro === 0">
                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-lg px-3 py-2">
                    Devolución del 100% sin otras inscripciones activas: solo se anulará la factura original y se liberará el cupo.
                </p>
            </template>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                    Motivo del retiro *
                </label>
                <input
                    type="text"
                    name="motivo"
                    x-model="retiro.motivo"
                    required
                    minlength="4"
                    placeholder="Ej. El estudiante se cayó y la madre decidió retirarlo..."
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalRetiro = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-black bg-rose-600 hover:bg-rose-700 text-white shadow-sm">
                    Confirmar Retiro y Actualizar Factura
                </button>
            </div>
        </form>
    </div>
</div>
