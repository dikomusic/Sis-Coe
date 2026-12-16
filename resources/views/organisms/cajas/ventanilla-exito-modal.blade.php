<!-- Organismo: Modal Unificado de Confirmación e Impresión Guiada (1 o N Tarjetas de Cartón) -->
<div 
    x-show="modalLoteExitoso" 
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
    x-cloak
>
    <div 
        class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
    >
        <div class="text-center space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                Cobro Registrado
            </span>
            <h3 class="text-base font-black text-slate-900 dark:text-white" x-text="(loteResultado?.total_inscripciones || 0) === 1 ? 'Inscripción Registrada' : 'Inscripciones Registradas'"></h3>
            <p class="text-xs text-slate-500">
                <strong x-text="loteResultado?.total_inscripciones"></strong>
                <span x-text="(loteResultado?.total_inscripciones || 0) === 1 ? 'tarjeta' : 'tarjetas'"></span> ·
                Comprobante <strong class="font-mono text-slate-900 dark:text-white" x-text="'#' + loteResultado?.numero_factura"></strong> ·
                <strong class="font-mono text-emerald-600">Bs. <span x-text="Number(loteResultado?.total_cobrado || 0).toFixed(2)"></span></strong>
            </p>
        </div>

        <template x-if="(loteResultado?.tarjetas?.length || 0) > 1">
            <div class="px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300">
                Imprima una tarjeta a la vez según ingrese cada cartulina en la impresora. Cada tarjeta se marcará como impresa al abrirla.
            </div>
        </template>

        <div class="space-y-2 max-h-64 overflow-y-auto">
            <template x-for="(t, i) in loteResultado?.tarjetas" :key="t.tarjeta_id">
                <div 
                    class="p-2.5 rounded-lg border flex items-center justify-between gap-2 text-xs transition-colors"
                    :class="estaTarjetaImpresa(t.tarjeta_id)
                        ? 'border-emerald-300 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-950/30'
                        : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50'"
                >
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 dark:text-white truncate">
                            <span class="text-slate-400 mr-1" x-text="(i + 1) + '.'"></span>
                            <span x-text="t.alumno"></span>
                        </p>
                        <p class="text-[11px] text-slate-500 truncate" x-text="t.disciplina + (t.horario ? ' · ' + t.horario : '')"></p>
                        <p class="text-[10px] text-slate-400 font-mono" x-text="t.codigo_tarjeta + (t.vence ? ' · Vence ' + t.vence : '')"></p>
                    </div>
                    <a 
                        :href="t.url" 
                        target="_blank" 
                        @click="marcarTarjetaImpresa(t.tarjeta_id)"
                        class="px-3 py-1.5 rounded-md text-xs font-bold shrink-0 transition-colors"
                        :class="estaTarjetaImpresa(t.tarjeta_id)
                            ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                            : 'bg-slate-900 hover:bg-slate-800 text-white'"
                        x-text="estaTarjetaImpresa(t.tarjeta_id) ? '✓ Reimprimir' : 'Imprimir #' + (i + 1)"
                    ></a>
                </div>
            </template>
        </div>

        <button 
            type="button" 
            @click="cerrarModalLoteExitoso()" 
            class="w-full py-2.5 rounded-lg font-bold text-xs bg-[#FF0066] hover:bg-[#E6005C] text-white"
        >
            Atender Siguiente Cliente
        </button>
    </div>
</div>
