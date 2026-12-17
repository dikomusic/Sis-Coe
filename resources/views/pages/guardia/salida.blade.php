<x-guardia::layout title="Registrar salida">
    <div x-data="{ exitItem: null }">
        <x-guardia::page-title
            eyebrow="Control de salida"
            title="Registrar salida"
            description="Busque el vehículo que abandona el garaje."
        />

        <x-guardia::card class="mx-auto max-w-4xl overflow-hidden">
            <form method="GET" action="{{ route('guardia.salida') }}" class="bg-[#19191e] p-6 text-white sm:p-8">
                <label class="text-white">Buscar vehículo dentro</label>
                <div class="mt-2 flex gap-2">
                    <div class="input-icon flex-1 rounded-[9px] bg-white text-[#26262b]">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                        </svg>
                        <input
                            type="text"
                            name="q"
                            autofocus
                            value="{{ $query }}"
                            placeholder="Ingrese placa o nombre del conductor…"
                        >
                    </div>
                    <button type="submit" class="btn-primary">Buscar</button>
                </div>
            </form>

            <x-guardia::section-header
                :title="$query !== '' ? 'Resultados de búsqueda' : 'Ingresos recientes'"
                :subtitle="$resultados->count() . ' vehículos mostrados'"
            />

            <div class="divide-y divide-[#ece9ea]">
                @forelse($resultados as $v)
                    @php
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
                            'exit_url' => route('guardia.salida.confirmar', $v->id),
                        ];
                    @endphp
                    <button
                        type="button"
                        @click="exitItem = @js($payload)"
                        class="flex w-full items-center gap-4 p-4 text-left transition hover:bg-[#faf8f8] sm:px-6"
                    >
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#fde8f1] text-[#e30262]">
                            <svg class="h-[21px] w-[21px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 12l2-5h8l2 5M5 17a1 1 0 01-1-1v-3a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1M7 17v2m10-2v2" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-[#26262b]">{{ $v->placa_display }}</p>
                            <p class="truncate text-xs text-[#6c6c75]">{{ $v->conductor }} · {{ $v->destino }}</p>
                        </div>
                        <div class="hidden text-right sm:block">
                            <p class="text-xs font-semibold text-[#26262b]">{{ $v->fecha_ingreso->format('H:i') }}</p>
                            <p class="text-[10px] text-[#8c8c94]">Hora de ingreso</p>
                        </div>
                        <svg class="h-[18px] w-[18px] text-[#adadad]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
                        </svg>
                    </button>
                @empty
                    <div class="py-12 text-center text-sm text-[#6c6c75]">
                        No se encontraron vehículos dentro para registrar salida.
                    </div>
                @endforelse
            </div>
        </x-guardia::card>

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
