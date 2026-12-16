<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <!-- Cabecera funcional Paso 3 -->
    <div class="bg-slate-900 dark:bg-slate-950 px-4 py-3 text-white flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-white text-slate-900 text-xs font-black">3</span>
            <div>
                <h3 class="text-sm font-bold tracking-tight leading-none">Resumen y Cobro</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">Comprobante único y tarjetas físicas 8×12.7 cm</p>
            </div>
        </div>

        <template x-if="asignaciones.length > 0">
            <span class="px-2 py-0.5 rounded bg-white/15 text-white text-[11px] font-bold">
                <span x-text="asignaciones.length"></span>
                <span x-text="asignaciones.length === 1 ? 'turno' : 'turnos'"></span>
            </span>
        </template>
    </div>

    <div class="p-4 space-y-3.5">
        <!-- Lista resumida y limpia de asignaciones (sin controles duplicados del Paso 2) -->
        <template x-if="asignaciones.length === 0">
            <div class="p-4 rounded-lg border border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-400">
                <template x-if="personasSeleccionadas.length === 0">
                    <span>Paso 1: Seleccione uno o más clientes.</span>
                </template>
                <template x-if="personasSeleccionadas.length > 0">
                    <span>Paso 2: Haga clic en uno o más turnos para asignar.</span>
                </template>
            </div>
        </template>

        <template x-if="asignaciones.length > 0">
            <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                <template x-for="(asig, idx) in asignaciones" :key="asig.key">
                    <div class="px-3 py-2 flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 dark:text-white truncate" x-text="(idx + 1) + '. ' + asig.persona_nombre"></p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate" x-text="asig.disciplina_nombre + ' · ' + asig.rango_horario"></p>
                            <p class="text-[10px] text-slate-400 truncate">
                                <span x-text="asig.tarifa_nombre"></span>
                                · Vence <strong class="font-mono text-slate-600 dark:text-slate-300" x-text="formatearFechaCorta(asig.fecha_fin)"></strong>
                                <span x-show="asig.exonerado_vigente" class="text-emerald-600 font-bold"> · Exonerado</span>
                                <span x-show="!asig.exonerado_vigente && asig.descuento_etiqueta" class="text-emerald-600 font-bold" x-text="' · ' + asig.descuento_etiqueta"></span>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span 
                                class="font-mono font-bold text-xs"
                                :class="asig.importe_final === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                                x-text="'Bs.' + Number(asig.importe_final).toFixed(2)"
                            ></span>
                            <button type="button" @click="quitarAsignacion(idx)" class="text-slate-400 hover:text-rose-600 text-xs font-bold">✕</button>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <!-- Fecha de Inicio Global (recalcula vencimiento individual de cada paquete) -->
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Fecha de Inicio de Clases *
                </label>
                <span x-show="resumenVigenciasUnicas" class="text-[10px] font-semibold text-slate-400">
                    Vence: <strong class="text-slate-700 dark:text-slate-200" x-text="resumenVigenciasUnicas"></strong>
                </span>
            </div>
            <input 
                type="date" 
                x-model="fechaInicio"
                @change="actualizarFechasInicioGlobal()"
                required
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs font-semibold py-2 px-2.5 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
            >
            <template x-if="fechasInvalidas">
                <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                    Una o más tarjetas tienen fecha de vencimiento anterior al inicio.
                </p>
            </template>
        </div>

        <!-- N° Factura / Recibo Externo (solo obligatorio si Total > 0; Becados Bs. 0 NO facturan) -->
        <div x-show="totalFinal > 0 || asignaciones.length === 0">
            <div class="flex items-center justify-between mb-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    N° Factura (Sistema Externo) / Recibo *
                </label>
                <button 
                    type="button" 
                    @click="usarReciboInterno()"
                    class="text-[10px] font-bold text-slate-500 hover:text-slate-900 dark:hover:text-white underline decoration-dotted"
                >
                    Usar recibo interno
                </button>
            </div>
            <input 
                type="text" 
                x-ref="inputFactura"
                x-model="numeroFactura"
                @input="facturaAutoCompletada = false"
                placeholder="Ingrese N° de factura (ej. 1005)"
                :required="totalFinal > 0"
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-sm py-2 px-3 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 uppercase font-mono font-bold"
            >
            <template x-if="asignaciones.length > 0 && totalFinal > 0 && !numeroFactura.trim()">
                <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-400 mt-1">
                    Escriba el N° de factura del sistema externo para habilitar el cobro.
                </p>
            </template>
        </div>

        <!-- Banner automático cuando el total es Bs. 0.00 (Becados / Exonerados NO facturan) -->
        <div x-show="asignaciones.length > 0 && totalFinal === 0" x-cloak class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold text-emerald-800 dark:text-emerald-200">
            <span x-text="hayBecados ? 'Becado (Bs. 0.00): no requiere factura externa. Se emite registro interno.' : 'Exonerado / Credencial COE (Bs. 0.00): sin factura externa.'"></span>
        </div>

        <!-- Respaldo / Autorización opcional cuando hay beneficios o becados por cliente -->
        <template x-if="hayBeneficiosAplicados || cantidadSinTarifaUee > 0">
            <div class="space-y-1.5">
                <template x-if="hayBeneficiosAplicados">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Respaldo / Autorización (Opcional)
                        </label>
                        <input 
                            type="text" 
                            x-model="respaldoDescuento" 
                            @input="recalcularTodasAsignaciones()"
                            :placeholder="hayBecados ? 'Autorización del Jefe / Respaldo Beca' : 'N° Credencial Beneficiario / Carnet U.E.E.'"
                            class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs py-1.5 px-2.5"
                        >
                    </div>
                </template>

                <template x-if="cantidadSinTarifaUee > 0">
                    <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-400">
                        <span x-text="cantidadSinTarifaUee"></span> turno(s) U.E.E. sin tarifa especial mantienen su precio normal.
                    </p>
                </template>
            </div>
        </template>

        <!-- Totales -->
        <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 p-3 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-500">
                <span>Subtotal Base:</span>
                <span class="font-mono font-semibold text-slate-700 dark:text-slate-300" x-text="'Bs. ' + totalBase.toFixed(2)"></span>
            </div>
            <template x-if="totalDescuentos > 0">
                <div class="flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                    <span>Descuentos / Becas / Vigentes:</span>
                    <span class="font-mono" x-text="'- Bs. ' + totalDescuentos.toFixed(2)"></span>
                </div>
            </template>
            <div class="border-t border-slate-200 dark:border-slate-700 pt-1.5 flex items-center justify-between">
                <span class="font-bold text-slate-900 dark:text-white text-sm">Total a Cobrar:</span>
                <span 
                    class="text-2xl font-black font-mono"
                    :class="totalFinal === 0 && asignaciones.length > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                    x-text="'Bs. ' + totalFinal.toFixed(2)"
                ></span>
            </div>
        </div>

        <!-- Botón Único de Cobro / Emisión (1 o N inscripciones) -->
        <button 
            type="submit" 
            :disabled="!puedeCobrar || cobrandoLote"
            class="w-full py-3 px-4 rounded-lg font-bold text-white text-sm shadow transition-all flex items-center justify-center gap-2"
            :class="!puedeCobrar || cobrandoLote
                ? 'bg-slate-200 dark:bg-slate-800 text-slate-400 cursor-not-allowed shadow-none' 
                : (totalFinal === 0 
                    ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' 
                    : 'bg-[#FF0066] hover:bg-[#E6005C] cursor-pointer')"
        >
            <template x-if="cobrandoLote">
                @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
            </template>
            <span x-text="textoBotonCobro"></span>
        </button>
    </div>
</div>
