<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <!-- Cabecera funcional del Paso 1 -->
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            @include('atoms.step-badge', ['number' => 1, 'active' => true])
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Seleccionar Cliente(s)
            </h3>
            <template x-if="personasSeleccionadas.length > 0">
                <span class="px-2 py-0.5 rounded-md bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-[11px] font-bold">
                    <span x-text="personasSeleccionadas.length"></span>
                    <span x-text="personasSeleccionadas.length === 1 ? 'persona' : 'personas'"></span>
                </span>
            </template>
        </div>

        <div class="flex items-center gap-2">
            <span class="hidden sm:inline text-[11px] text-slate-400 font-medium">F2 Buscar · Alt+N Particular</span>
            <template x-if="personasSeleccionadas.length > 1">
                <button 
                    type="button" 
                    @click="limpiarPersonasSeleccionadas()"
                    class="text-[11px] font-bold text-rose-600 hover:underline"
                >
                    Limpiar lista
                </button>
            </template>
        </div>
    </div>

    <!-- Molécula: Buscador siempre visible para agregar de 1 a N personas -->
    @include('molecules.person-search-box')

    <!-- Lista tabular compacta de clientes seleccionados (1 a N filas) -->
    <template x-if="personasSeleccionadas.length > 0">
        <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider font-bold text-slate-500">
                    <tr>
                        <th class="px-3 py-1.5 w-8">#</th>
                        <th class="px-3 py-1.5">Cliente</th>
                        <th class="px-3 py-1.5">CI</th>
                        <th class="px-3 py-1.5">Categoría</th>
                        <th class="px-3 py-1.5">Estado Tarjeta</th>
                        <th class="px-3 py-1.5 text-right">Quitar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(p, idx) in personasSeleccionadas" :key="p.id">
                        @include('molecules.selected-person-row')
                    </template>
                </tbody>
            </table>
        </div>
    </template>
</div>
