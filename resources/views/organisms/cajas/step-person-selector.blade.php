<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
    <!-- Cabecera funcional del Paso 1 -->
    <div class="flex flex-wrap items-center justify-between gap-2">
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
    @include('molecules.cajas.person-search-box')

    <!-- VISTA ESCRITORIO (md+): Tabla compacta de clientes seleccionados -->
    <template x-if="personasSeleccionadas.length > 0">
        <div class="hidden md:block overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider font-bold text-slate-500">
                    <tr>
                        <th class="px-3 py-1.5 w-8">#</th>
                        <th class="px-3 py-1.5">Cliente</th>
                        <th class="px-3 py-1.5">CI</th>
                        <th class="px-3 py-1.5">Categoría</th>
                        <th class="px-3 py-1.5">Estado Tarjeta</th>
                        <th class="px-3 py-1.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(p, idx) in personasSeleccionadas" :key="p.id">
                        @include('molecules.cajas.selected-person-row')
                    </template>
                </tbody>
            </table>
        </div>
    </template>

    <!-- VISTA MÓVIL (< md): Tarjetas táctiles sin scroll horizontal -->
    <template x-if="personasSeleccionadas.length > 0">
        <div class="md:hidden space-y-2">
            <template x-for="(p, idx) in personasSeleccionadas" :key="'mob-p-' + p.id">
                <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-2.5 flex items-start justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 dark:text-white truncate">
                            <span class="text-slate-400 mr-1" x-text="(idx + 1) + '.'"></span>
                            <span x-text="p.nombre_completo"></span>
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                            <span class="font-mono text-slate-500" x-text="'CI: ' + (p.ci || 'S/CI')"></span>
                            <span class="px-1.5 py-0.5 rounded font-bold uppercase bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200" x-text="p.tipo_persona || 'PARTICULAR'"></span>
                            <span x-show="p.tarjeta_activa || p.esta_activo" class="px-1.5 py-0.5 rounded font-bold bg-emerald-100 text-emerald-800">Vigente</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click="abrirEdicionCliente(idx)" class="px-2 py-1 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-200">Editar</button>
                        <button type="button" @click="quitarPersonaSeleccionada(idx)" class="px-2 py-1 rounded bg-rose-50 text-rose-600 text-[10px] font-black">✕</button>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
