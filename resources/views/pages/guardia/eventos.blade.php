<x-guardia::layout title="Cronograma de Eventos COE">
    @php
        $salonesInit = collect($salones)->values()->all();
        $otrasInit = collect($otrasAreas)->values()->all();
    @endphp

    <div x-data="{
        salones: @js($salonesInit),
        otrasAreas: @js($otrasInit),
        agregarSalon() {
            this.salones.push({ nombre: '', estado: 'sin novedad' });
        },
        quitarSalon(idx) {
            if (this.salones.length > 1) this.salones.splice(idx, 1);
        }
    }">
        <x-guardia::page-title
            eyebrow="Secretaría COE"
            title="Cronograma de eventos programados"
            description="Defina la actividad diaria de los salones y áreas del COE para que se cargue automáticamente en el Punto 5 del Reporte de Relevo."
        />

        <div class="grid gap-5 xl:grid-cols-[1fr_340px]">
            <x-guardia::card class="p-4 sm:p-6">
                <form method="GET" action="{{ route('guardia.eventos.index') }}" class="mb-5 flex flex-wrap items-end gap-3 border-b border-[#ece9ea] pb-4">
                    <div>
                        <label>Fecha del cronograma</label>
                        <div class="mt-1.5">
                            <input type="date" name="fecha" value="{{ $fecha }}" onchange="this.form.submit()">
                        </div>
                    </div>
                    <a href="{{ route('guardia.eventos.index', ['fecha' => now()->toDateString()]) }}" class="btn-secondary">Hoy</a>
                    <a href="{{ route('guardia.eventos.index', ['fecha' => now()->addDay()->toDateString()]) }}" class="btn-secondary">Mañana</a>
                    <span class="ml-auto text-xs font-semibold {{ $cronograma ? 'text-emerald-600' : 'text-[#8c8c94]' }}">
                        {{ $cronograma ? '✓ Cronograma guardado para esta fecha' : 'Usando plantilla base (aún sin guardar)' }}
                    </span>
                </form>

                <form method="POST" action="{{ route('guardia.eventos.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="fecha" value="{{ $fecha }}">

                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-[#26262b]">Salones COE</h3>
                            <button type="button" @click="agregarSalon()" class="text-xs font-bold text-[#e30262] hover:underline">+ Añadir salón</button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(salon, idx) in salones" :key="idx">
                                <div class="grid gap-2.5 rounded-xl border border-[#ece9ea] bg-[#faf8f8] p-3 sm:grid-cols-[220px_1fr_auto] sm:items-center guardia-card">
                                    <input
                                        type="text"
                                        :name="`salones[${idx}][nombre]`"
                                        x-model="salon.nombre"
                                        required
                                        placeholder="Nombre del salón"
                                        class="text-sm font-semibold"
                                    >
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input
                                            type="text"
                                            :name="`salones[${idx}][estado]`"
                                            x-model="salon.estado"
                                            required
                                            placeholder="Ej.: sin novedad / con actividad (18:00)"
                                            class="min-w-[180px] flex-1 text-sm"
                                        >
                                        <div class="flex gap-1">
                                            <button type="button" @click="salon.estado = 'sin novedad'" class="rounded-md border border-[#dedbdd] bg-white px-2 py-1 text-[10px] font-semibold text-[#6c6c75] hover:border-[#e30262]">
                                                Sin novedad
                                            </button>
                                            <button type="button" @click="salon.estado = 'con actividad'" class="rounded-md border border-amber-300 bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-800 hover:brightness-95">
                                                Con actividad
                                            </button>
                                        </div>
                                    </div>
                                    <button type="button" @click="quitarSalon(idx)" x-show="salones.length > 1" class="text-xs font-semibold text-red-600 hover:underline sm:px-1">
                                        Quitar
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="border-t border-[#ece9ea] pt-4">
                        <h3 class="mb-3 text-sm font-bold text-[#26262b]">OTRAS AREAS</h3>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <template x-for="(area, aIdx) in otrasAreas" :key="aIdx">
                                <div class="rounded-xl border border-[#ece9ea] bg-[#faf8f8] p-3 guardia-card">
                                    <input
                                        type="text"
                                        :name="`otras_areas[${aIdx}][nombre]`"
                                        x-model="area.nombre"
                                        required
                                        class="mb-2 text-xs font-bold"
                                    >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="text"
                                            :name="`otras_areas[${aIdx}][estado]`"
                                            x-model="area.estado"
                                            required
                                            class="flex-1 text-sm"
                                        >
                                        <button type="button" @click="area.estado = 'abierto'" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700">
                                            abierto
                                        </button>
                                        <button type="button" @click="area.estado = 'cerrado'" class="rounded-md border border-red-200 bg-red-50 px-2 py-1 text-[10px] font-semibold text-red-700">
                                            cerrado
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label>Observaciones para la guardia (opcional)</label>
                        <div class="mt-1.5">
                            <textarea name="observaciones" rows="2" placeholder="Indicaciones adicionales sobre horarios o responsables de eventos...">{{ $observaciones }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary min-h-11 w-full justify-center sm:w-auto">
                            Guardar cronograma del {{ $fecha }}
                        </button>
                    </div>
                </form>
            </x-guardia::card>

            <x-guardia::card class="h-fit p-5">
                <h3 class="text-sm font-bold text-[#26262b]">Cronogramas guardados recientemente</h3>
                <p class="mt-1 text-xs text-[#6c6c75]">Haz clic en una fecha para editar su programación.</p>
                <div class="mt-4 space-y-2">
                    @forelse($cronogramasRecientes as $item)
                        <a
                            href="{{ route('guardia.eventos.index', ['fecha' => $item->fecha->format('Y-m-d')]) }}"
                            class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 text-xs transition {{ $item->fecha->format('Y-m-d') === $fecha ? 'border-[#e30262] bg-[#fde8f1]/50 font-bold text-[#b5014d]' : 'border-[#ece9ea] hover:border-[#e30262]' }}"
                        >
                            <span>{{ $item->fecha->locale('es')->isoFormat('DD MMM YYYY') }}</span>
                            <span class="text-[11px] text-[#8c8c94]">{{ $item->usuario?->name ?? 'Secretaría' }}</span>
                        </a>
                    @empty
                        <p class="py-6 text-center text-xs text-[#8c8c94]">Todavía no hay cronogramas guardados.</p>
                    @endforelse
                </div>
            </x-guardia::card>
        </div>
    </div>
</x-guardia::layout>
