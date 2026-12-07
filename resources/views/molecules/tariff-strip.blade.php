<div x-show="asignaciones.length > 0" x-cloak class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
    <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
            Turnos Asignados y Auto-Tarifa (<span x-text="asignaciones.length"></span>)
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
            <div class="px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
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

                <!-- Auto-Tarifa / Selector compacto de 4 paquetes (solo si aplica) + Precio + Quitar -->
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <!-- Si tiene más de 1 paquete limpio (ej. Natación Mar-Vie: 4, 8, 12, 16 cl), mostrar selector compacto inline -->
                    <template x-if="obtenerOpcionesTarifa(asig).length > 1">
                        <div class="inline-flex rounded-md border border-slate-300 dark:border-slate-700 overflow-hidden bg-white dark:bg-slate-900">
                            <template x-for="t in obtenerOpcionesTarifa(asig)" :key="t.id">
                                <button 
                                    type="button"
                                    @click="cambiarTarifaAsignacion(idx, t)"
                                    class="px-2 py-1 text-[10px] font-bold transition-colors border-r last:border-r-0 border-slate-200 dark:border-slate-700"
                                    :class="String(asig.tarifa_id) === String(t.id)
                                        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                    x-text="t.cantidad_clases + 'cl · ' + Number(t.costo).toFixed(0)"
                                    :title="t.modalidad_nombre + ' (' + t.tipo_persona + ') - Bs. ' + Number(t.costo).toFixed(2)"
                                ></button>
                            </template>
                        </div>
                    </template>

                    <!-- Si solo tiene 1 tarifa (auto-asignada en 0 clics), mostrar etiqueta limpia -->
                    <template x-if="obtenerOpcionesTarifa(asig).length <= 1">
                        <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-300" x-text="asig.tarifa_nombre"></span>
                    </template>

                    <!-- Toggle opcional si el cliente tiene tarjeta vigente (por defecto SIEMPRE cobra normal) -->
                    <template x-if="asig.tarjeta_vigente">
                        <button 
                            type="button"
                            @click="toggleExoneracionAsignacion(idx)"
                            class="px-1.5 py-0.5 rounded text-[10px] font-bold border transition-colors"
                            :class="asig.exonerado_vigente
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300'"
                            x-text="asig.exonerado_vigente ? 'Exonerado Bs.0' : 'Vigente · Exonerar'"
                            title="El cliente ya tiene tarjeta vigente. Clic solo si corresponde exonerar (Bs. 0.00)."
                        ></button>
                    </template>

                    <!-- Importe calculado -->
                    <span 
                        class="font-mono font-black text-xs min-w-[4.2rem] text-right"
                        :class="asig.importe_final === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-white'"
                        x-text="'Bs.' + Number(asig.importe_final).toFixed(2)"
                    ></span>

                    <!-- Quitar asignación -->
                    <button 
                        type="button"
                        @click="quitarAsignacion(idx)"
                        class="px-1.5 py-0.5 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold"
                        title="Quitar turno"
                    >✕</button>
                </div>
            </div>
        </template>
    </div>
</div>
