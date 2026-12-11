<x-guardia::layout title="Historial">
    @php
        $esSupervisor = auth()->user()?->puedeGestionarGuardia() ?? false;
    @endphp
    <div x-data="{ detailItem: null, showLimpieza: false }">
        <x-guardia::page-title
            eyebrow="Consultas"
            title="Historial de movimientos"
            description="Consulte los ingresos y salidas registrados."
        >
            @if($esSupervisor && $movimientos->isNotEmpty())
                <x-slot:action>
                    <button type="button" @click="showLimpieza = true" class="btn-secondary !border-red-300 !text-red-700 hover:!bg-red-50">
                        Vaciar historial
                    </button>
                </x-slot:action>
            @endif
        </x-guardia::page-title>

        <x-guardia::card class="overflow-hidden">
            <form method="GET" action="{{ route('guardia.historial') }}" class="grid gap-3 border-b border-[#ece9ea] p-4 md:grid-cols-2 xl:grid-cols-[1fr_155px_155px_175px_190px_auto]">
                <div class="input-icon">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $filtros['q'] ?? '' }}"
                        placeholder="Buscar placa o conductor…"
                    >
                </div>
                <input
                    type="date"
                    name="desde"
                    value="{{ $filtros['desde'] ?? '' }}"
                    aria-label="Fecha desde"
                    title="Fecha desde"
                >
                <input
                    type="date"
                    name="hasta"
                    value="{{ $filtros['hasta'] ?? '' }}"
                    aria-label="Fecha hasta"
                    title="Fecha hasta"
                >
                <select name="categoria" onchange="this.form.submit()">
                    <option value="Todas" @selected(($filtros['categoria'] ?? 'Todas') === 'Todas')>Todas</option>
                    @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::CATEGORIAS_VALIDAS as $cat)
                        <option value="{{ $cat }}" @selected(($filtros['categoria'] ?? 'Todas') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="movimiento" onchange="this.form.submit()">
                    @foreach(['Todos los movimientos', 'Ingresos abiertos', 'Movimientos cerrados'] as $mov)
                        <option value="{{ $mov }}" @selected(($filtros['movimiento'] ?? 'Todos los movimientos') === $mov)>{{ $mov }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary justify-center">Filtrar</button>
            </form>

            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Placa</th>
                            <th>Conductor</th>
                            <th>Categoría</th>
                            <th>Ingreso</th>
                            <th>Salida</th>
                            <th>Permanencia</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movimientos as $r)
                            @php
                                $fechaTexto = $r->fecha_ingreso->locale('es')->isoFormat('DD MMM YYYY');
                                $horaSalida = $r->fecha_salida ? $r->fecha_salida->format('H:i') : '—';
                                $payload = [
                                    'placa' => $r->placa_display,
                                    'tipo' => $r->tipo_vehiculo,
                                    'conductor' => $r->conductor,
                                    'categoria' => $r->categoria,
                                    'destino' => $r->destino,
                                    'ingreso' => $fechaTexto . ' · ' . $r->fecha_ingreso->format('H:i'),
                                    'salida' => $r->fecha_salida ? $r->fecha_salida->locale('es')->isoFormat('DD MMM YYYY') . ' · ' . $r->fecha_salida->format('H:i') : 'Vehículo aún dentro',
                                    'permanencia' => $r->permanencia_actual,
                                    'observaciones' => $r->observaciones,
                                ];
                            @endphp
                            <tr>
                                <td>{{ $fechaTexto }}</td>
                                <td class="font-bold">{{ $r->placa_display }}</td>
                                <td>{{ $r->conductor }}</td>
                                <td><x-guardia::badge>{{ $r->categoria }}</x-guardia::badge></td>
                                <td class="font-semibold text-emerald-600">{{ $r->fecha_ingreso->format('H:i') }}</td>
                                <td class="font-semibold text-[#e30262]">{{ $horaSalida }}</td>
                                <td>
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-[14px] w-[14px] text-[#8c8c94]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2" />
                                        </svg>
                                        {{ $r->permanencia_actual }}
                                    </span>
                                </td>
                                <td>
                                    <button type="button" @click="detailItem = @js($payload)" class="table-action">
                                        <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        Consultar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-sm text-[#6c6c75]">
                                    No hay movimientos para mostrar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-guardia::card>

        <!-- Modal Consultar Movimiento -->
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="detailItem = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Información registrada</p>
                        <h2 class="mt-1 text-lg font-bold" x-text="'Movimiento · ' + (detailItem?.placa || '')"></h2>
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
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.ingreso"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salida</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.salida"></p>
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

        @if($esSupervisor)
            <!-- Modal Vaciar Historial (Supervisor / Admin) -->
            <div x-show="showLimpieza" x-cloak class="fixed inset-0 z-[75] grid place-items-center bg-black/60 p-4">
                <div class="guardia-modal-surface w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="showLimpieza = false">
                    <div class="flex items-center justify-between bg-[#19191e] px-5 py-4 text-white">
                        <div>
                            <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Mantenimiento de base de datos</p>
                            <h2 class="mt-0.5 text-base font-bold">Vaciar historial de movimientos</h2>
                        </div>
                        <button type="button" @click="showLimpieza = false" class="text-white/60 hover:text-white">✕</button>
                    </div>
                    <form method="POST" action="{{ route('guardia.historial.vaciar') }}" class="space-y-4 p-5" onsubmit="return confirm('¿Confirmar la eliminación de los movimientos cerrados seleccionados? Los vehículos que siguen dentro no se eliminarán.');">
                        @csrf
                        <p class="text-xs leading-5 text-[#6c6c75]">
                            Solo se eliminarán movimientos ya cerrados (<strong>SALIO</strong>). Los vehículos o personas que siguen en sitio permanecen intactos.
                        </p>
                        <div class="space-y-2 text-xs">
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#dedbdd] p-3">
                                <input type="radio" name="alcance" value="antiguos_30" checked class="mt-0.5">
                                <span>
                                    <strong class="block text-[#26262b]">Cerrados mayores a 30 días</strong>
                                    <span class="text-[#6c6c75]">Conserva el último mes de historial.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-red-200 bg-red-50/60 p-3">
                                <input type="radio" name="alcance" value="todos_cerrados" class="mt-0.5">
                                <span>
                                    <strong class="block text-red-700">Vaciar todo el historial cerrado</strong>
                                    <span class="text-red-600">Elimina todos los movimientos con salida ya registrada.</span>
                                </span>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showLimpieza = false" class="btn-secondary">Cancelar</button>
                            <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-700">Confirmar limpieza</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-guardia::layout>
