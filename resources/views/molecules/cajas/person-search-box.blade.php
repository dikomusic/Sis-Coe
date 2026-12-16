<div class="relative">
    <div class="flex items-stretch gap-2">
        <!-- Input de búsqueda siempre activo (permite agregar 1 a N personas seguidas) -->
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <input 
                type="text" 
                x-ref="inputBusqueda"
                x-model="busquedaPersona"
                @input.debounce.220ms="buscar()"
                @keydown.escape="resultados = []; sinResultadosBusqueda = false"
                @keydown.enter.prevent="if (resultados.length === 1) { agregarPersonaSeleccionada(resultados[0]); } else if (sinResultadosBusqueda) { abrirModalNuevoParticular(); }"
                :placeholder="personasSeleccionadas.length === 0 ? 'Buscar por CI, Nombre o Apellido (F2)...' : 'Agregar otra persona / hermano por CI o Nombre...'"
                autocomplete="off"
                class="block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 py-2 pl-9 pr-9 text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-slate-900 dark:focus:border-slate-400 focus:ring-1 focus:ring-slate-900 dark:focus:ring-slate-400 transition-colors"
            >

            <div class="absolute inset-y-0 right-0 flex items-center pr-2.5">
                <template x-if="cargando">
                    @include('atoms.spinner', ['size' => 'sm', 'color' => 'blue'])
                </template>
                <template x-if="!cargando && busquedaPersona.length > 0">
                    <button 
                        type="button" 
                        @click="busquedaPersona = ''; resultados = []; sinResultadosBusqueda = false; $refs.inputBusqueda.focus()" 
                        class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-xs font-bold px-1"
                        title="Limpiar búsqueda"
                    >✕</button>
                </template>
            </div>
        </div>

        <!-- Botón directo Alta Rápida Particular -->
        <button 
            type="button" 
            @click="abrirModalNuevoParticular()"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 transition-colors shrink-0"
            title="Registrar nuevo particular (Alt+N)"
        >
            <span>+ Particular</span>
        </button>
    </div>

    <!-- Aviso compacto de duplicado -->
    <div 
        x-show="avisoDuplicado" 
        x-transition
        x-cloak
        class="mt-1.5 px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs font-semibold text-amber-800 dark:text-amber-200"
        x-text="avisoDuplicado"
    ></div>

    <!-- Dropdown de resultados predictivos (compacto y funcional) -->
    <div 
        x-show="resultados.length > 0" 
        @click.away="resultados = []"
        class="absolute z-30 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg"
        x-cloak
    >
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            <template x-for="item in resultados" :key="item.id">
                <li 
                    @click="agregarPersonaSeleccionada(item)"
                    class="cursor-pointer px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors flex items-center justify-between gap-2 text-xs"
                    :class="estaPersonaSeleccionada(item.id) ? 'bg-slate-50/80 dark:bg-slate-800/40 opacity-60' : ''"
                >
                    <div class="min-w-0">
                        <span class="font-bold text-slate-900 dark:text-white" x-text="item.nombre_completo"></span>
                        <span class="text-slate-500 dark:text-slate-400 font-mono ml-2" x-text="'CI: ' + item.ci"></span>
                        <template x-if="item.grado">
                            <span class="text-slate-400 ml-1" x-text="'· ' + item.grado"></span>
                        </template>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <template x-if="estaPersonaSeleccionada(item.id)">
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                                Ya en lista
                            </span>
                        </template>

                        <span 
                            class="px-1.5 py-0.5 text-[10px] font-bold uppercase rounded border"
                            :class="item.esta_activo 
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' 
                                : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'"
                            x-text="item.esta_activo ? 'Activo' : 'Inactivo'"
                        ></span>

                        <span 
                            class="px-1.5 py-0.5 text-[10px] font-bold uppercase rounded border"
                            :class="{
                                'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800': item.tipo_persona === 'SOCIO',
                                'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800': item.tipo_persona === 'BENEFICIARIO',
                                'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800': item.tipo_persona === 'PARTICULAR'
                            }"
                            x-text="item.tipo_persona"
                        ></span>
                    </div>
                </li>
            </template>
        </ul>
    </div>

    <!-- Acción directa si no existe en el padrón -->
    <div 
        x-show="!cargando && sinResultadosBusqueda && busquedaPersona.trim().length >= 2" 
        x-cloak
        class="mt-1.5 px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2 text-xs"
    >
        <span class="text-slate-600 dark:text-slate-300">
            No se encontró "<strong class="text-slate-900 dark:text-white" x-text="busquedaPersona"></strong>".
        </span>
        <button 
            type="button"
            @click="abrirModalNuevoParticular()"
            class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white text-xs font-bold shrink-0"
        >
            + Registrar Particular (Enter)
        </button>
    </div>
</div>
