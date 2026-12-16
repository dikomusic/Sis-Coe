<!-- Organismo: Submódulo 1 - Gestión CRUD de Turnos y Horarios + Temporada (Dual Layout) -->
<div x-show="tab === 'horarios'" x-cloak class="space-y-3">
    <!-- Barra de Control: Filtros + Switch Temporada -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 space-y-2.5">
        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Buscador multipalabra -->
            <div class="relative flex-1 min-w-[220px]">
                <input
                    type="text"
                    x-model="busquedaTurno"
                    placeholder="Buscar turno por disciplina, profesor, hora, día o ambiente..."
                    class="w-full pl-3 pr-8 py-2 rounded-lg text-xs border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#FF0066]/30 focus:border-[#FF0066]"
                >
                <button
                    type="button"
                    x-show="busquedaTurno.length > 0"
                    @click="busquedaTurno = ''"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-bold"
                >&times;</button>
            </div>

            <!-- Filtro Disciplina -->
            <select
                x-model="filtroDisciplinaTurno"
                class="px-3 py-2 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100"
            >
                <option value="TODAS">Todas las disciplinas</option>
                @foreach($disciplinas as $d)
                    <option value="{{ $d->nombre }}">{{ $d->nombre }}</option>
                @endforeach
            </select>

            <!-- Switch de Temporada -->
            <form action="{{ route('cajas.cambiar-temporada') }}" method="POST" class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                @csrf
                <button type="submit" name="temporada" value="REGULAR"
                        class="px-2.5 py-1.5 rounded-md text-[11px] font-bold transition-colors {{ $temporadaActiva === 'REGULAR' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-slate-600 dark:text-slate-400' }}">
                    Regular
                </button>
                <button type="submit" name="temporada" value="VACACIONES"
                        class="px-2.5 py-1.5 rounded-md text-[11px] font-bold transition-colors {{ $temporadaActiva === 'VACACIONES' ? 'bg-amber-500 text-white' : 'text-slate-600 dark:text-slate-400' }}">
                    Vacaciones
                </button>
            </form>
        </div>

        <!-- Pills rápidas de estado -->
        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
            <button
                type="button"
                @click="filtroEstadoTurno = 'ACTIVOS'"
                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors"
                :class="filtroEstadoTurno === 'ACTIVOS' ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
            >
                Activos (<span x-text="conteoTurnos.activos"></span>)
            </button>

            <button
                type="button"
                @click="filtroEstadoTurno = 'ALERTAS'"
                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors"
                :class="filtroEstadoTurno === 'ALERTAS' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
            >
                Con alertas (<span x-text="conteoTurnos.alertas"></span>)
            </button>

            <button
                type="button"
                @click="filtroEstadoTurno = 'PAUSADOS'"
                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors"
                :class="filtroEstadoTurno === 'PAUSADOS' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
            >
                Pausados (<span x-text="conteoTurnos.pausados"></span>)
            </button>

            <button
                type="button"
                @click="filtroEstadoTurno = 'TODOS'"
                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors"
                :class="filtroEstadoTurno === 'TODOS' ? 'bg-[#FF0066] text-white border-[#FF0066]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
            >
                Todos (<span x-text="conteoTurnos.todos"></span>)
            </button>

            <span class="text-[11px] font-semibold text-slate-500 ml-auto">
                Mostrando <strong class="text-slate-800 dark:text-white" x-text="turnosAdminFiltrados.length"></strong> turno(s)
            </span>
        </div>
    </div>

    <!-- Estado vacío -->
    <template x-if="turnosAdminFiltrados.length === 0">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-8 text-center">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No hay turnos que coincidan con los filtros actuales.</p>
            <p class="text-xs text-slate-400 mt-1">Cambie el filtro de estado o cree un nuevo horario con el botón superior.</p>
        </div>
    </template>

    <!-- VISTA DESKTOP: Tabla Administrativa de Turnos -->
    <div x-show="turnosAdminFiltrados.length > 0" class="hidden md:block bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-black text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Horario & Días</th>
                        <th class="px-4 py-3">Disciplina & Ambiente</th>
                        <th class="px-4 py-3">Docente Asignado</th>
                        <th class="px-4 py-3 text-center">Cupo</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Gestión</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="item in turnosAdminFiltrados" :key="'cfg-t-' + item.id">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors" :class="!item.activo ? 'opacity-65 bg-slate-50/60 dark:bg-slate-950/40' : ''">
                            <!-- Horario & Días -->
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="font-mono font-black text-slate-900 dark:text-white block" x-text="item.horario_str"></span>
                                <span class="text-[10px] font-semibold text-slate-500" x-text="item.dias"></span>
                            </td>

                            <!-- Disciplina & Ambiente + Alertas -->
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-black text-slate-900 dark:text-white" x-text="item.disciplina_nombre"></span>
                                    <span x-show="item.nivel && item.nivel !== 'GENERAL'" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[9px] font-bold uppercase text-slate-500" x-text="item.nivel"></span>
                                </div>
                                <span class="text-[10px] text-slate-400 block" x-text="item.ambiente || 'Sin ambiente'"></span>
                                <template x-if="item.tiene_error">
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        <template x-for="al in item.alertas" :key="'cfg-al-' + item.id + '-' + al.tipo">
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                                :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'"
                                                :title="al.detalle"
                                                x-text="'⚠ ' + al.etiqueta"
                                            ></span>
                                        </template>
                                    </div>
                                </template>
                            </td>

                            <!-- Docente -->
                            <td class="px-4 py-2.5">
                                <span
                                    class="font-semibold block truncate max-w-[220px]"
                                    :class="!item.instructor_id && !item.es_acceso_libre ? 'text-rose-600 font-black' : 'text-slate-800 dark:text-slate-200'"
                                    :title="item.instructor_nombre"
                                    x-text="item.instructor_id || item.es_acceso_libre ? item.instructor_nombre : 'SIN DOCENTE ASIGNADO'"
                                ></span>
                            </td>

                            <!-- Cupo -->
                            <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                <template x-if="item.es_acceso_libre">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">LIBRE</span>
                                </template>
                                <template x-if="!item.es_acceso_libre">
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-mono font-black border"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': item.estado === 'DISPONIBLE',
                                            'bg-amber-50 text-amber-800 border-amber-200': item.estado === 'CRITICO',
                                            'bg-rose-50 text-rose-700 border-rose-200': item.estado === 'LLENO'
                                        }"
                                        x-text="item.cupo_actual + '/' + item.cupo_max"
                                    ></span>
                                </template>
                            </td>

                            <!-- Estado -->
                            <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                <span
                                    class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-black uppercase"
                                    :class="item.activo
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : 'bg-slate-200 text-slate-600 border border-slate-300'"
                                    x-text="item.activo ? 'ACTIVO' : 'PAUSADO'"
                                ></span>
                            </td>

                            <!-- Gestión -->
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="abrirListaAlumnos(item)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200"
                                    >
                                        Nómina (<span x-text="item.cupo_actual"></span>)
                                    </button>
                                    <button
                                        type="button"
                                        @click="abrirModalEditar(item)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white"
                                    >
                                        Editar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- VISTA MÓVIL: Tarjetas Administrativas Táctiles -->
    <div x-show="turnosAdminFiltrados.length > 0" class="md:hidden space-y-2.5">
        <template x-for="item in turnosAdminFiltrados" :key="'cfg-mob-' + item.id">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 space-y-2" :class="!item.activo ? 'opacity-70 bg-slate-50' : ''">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-mono font-black text-xs text-slate-900 dark:text-white" x-text="item.horario_str"></span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase" :class="item.activo ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600'" x-text="item.activo ? 'ACTIVO' : 'PAUSADO'"></span>
                        </div>
                        <p class="text-xs font-black text-[#FF0066] mt-0.5" x-text="item.disciplina_nombre"></p>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300" x-text="item.instructor_nombre"></p>
                        <p class="text-[10px] text-slate-400" x-text="item.dias + (item.ambiente ? ' · ' + item.ambiente : '')"></p>
                    </div>
                    <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 shrink-0" x-text="item.es_acceso_libre ? 'LIBRE' : (item.cupo_actual + '/' + item.cupo_max)"></span>
                </div>

                <template x-if="item.tiene_error">
                    <div class="flex flex-wrap gap-1">
                        <template x-for="al in item.alertas" :key="'cfg-mob-al-' + item.id + '-' + al.tipo">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase" :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'" x-text="'⚠ ' + al.etiqueta"></span>
                        </template>
                    </div>
                </template>

                <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="abrirListaAlumnos(item)" class="flex-1 py-1.5 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                        Nómina (<span x-text="item.cupo_actual"></span>)
                    </button>
                    <button type="button" @click="abrirModalEditar(item)" class="flex-1 py-1.5 rounded-lg text-[11px] font-black bg-slate-900 dark:bg-white text-white dark:text-slate-900">
                        Editar Turno
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
