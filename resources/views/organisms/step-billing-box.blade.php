<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <!-- Cabecera funcional Paso 3 -->
    <div class="bg-slate-900 dark:bg-slate-950 px-4 py-3 text-white flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-white text-slate-900 text-xs font-black">3</span>
            <div>
                <h3 class="text-sm font-bold tracking-tight leading-none">Resumen y Cobro</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">Emisión de comprobante y tarjeta física</p>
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
        <!-- Lista resumida de asignaciones listas para cobrar -->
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
                            <p class="text-[10px] text-slate-400 truncate" x-text="asig.tarifa_nombre + (asig.exonerado_vigente ? ' · Exonerado Bs.0' : (asig.es_credencial_coe ? ' · Ingreso con Credencial COE' : (asig.descuento_etiqueta ? ' · ' + asig.descuento_etiqueta : '')))"></p>
                            <template x-if="asig.tarjeta_vigente">
                                <button
                                    type="button"
                                    @click="toggleExoneracionAsignacion(idx)"
                                    class="mt-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border transition-colors"
                                    :class="asig.exonerado_vigente
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300'
                                        : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300'"
                                    x-text="asig.exonerado_vigente ? '✓ Exonerado por tarjeta vigente (quitar)' : 'Aviso: tiene tarjeta vigente (clic para exonerar)'"
                                ></button>
                            </template>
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

        <!-- Fechas de Vigencia (Inicio + Vencimiento Validado) -->
        <div class="space-y-1.5">
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                        Inicio Clases *
                    </label>
                    <input 
                        type="date" 
                        name="fecha_inicio" 
                        x-model="fechaInicio"
                        @change="actualizarFechaFinAutomatica()"
                        required
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs font-semibold py-2 px-2.5 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
                    >
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Vencimiento *
                        </label>
                        <template x-if="!fechasInvalidas && diasVigencia >= 0">
                            <span class="text-[10px] font-bold text-slate-400" x-text="diasVigencia + ' días'"></span>
                        </template>
                    </div>
                    <input 
                        type="date" 
                        name="fecha_fin" 
                        x-model="fechaFin"
                        :min="fechaInicio"
                        required
                        :class="fechasInvalidas ? 'border-rose-500 focus:border-rose-600 focus:ring-rose-500' : 'border-slate-300 dark:border-slate-700 focus:border-slate-900 focus:ring-slate-900'"
                        class="block w-full rounded-lg bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs font-semibold py-2 px-2.5 focus:ring-1"
                    >
                </div>
            </div>
            <template x-if="fechasInvalidas">
                <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                    La fecha de vencimiento no puede ser anterior al inicio de clases.
                </p>
            </template>
        </div>

        <!-- Método de Pago en 1 clic (solo cuando hay monto > 0) -->
        <div x-show="totalFinal > 0 || asignaciones.length === 0">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                Método de Pago *
            </label>
            <div class="grid grid-cols-2 gap-1.5">
                <template x-for="m in [{id:'EFECTIVO', label:'Efectivo'}, {id:'QR', label:'QR'}]" :key="m.id">
                    <button
                        type="button"
                        @click="metodoPago = m.id"
                        class="py-1.5 px-2 rounded-lg text-xs font-bold border transition-colors"
                        :class="metodoPago === m.id
                            ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900'
                            : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                        x-text="m.label"
                    ></button>
                </template>
            </div>
            <input type="hidden" name="metodo_pago" :value="totalFinal === 0 ? 'EXONERADO' : metodoPago">
        </div>

        <!-- N° Factura / Recibo Externo (vacío por defecto cuando se cobra dinero) -->
        <div>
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
                name="numero_factura" 
                x-ref="inputFactura"
                x-model="numeroFactura"
                @input="facturaAutoCompletada = false"
                placeholder="Ingrese N° de factura (ej. 1005)"
                required
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-sm py-2 px-3 focus:border-slate-900 focus:ring-1 focus:ring-slate-900 uppercase font-mono font-bold"
            >
            <template x-if="asignaciones.length > 0 && totalFinal > 0 && !numeroFactura.trim()">
                <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-400 mt-1">
                    Escriba el N° de factura del sistema externo para habilitar el cobro.
                </p>
            </template>
        </div>

        <!-- Descuento Oficial COE (solo Beneficiario o U.E.E.) -->
        <div class="space-y-1.5">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                Descuento Oficial
            </label>
            <div class="grid grid-cols-3 gap-1.5">
                <template x-for="d in [{id:'NINGUNO', label:'Normal'}, {id:'BENEFICIARIO', label:'Beneficiario'}, {id:'UEE', label:'U.E.E.'}]" :key="d.id">
                    <button
                        type="button"
                        @click="seleccionarTipoDescuento(d.id)"
                        class="py-1.5 px-2 rounded-lg text-xs font-bold border transition-colors"
                        :class="tipoDescuento === d.id
                            ? (d.id === 'NINGUNO'
                                ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900'
                                : 'bg-emerald-600 text-white border-emerald-600')
                            : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                        x-text="d.label"
                    ></button>
                </template>
            </div>

            <template x-if="tipoDescuento !== 'NINGUNO'">
                <input 
                    type="text" 
                    x-model="respaldoDescuento" 
                    @input="recalcularTodasAsignaciones()"
                    :placeholder="tipoDescuento === 'UEE' ? 'Respaldo U.E.E. / N° Carnet (opcional)' : 'Respaldo Beneficiario / Credencial (opcional)'"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 text-xs py-1.5 px-2.5"
                >
            </template>

            <template x-if="tipoDescuento === 'UEE' && cantidadSinTarifaUee > 0">
                <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-400">
                    <span x-text="cantidadSinTarifaUee"></span> turno(s) no tienen tarifa U.E.E. en el tarifario oficial y mantienen su precio normal.
                </p>
            </template>
        </div>

        <!-- Campos ocultos para envío directo cuando hay exactamente 1 asignación -->
        <input type="hidden" name="persona_id" :value="primeraAsignacion ? primeraAsignacion.persona_id : ''">
        <input type="hidden" name="horario_curso_id" :value="primeraAsignacion ? primeraAsignacion.horario_curso_id : ''">
        <input type="hidden" name="tarifa_id" :value="primeraAsignacion ? primeraAsignacion.tarifa_id : ''">
        <input type="hidden" name="importe_base" :value="primeraAsignacion ? primeraAsignacion.importe_base : 0">
        <input type="hidden" name="descuento_porcentaje" :value="primeraAsignacion ? primeraAsignacion.descuento_porcentaje : 0">
        <input type="hidden" name="motivo_descuento" :value="primeraAsignacion ? primeraAsignacion.motivo_descuento : ''">
        <input type="hidden" name="autorizacion_descuento" :value="primeraAsignacion ? primeraAsignacion.autorizacion_descuento : ''">
        <input type="hidden" name="importe_final" :value="primeraAsignacion ? primeraAsignacion.importe_final : 0">
        <input type="hidden" name="tipo_beneficio" :value="primeraAsignacion ? primeraAsignacion.tipo_beneficio : 'NINGUNO'">

        <!-- Totales -->
        <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/40 p-3 space-y-1">
            <div class="flex items-center justify-between text-xs text-slate-500">
                <span>Subtotal Base:</span>
                <span class="font-mono font-semibold text-slate-700 dark:text-slate-300" x-text="'Bs. ' + totalBase.toFixed(2)"></span>
            </div>
            <template x-if="totalDescuentos > 0">
                <div class="flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                    <span>Descuentos / Tarjetas Vigentes:</span>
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
