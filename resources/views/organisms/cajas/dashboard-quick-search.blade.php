<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                Consulta Rápida de Cliente
            </h3>
            <span class="text-[10px] text-slate-400 hidden sm:inline">
                Verifique vigencia o envíe directo a Ventanilla
            </span>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="abrirModalNuevoParticular()"
                class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 hover:bg-slate-50 dark:hover:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition-colors"
            >
                + Nuevo Particular
            </button>
            <span class="text-[10px] text-slate-400 hidden md:inline">
                <kbd class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono font-bold">F2</kbd> Buscar
            </span>
        </div>
    </div>

    <!-- Input de búsqueda en vivo -->
    <div class="relative">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
        <input 
            type="text" 
            x-ref="inputBuscador"
            x-model="criterioBusqueda"
            @input.debounce.250ms="ejecutarBusqueda()"
            @keydown.enter.prevent="ejecutarBusqueda()"
            placeholder="Escriba CI o nombre del socio, beneficiario o particular..."
            autocomplete="off"
            class="block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 py-2 pl-9 pr-20 text-xs sm:text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
        >
        <div class="absolute inset-y-0 right-0 flex items-center gap-1.5 pr-2">
            <template x-if="buscando">
                <span>@include('atoms.spinner', ['size' => 'sm', 'color' => 'slate'])</span>
            </template>
            <template x-if="criterioBusqueda.length > 0 && !buscando">
                <button type="button" @click="limpiarBusqueda()" class="px-2 py-1 text-xs font-bold text-slate-400 hover:text-slate-700">✕</button>
            </template>
        </div>
    </div>

    <!-- Lista de TODOS los resultados coincidentes -->
    <template x-if="resultados.length > 0">
        <div class="divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-950/40 max-h-64 overflow-y-auto">
            <template x-for="p in resultados" :key="p.id">
                <div class="px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-white dark:hover:bg-slate-900 transition-colors">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-bold text-xs text-slate-900 dark:text-white" x-text="p.nombre_completo"></span>
                            <span 
                                class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase"
                                :class="{
                                    'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300': p.tipo_persona === 'SOCIO',
                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300': p.tipo_persona === 'BENEFICIARIO',
                                    'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300': p.tipo_persona === 'PARTICULAR'
                                }"
                                x-text="p.tipo_persona"
                            ></span>
                            <template x-if="p.esta_activo">
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">
                                    Vigente hasta <span x-text="p.tarjeta_vence || '-'"></span>
                                </span>
                            </template>
                            <template x-if="!p.esta_activo">
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    Sin tarjeta activa
                                </span>
                            </template>
                        </div>

                        <p class="text-[11px] text-slate-500 mt-0.5">
                            CI: <span class="font-mono font-semibold" x-text="p.ci || 'S/CI'"></span>
                            <template x-if="p.ultima_disciplina">
                                <span> · Último: <strong class="text-slate-700 dark:text-slate-300" x-text="p.ultima_disciplina"></strong></span>
                            </template>
                            <template x-if="p.tarjeta_codigo">
                                <span> · Tarjeta <span class="font-mono" x-text="p.tarjeta_codigo"></span></span>
                            </template>
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <a 
                            :href="'{{ url('/cajas/alumnos') }}/' + p.id"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300 transition-colors"
                        >
                            Expediente
                        </a>
                        <a 
                            :href="'{{ route('cajas.ventanilla') }}?persona_id=' + p.id"
                            class="px-3 py-1.5 rounded-lg bg-[#FF0066] hover:bg-[#E6005C] text-white text-[11px] font-bold shadow-sm transition-colors"
                        >
                            Cobrar en Ventanilla →
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <!-- Estado sin resultados con alta directa en 1 clic -->
    <template x-if="sinResultados && criterioBusqueda.trim().length >= 2 && !buscando">
        <div class="px-3 py-2.5 rounded-lg border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/30 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-slate-500">
                No se encontró a <strong class="text-slate-800 dark:text-slate-200" x-text="criterioBusqueda"></strong> en el padrón.
            </span>
            <button
                type="button"
                @click="abrirModalNuevoParticular()"
                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white text-xs font-bold"
            >
                + Registrar como Particular y Cobrar
            </button>
        </div>
    </template>
</div>
