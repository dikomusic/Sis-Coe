<!-- Organismo Multipantalla: Catálogo de Disciplinas con Tarifario Oficial (Desktop Tabla + Móvil Tarjetas) -->
<div x-show="tab === 'disciplinas'" x-cloak class="space-y-4">
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 flex flex-wrap items-center gap-2.5">
        <div class="relative flex-1 min-w-[220px]">
            <input
                type="text"
                x-model="busquedaDisciplina"
                placeholder="Buscar disciplina por nombre o descripción..."
                class="w-full pl-3 pr-8 py-2 rounded-lg text-xs border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#FF0066]/30 focus:border-[#FF0066]"
            >
            <button
                type="button"
                x-show="busquedaDisciplina.length > 0"
                @click="busquedaDisciplina = ''"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-bold"
            >&times;</button>
        </div>

        <span class="text-[11px] font-semibold text-slate-500 ml-auto">
            Mostrando <strong class="text-slate-800 dark:text-white" x-text="disciplinasFiltradas.length"></strong> disciplina(s)
        </span>
    </div>

    <!-- VISTA MÓVIL (< md): Tarjetas Táctiles con Tarifario Desplegable -->
    <div class="md:hidden space-y-2.5">
        <template x-if="disciplinasFiltradas.length === 0">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-6 text-center text-xs text-slate-400">
                No se encontraron disciplinas registradas.
            </div>
        </template>

        <template x-for="disc in disciplinasFiltradas" :key="'mob-d-' + disc.id">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 shadow-xs space-y-2.5 text-xs"
                 :class="!disc.activo ? 'opacity-65' : ''">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-black text-slate-900 dark:text-white" x-text="disc.nombre"></span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase border"
                                  :class="disc.activo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                  x-text="disc.activo ? 'DISPONIBLE' : 'INACTIVA'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5" x-text="disc.descripcion || 'Disciplina deportiva COE'"></p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-bold text-slate-700 dark:text-slate-200 block" x-text="disc.horarios_activos + ' turno(s)'"></span>
                        <template x-if="disc.precio_min !== null">
                            <span class="text-[10px] font-mono text-slate-400" x-text="'Bs. ' + Number(disc.precio_min).toFixed(0) + (disc.precio_max !== disc.precio_min ? '–' + Number(disc.precio_max).toFixed(0) : '')"></span>
                        </template>
                    </div>
                </div>

                <!-- Tarifario compacto desplegable móvil -->
                <div x-show="discExpandida[disc.id]" x-cloak class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <template x-if="!disc.tarifario || disc.tarifario.length === 0">
                        <p class="text-[11px] italic text-slate-400">Sin tarifas activas registradas.</p>
                    </template>
                    <template x-for="row in (disc.tarifario || [])" :key="'mob-t-' + disc.id + '-' + row.modalidad">
                        <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 text-[11px] space-y-1">
                            <span class="font-black text-slate-900 dark:text-white block" x-text="row.modalidad"></span>
                            <div class="grid grid-cols-3 gap-1 font-mono text-[10px]">
                                <div>
                                    <span class="block font-sans text-[9px] text-slate-400">Socio/Ben.</span>
                                    <strong class="text-emerald-700 dark:text-emerald-400" x-text="row.socio_benef === null ? '—' : (row.socio_benef === 0 ? 'Cred. COE' : 'Bs. ' + Number(row.socio_benef).toFixed(0))"></strong>
                                </div>
                                <div>
                                    <span class="block font-sans text-[9px] text-slate-400">Particular</span>
                                    <strong class="text-slate-900 dark:text-white" x-text="row.particular === null ? '—' : 'Bs. ' + Number(row.particular).toFixed(0)"></strong>
                                </div>
                                <div>
                                    <span class="block font-sans text-[9px] text-slate-400">U.E.E.</span>
                                    <strong class="text-blue-700 dark:text-blue-400" x-text="row.uee === null ? '—' : 'Bs. ' + Number(row.uee).toFixed(0)"></strong>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center gap-1.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        @click="discExpandida[disc.id] = !discExpandida[disc.id]"
                        class="flex-1 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200"
                        x-text="discExpandida[disc.id] ? 'Ocultar tarifario' : 'Ver tarifario (' + disc.modalidades_activas + ')'"
                    ></button>
                    @if($esAdmin)
                        <button
                            type="button"
                            @click="abrirModalEditarDisciplina(disc)"
                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200"
                        >
                            Editar
                        </button>
                    @endif
                </div>
            </div>
        </template>
    </div>

    <!-- VISTA DESKTOP (md+): Tabla Expandible -->
    <div class="hidden md:block bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Disciplina</th>
                        <th class="px-4 py-3">Descripción</th>
                        <th class="px-4 py-3 text-center">Turnos Activos</th>
                        <th class="px-4 py-3 text-center">Tarifario / Rango</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody x-show="disciplinasFiltradas.length === 0" class="text-xs">
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                            No se encontraron disciplinas registradas.
                        </td>
                    </tr>
                </tbody>

                <template x-for="disc in disciplinasFiltradas" :key="disc.id">
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 border-t border-slate-100 dark:border-slate-800 text-xs">
                        <tr @click="discExpandida[disc.id] = !discExpandida[disc.id]"
                            class="cursor-pointer hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors"
                            :class="!disc.activo ? 'opacity-65' : ''">
                            <td class="px-4 py-3 font-black text-slate-900 dark:text-white">
                                <div class="flex items-center gap-2">
                                    <span class="h-5 w-5 rounded border border-slate-200 dark:border-slate-700 inline-flex items-center justify-center text-[10px] text-slate-500"
                                          x-text="discExpandida[disc.id] ? '−' : '+'"></span>
                                    <span x-text="disc.nombre"></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300" x-text="disc.descripcion || '—'"></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200" x-text="disc.horarios_activos"></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="font-bold text-slate-700 dark:text-slate-200" x-text="disc.modalidades_activas + ' paquete(s)'"></div>
                                <template x-if="disc.precio_min !== null">
                                    <div class="text-[10px] font-mono text-slate-400" x-text="'Bs. ' + Number(disc.precio_min).toFixed(0) + (disc.precio_max !== disc.precio_min ? ' – Bs. ' + Number(disc.precio_max).toFixed(0) : '')"></div>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border"
                                      :class="disc.activo ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                      x-text="disc.activo ? 'DISPONIBLE' : 'INACTIVA'"></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click.stop="discExpandida[disc.id] = !discExpandida[disc.id]"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200"
                                        x-text="discExpandida[disc.id] ? 'Ocultar precios' : 'Ver precios'"
                                    ></button>
                                    @if($esAdmin)
                                        <button
                                            type="button"
                                            @click.stop="abrirModalEditarDisciplina(disc)"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                        >
                                            Editar
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Sub-fila desplegable: Tarifario Oficial de la Disciplina -->
                        <tr x-show="discExpandida[disc.id]" x-cloak class="bg-slate-50/80 dark:bg-slate-950/50">
                            <td colspan="6" class="px-6 py-3">
                                <template x-if="!disc.tarifario || disc.tarifario.length === 0">
                                    <p class="text-[11px] italic text-slate-400">Sin tarifas activas registradas para esta disciplina.</p>
                                </template>
                                <template x-if="disc.tarifario && disc.tarifario.length > 0">
                                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden max-w-2xl">
                                        <table class="w-full text-left text-[11px]">
                                            <thead class="bg-slate-100/80 dark:bg-slate-800 text-[10px] uppercase font-bold text-slate-500">
                                                <tr>
                                                    <th class="px-3 py-1.5">Paquete / Modalidad</th>
                                                    <th class="px-3 py-1.5 text-right">Socio / Benef.</th>
                                                    <th class="px-3 py-1.5 text-right">Particular</th>
                                                    <th class="px-3 py-1.5 text-right">U.E.E.</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-mono">
                                                <template x-for="row in disc.tarifario" :key="row.modalidad">
                                                    <tr>
                                                        <td class="px-3 py-1.5 font-sans font-bold text-slate-800 dark:text-slate-200" x-text="row.modalidad"></td>
                                                        <td class="px-3 py-1.5 text-right text-emerald-700 dark:text-emerald-400 font-bold"
                                                            x-text="row.socio_benef === null ? '—' : (row.socio_benef === 0 ? 'Credencial COE' : 'Bs. ' + Number(row.socio_benef).toFixed(0))"></td>
                                                        <td class="px-3 py-1.5 text-right text-slate-900 dark:text-white font-bold"
                                                            x-text="row.particular === null ? '—' : 'Bs. ' + Number(row.particular).toFixed(0)"></td>
                                                        <td class="px-3 py-1.5 text-right text-blue-700 dark:text-blue-400 font-bold"
                                                            x-text="row.uee === null ? '—' : 'Bs. ' + Number(row.uee).toFixed(0)"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </template>
            </table>
        </div>
    </div>
</div>
