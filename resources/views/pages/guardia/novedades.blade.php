<x-guardia::layout title="Novedades">
    <div x-data="{ showForm: false, detailItem: null }">
        <x-guardia::page-title
            eyebrow="Bitácora de guardia"
            title="Novedades"
            description="Incidentes y observaciones ocurridos durante el turno."
        >
            <x-slot:action>
                <button type="button" @click="showForm = !showForm" class="btn-primary">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Nueva novedad
                </button>
            </x-slot:action>
        </x-guardia::page-title>

        <!-- Formulario Nueva Novedad -->
        <x-guardia::card x-show="showForm" x-cloak class="mb-5 p-5 sm:p-6">
            <form method="POST" action="{{ route('guardia.novedades.store') }}">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label>Tipo de novedad</label>
                        <div class="mt-1.5">
                            <select name="tipo">
                                <option value="Observación">Observación</option>
                                <option value="Incidente">Incidente</option>
                                <option value="Situación relevante">Situación relevante</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label>Descripción *</label>
                        <div class="mt-1.5">
                            <textarea name="descripcion" required rows="3" placeholder="Describa la situación ocurrida…">{{ old('descripcion') }}</textarea>
                        </div>
                    </div>

                    <div>
                        <label>Guardia responsable *</label>
                        <div class="mt-1.5">
                            <select name="responsable" required>
                                @foreach($guardias as $g)
                                    <option value="{{ $g }}" @selected((auth()->user()->name ?? '') === $g)>{{ $g }}</option>
                                @endforeach
                                @if(!$guardias->contains(auth()->user()->name ?? ''))
                                    <option value="{{ auth()->user()->name ?? 'Guardia activo' }}" selected>{{ auth()->user()->name ?? 'Guardia activo' }}</option>
                                @endif
                            </select>
                        </div>
                    </div>

                    <div>
                        <label>Vehículo relacionado (opcional)</label>
                        <div class="mt-1.5">
                            <select name="vehiculo_placa">
                                <option value="">Sin vehículo relacionado</option>
                                @foreach($vehiculosDentro as $v)
                                    <option value="{{ $v->placa }}">{{ $v->placa }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label>Observaciones adicionales</label>
                        <div class="mt-1.5">
                            <textarea name="observaciones_adicionales" rows="2" placeholder="Información complementaria o acciones realizadas…">{{ old('observaciones_adicionales') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end gap-3">
                    <button type="button" @click="showForm = false" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Guardar novedad
                    </button>
                </div>
            </form>
        </x-guardia::card>

        <!-- Filtros -->
        <x-guardia::card class="mb-5 p-4">
            <form method="GET" action="{{ route('guardia.novedades') }}" class="grid gap-3 sm:grid-cols-4">
                <input
                    type="date"
                    name="fecha"
                    value="{{ $filtros['fecha'] ?? '' }}"
                    aria-label="Filtrar novedades por fecha"
                >
                <select name="tipo" onchange="this.form.submit()">
                    @foreach(['Todos', 'Observación', 'Incidente', 'Situación relevante'] as $t)
                        <option value="{{ $t }}" @selected(($filtros['tipo'] ?? 'Todos') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <select name="responsable" onchange="this.form.submit()">
                    <option value="Todos">Todos</option>
                    @foreach($guardias as $g)
                        <option value="{{ $g }}" @selected(($filtros['responsable'] ?? 'Todos') === $g)>{{ $g }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary justify-center">Filtrar</button>
            </form>
        </x-guardia::card>

        <!-- Tarjetas de Novedades -->
        <div class="grid gap-4">
            @forelse($novedades as $n)
                @php
                    $fechaTexto = $n->fecha_registro->locale('es')->isoFormat('DD MMM YYYY');
                    $horaTexto = $n->fecha_registro->format('H:i');
                    $payload = [
                        'tipo' => $n->tipo,
                        'fecha_hora' => "{$fechaTexto} · {$horaTexto}",
                        'responsable' => $n->responsable,
                        'vehiculo' => $n->vehiculo_placa ?: 'No relacionado',
                        'descripcion' => $n->descripcion,
                        'extra' => $n->observaciones_adicionales,
                    ];
                @endphp
                <x-guardia::card class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $n->tipo === 'Incidente' ? 'bg-red-100 text-red-600' : 'bg-[#fff5c5] text-[#907100]' }}">
                        @if($n->tipo === 'Incidente')
                            <svg class="h-[21px] w-[21px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
                            </svg>
                        @endif
                    </span>

                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-[#26262b]">{{ $n->tipo }}</h3>
                            <x-guardia::badge :tone="$n->tipo === 'Incidente' ? 'red' : 'gold'">
                                {{ $fechaTexto }} · {{ $horaTexto }}
                            </x-guardia::badge>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-[#55555e]">{{ $n->descripcion }}</p>
                        <p class="mt-3 text-xs text-[#8c8c94]">
                            Registrado por <strong>{{ $n->responsable }}</strong>
                            @if($n->vehiculo_placa)
                                · Vehículo <strong>{{ $n->vehiculo_placa }}</strong>
                            @endif
                        </p>
                    </div>

                    <button type="button" @click="detailItem = @js($payload)" class="table-action shrink-0">
                        <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        Detalle
                    </button>
                </x-guardia::card>
            @empty
                <x-guardia::card class="py-12 text-center text-sm text-[#6c6c75]">
                    No hay novedades registradas con los filtros seleccionados.
                </x-guardia::card>
            @endforelse
        </div>

        <!-- Modal Detalle Novedad -->
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="detailItem = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Información registrada</p>
                        <h2 class="mt-1 text-lg font-bold" x-text="'Novedad · ' + (detailItem?.tipo || '')"></h2>
                    </div>
                    <button type="button" @click="detailItem = null" class="text-white/60 hover:text-white">
                        <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="space-y-5 p-6" x-if="detailItem">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Fecha y hora</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.fecha_hora"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Responsable</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.responsable"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Tipo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Vehículo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.vehiculo"></p>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-bold">Descripción detallada</p>
                        <p class="mt-2 text-sm leading-6 text-[#55555e]" x-text="detailItem.descripcion"></p>
                    </div>
                    <div x-show="detailItem.extra" class="rounded-lg bg-[#f6f4f4] p-4 text-sm text-[#6c6c75]" x-text="detailItem.extra"></div>
                </div>
            </div>
        </div>
    </div>
</x-guardia::layout>
