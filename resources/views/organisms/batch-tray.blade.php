<!-- Bandeja Compacta de Lote Familiar / Múltiples Turnos (integrada en columna lateral) -->
<div 
    x-show="carrito.length > 0" 
    x-transition
    class="rounded-2xl border-2 border-[#FF0066] bg-white dark:bg-slate-900 shadow-lg overflow-hidden"
    x-cloak
>
    <div class="bg-gradient-to-r from-[#FF0066] to-[#C91459] px-4 py-2.5 flex items-center justify-between text-white">
        <div>
            <h4 class="font-black text-xs uppercase tracking-wider">Lote Acumulado (<span x-text="carrito.length"></span>)</h4>
            <p class="text-[10px] text-white/80">1 solo recibo para todos los turnos</p>
        </div>
        <button 
            type="button" 
            @click="vaciarCarrito()" 
            class="px-2 py-1 rounded-lg text-[10px] font-black bg-white/15 hover:bg-white/25 transition-colors"
        >
            Vaciar
        </button>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-60 overflow-y-auto">
        <template x-for="(item, idx) in carrito" :key="item.id_temp">
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800/40">
                <div class="min-w-0">
                    <p class="font-black text-xs text-slate-900 dark:text-white truncate" x-text="(idx + 1) + '. ' + item.persona_nombre"></p>
                    <p class="text-[11px] text-[#FF0066] font-bold truncate" x-text="item.disciplina_nombre + ' · ' + item.horario_rango"></p>
                    <p class="text-[10px] text-slate-500 truncate" x-text="item.tarifa_nombre + (item.descuento_porcentaje > 0 ? ' (-' + item.descuento_porcentaje + '%)' : '')"></p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="font-mono font-black text-xs text-slate-900 dark:text-white" x-text="'Bs.' + item.importe_final.toFixed(2)"></span>
                    <button 
                        type="button" 
                        @click="quitarDelCarrito(idx)" 
                        class="text-slate-400 hover:text-rose-600 p-0.5"
                        title="Quitar"
                    >✕</button>
                </div>
            </div>
        </template>
    </div>

    <div class="p-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 space-y-2.5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-black uppercase text-slate-600 dark:text-slate-300">Total del Lote:</span>
            <span class="text-xl font-black font-mono text-[#FF0066]" x-text="'Bs. ' + totalLote.toFixed(2)"></span>
        </div>

        <button 
            type="button" 
            @click="cobrarLote()" 
            :disabled="cobrandoLote || !numeroFactura.trim() || carrito.length === 0"
            class="w-full py-3 px-4 rounded-xl font-black text-white text-xs shadow-lg transition-all flex items-center justify-center gap-2"
            :class="!cobrandoLote && numeroFactura.trim() && carrito.length > 0 
                ? 'bg-[#FF0066] hover:bg-[#E6005C] shadow-[#FF0066]/30 cursor-pointer active:scale-[0.98]' 
                : 'bg-slate-300 dark:bg-slate-800 text-slate-400 cursor-not-allowed shadow-none'"
        >
            <template x-if="cobrandoLote">
                @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
            </template>
            <span>Cobrar Lote Completo (<span x-text="carrito.length"></span> · Bs. <span x-text="totalLote.toFixed(2)"></span>)</span>
        </button>
    </div>
</div>
