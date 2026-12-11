<x-guardia::layout title="Vehículos dentro">
    <div x-data="{ detailItem: null, exitItem: null }">
        <x-guardia::page-title
            eyebrow="Ocupación actual"
            title="Vehículos dentro"
            :description="$vehiculos->count() . ' vehículos se encuentran actualmente en el garaje.'"
        >
            <x-slot:action>
                <x-guardia::badge tone="gold">{{ $disponibles }} espacios disponibles</x-guardia::badge>
            </x-slot:action>
        </x-guardia::page-title>

        <x-guardia::card class="overflow-hidden">
            <form method="GET" action="{{ route('guardia.dentro') }}" class="grid gap-3 border-b border-[#ece9ea] p-4 md:grid-cols-[1fr_190px_180px_auto]">
                <div class="input-icon flex-1">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $filtros['q'] ?? '' }}"
                        placeholder="Buscar por placa, conductor o destino…"
                    >
                </div>
                <select name="categoria" onchange="this.form.submit()">
                    <option value="Todas" @selected(($filtros['categoria'] ?? 'Todas') === 'Todas')>Todas</option>
                    @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::CATEGORIAS_VALIDAS as $cat)
                        <option value="{{ $cat }}" @selected(($filtros['categoria'] ?? 'Todas') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="tipo" onchange="this.form.submit()">
                    <option value="Todos" @selected(($filtros['tipo'] ?? 'Todos') === 'Todos')>Todos</option>
                    @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::TIPOS_VEHICULO as $tipo)
                        <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? 'Todos') === $tipo)>{{ $tipo }}</option>
                    @endforeach
                    <option value="Peatonal" @selected(($filtros['tipo'] ?? 'Todos') === 'Peatonal')>Peatonal</option>
                </select>
                <button type="submit" class="btn-secondary justify-center">Filtrar</button>
            </form>

            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Placa</th>
                            <th>Conductor</th>
                            <th>Categoría</th>
                            <th>Tipo</th>
                            <th>Destino</th>
                            <th>Ingreso</th>
                            <th>Tiempo dentro</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehiculos as $v)
                            @php
                                $badgeTone = $v->categoria === 'Institucional'
                                    ? 'gold'
                                    : ($v->categoria === 'Visitante' ? 'neutral' : 'pink');
                                $payload = [
                                    'id' => $v->id,
                                    'placa' => $v->placa_display,
                                    'conductor' => $v->conductor,
                                    'categoria' => $v->categoria,
                                    'tipo' => $v->tipo_vehiculo,
                                    'destino' => $v->destino,
                                    'ingreso_hora' => $v->fecha_ingreso->format('H:i'),
                                    'ingreso_fecha' => $v->fecha_ingreso->locale('es')->isoFormat('DD MMM YYYY'),
                                    'permanencia' => $v->permanencia_actual,
                                    'observaciones' => $v->observaciones,
                                    'exit_url' => route('guardia.salida.confirmar', $v->id),
                                ];
                            @endphp
                            <tr>
                                <td class="font-bold">{{ $v->placa_display }}</td>
                                <td>{{ $v->conductor }}</td>
                                <td><x-guardia::badge :tone="$badgeTone">{{ $v->categoria }}</x-guardia::badge></td>
                                <td>{{ $v->tipo_vehiculo }}</td>
                                <td>{{ $v->destino }}</td>
                                <td>
                                    <div class="font-semibold">{{ $v->fecha_ingreso->format('H:i') }}</div>
                                    <small>{{ $v->fecha_ingreso->locale('es')->isoFormat('DD MMM YYYY') }}</small>
                                </td>
                                <td class="font-semibold">
                                    <svg class="mr-1 inline h-[13px] w-[13px] text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2" />
                                    </svg>
                                    {{ $v->permanencia_actual }}
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <button type="button" @click="detailItem = @js($payload)" class="table-action">
                                            <svg class="h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            Detalle
                                        </button>
                                        @if(auth()->user()?->puedeRegistrarIngresosGuardia() && (auth()->user()?->enHorarioGuardia() ?? true))
                                            <button type="button" @click="exitItem = @js($payload)" class="table-action">
                                                <svg class="h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                                                </svg>
                                                Registrar salida
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-sm text-[#6c6c75]">
                                    No se encontraron vehículos con esos criterios.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#ece9ea] px-5 py-3 text-xs text-[#8c8c94]">
                Mostrando {{ $vehiculos->count() }} vehículos dentro
            </div>
        </x-guardia::card>

        <!-- Modal Detalle -->
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="detailItem = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Información registrada</p>
                        <h2 class="mt-1 text-lg font-bold" x-text="'Detalle · ' + (detailItem?.placa || '')"></h2>
                    </div>
                    <button type="button" @click="detailItem = null" class="text-white/60 hover:text-white">
                        <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-6" x-if="detailItem">
                    <div class="grid grid-cols-2 gap-5">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Placa</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.placa"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Tipo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Conductor</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.conductor"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Categoría del movimiento</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.categoria"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Destino</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.destino"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingreso</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.ingreso_fecha + ' · ' + detailItem.ingreso_hora"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salida</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]">Vehículo aún dentro</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Permanencia</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.permanencia"></p>
                        </div>
                    </div>
                    <div x-show="detailItem.observaciones" class="mt-5 rounded-lg bg-[#f6f4f4] p-3 text-xs text-[#6c6c75]" x-text="detailItem.observaciones"></div>
                </div>
            </div>
        </div>

        <!-- Modal Confirmar Salida -->
        <div x-show="exitItem !== null" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-black/60 p-4">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="exitItem = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Confirmación</p>
                        <h2 class="mt-1 text-lg font-bold">Registrar salida</h2>
                    </div>
                    <button type="button" @click="exitItem = null" class="text-white/60 hover:text-white">
                        <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-6" x-if="exitItem">
                    <div class="mb-5 flex items-center gap-4 rounded-xl bg-[#f6f4f4] p-4">
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-white text-[#e30262]">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 12l2-5h8l2 5M5 17a1 1 0 01-1-1v-3a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1M7 17v2m10-2v2" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xl font-bold" x-text="exitItem.placa"></p>
                            <p class="text-xs text-[#6c6c75]" x-text="exitItem.conductor"></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingreso</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="exitItem.ingreso_hora + ' · ' + exitItem.ingreso_fecha"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salida</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="nowTime + ' · Hoy'"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Tipo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="exitItem.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Categoría</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="exitItem.categoria"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Destino</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="exitItem.destino"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Permanencia</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="exitItem.permanencia"></p>
                        </div>
                    </div>
                    <form method="POST" :action="exitItem.exit_url" class="mt-6 flex gap-3">
                        @csrf
                        <button type="button" @click="exitItem = null" class="btn-secondary flex-1 justify-center">Cancelar</button>
                        <button type="submit" class="btn-primary flex-1 justify-center">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                            </svg>
                            Confirmar salida
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-guardia::layout>
