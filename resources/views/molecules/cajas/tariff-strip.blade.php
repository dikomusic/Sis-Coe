<div x-show="asignaciones.length > 0" x-cloak class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
    <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
            Turnos Asignados, Paquete, Beneficio y Vigencia (<span x-text="asignaciones.length"></span>)
        </span>
        <button 
            type="button" 
            @click="limpiarAsignaciones()"
            class="text-[11px] font-bold text-rose-600 hover:underline"
        >
            Quitar todos
        </button>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/40">
        <template x-for="(asig, idx) in asignaciones" :key="asig.key">
            <div class="px-3 py-2.5 space-y-2 text-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <!-- Info del cliente y turno asignado -->
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-slate-900 dark:text-white" x-text="asig.persona_nombre"></span>
                            <span class="text-slate-400">·</span>
                            <span class="font-bold text-slate-700 dark:text-slate-300" x-text="asig.disciplina_nombre"></span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white bg-slate-200/70 dark:bg-slate-800 px-1.5 py-0.5 rounded text-[11px]" x-text="asig.rango_horario"></span>
                        </div>
                        <div class="text-[10px] text-slate-500 mt-0.5" x-text="asig.dias + ' · Prof. ' + asig.instructor"></div>
                    </div>

                    <!-- Importe calculado + Quitar -->
                    <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                        <span 
                            class="font-mono font-black text-sm"
                            :class="asig.importe_final === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                            x-text="'Bs. ' + Number(asig.importe_final).toFixed(2)"
                        ></span>
                        <button 
                            type="button"
                            @click="quitarAsignacion(idx)"
                            class="px-1.5 py-0.5 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold"
                            title="Quitar turno"
                        >✕</button>
                    </div>
                </div>

                <!-- Controles compactos con flex-wrap (multipantalla sin desborde) -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <!-- Selector compacto de paquetes (si hay más de 1) -->
                    <template x-if="obtenerOpcionesTarifa(asig).length > 1">
                        <div class="flex flex-wrap gap-1 sm:gap-0 sm:inline-flex sm:rounded-md sm:border sm:border-slate-300 dark:sm:border-slate-700 sm:overflow-hidden sm:bg-white dark:sm:bg-slate-900">
                            <template x-for="t in obtenerOpcionesTarifa(asig)" :key="t.id">
                                <button 
                                    type="button"
                                    @click="cambiarTarifaAsignacion(idx, t)"
                                    class="px-2 py-1 text-[10px] font-bold transition-colors rounded sm:rounded-none border sm:border-0 sm:border-r sm:last:border-r-0 border-slate-200 dark:border-slate-700"
                                    :class="String(asig.tarifa_id) === String(t.id)
                                        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                                        : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                    x-text="t.cantidad_clases + 'cl · ' + Number(t.costo).toFixed(0)"
                                    :title="t.modalidad_nombre + ' (' + t.tipo_persona + ') - Bs. ' + Number(t.costo).toFixed(2)"
                                ></button>
                            </template>
                        </div>
                    </template>

                    <template x-if="obtenerOpcionesTarifa(asig).length <= 1">
                        <span class="px-2 py-1 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-300" x-text="asig.tarifa_nombre"></span>
                    </template>

                    <!-- Selector individual de Tarifa / Descuento / Becado -->
                    <select
                        @change="cambiarBeneficioAsignacion(idx, $event.target.value)"
                        :value="asig.beneficio_aplicado || 'NORMAL'"
                        class="px-2 py-1 rounded-md border text-[10px] font-bold transition-colors focus:outline-none"
                        :class="{
                            'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200': (asig.beneficio_aplicado || 'NORMAL') === 'NORMAL',
                            'border-emerald-300 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': asig.beneficio_aplicado === 'BENEFICIARIO' || asig.beneficio_aplicado === 'UEE',
                            'border-purple-300 bg-purple-50 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300': asig.beneficio_aplicado === 'BECADO'
                        }"
                        title="Descuento o beca individual para este alumno"
                    >
                        <option value="NORMAL">Normal</option>
                        <option value="BENEFICIARIO">Beneficiario</option>
                        <option value="UEE">U.E.E.</option>
                        <option value="BECADO">Becado (Bs. 0)</option>
                    </select>

                    <!-- Vencimiento individual automático por paquete (editable) -->
                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950">
                        <span class="text-[9px] font-bold uppercase text-slate-400">Vence:</span>
                        <input
                            type="date"
                            x-model="asig.fecha_fin"
                            :min="asig.fecha_inicio || fechaInicio"
                            class="border-0 bg-transparent p-0 text-[10px] font-mono font-bold text-slate-700 dark:text-slate-200 focus:ring-0"
                            title="Fecha de vencimiento individual de esta tarjeta"
                        >
                    </div>

                    <template x-if="asig.sin_tarifa_uee">
                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold" title="Esta disciplina no tiene tarifa U.E.E. oficial; cobra precio normal">Sin U.E.E.</span>
                    </template>

                    <!-- Toggle único de exoneración si el cliente ya tiene tarjeta vigente -->
                    <template x-if="asig.tarjeta_vigente">
                        <button 
                            type="button"
                            @click="toggleExoneracionAsignacion(idx)"
                            class="px-1.5 py-1 rounded text-[10px] font-bold border transition-colors"
                            :class="asig.exonerado_vigente
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300'"
                            x-text="asig.exonerado_vigente ? '✓ Exonerado Bs.0' : 'Vigente · Exonerar'"
                            title="El cliente ya tiene tarjeta vigente. Clic solo si corresponde exonerar (Bs. 0.00)."
                        ></button>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
