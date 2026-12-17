<x-guardia::layout title="Panel principal">
    <x-guardia::page-title
        eyebrow="Resumen operativo"
        title="Panel principal"
        description="Control general de accesos y ocupación del garaje."
    >
        <x-slot:action>
            @if(auth()->user()?->puedeRegistrarIngresosGuardia())
                <a href="{{ route('guardia.control') }}" class="btn-primary">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Ingresos y salidas
                </a>
            @else
                <a href="{{ route('guardia.turnos', ['tab' => 'informes']) }}" class="btn-primary">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Ver informes
                </a>
            @endif
        </x-slot:action>
    </x-guardia::page-title>

    @if($resumen['vehiculos_dentro'] >= $resumen['capacidad'])
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-700">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            Capacidad completa. Los nuevos ingresos están bloqueados.
        </div>
    @endif

    @php
        $dif = $resumen['diferencia_ayer'];
        $detalleIngresos = $dif === 0
            ? 'Igual que ayer'
            : ($dif > 0 ? "{$dif} más que ayer" : abs($dif) . ' menos que ayer');
        $occ = $resumen['ocupacion_pct'];
        $occTone = $occ > 80 ? 'red' : ($occ > 60 ? 'gold' : 'green');
        $occLabel = $occ < 60 ? 'Disponibilidad alta' : ($occ < 80 ? 'Ocupación media' : 'Ocupación alta');
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        <x-guardia::metric
            label="Vehículos dentro"
            :value="$resumen['vehiculos_dentro']"
            :detail="$occ . '% de ocupación'"
            color="pink"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 12l2-5h8l2 5M5 17a1 1 0 01-1-1v-3a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1M7 17v2m10-2v2" />
            </svg>
        </x-guardia::metric>

        <x-guardia::metric
            label="Espacios disponibles"
            :value="$resumen['disponibles']"
            :detail="'de ' . $resumen['capacidad'] . ' espacios'"
            color="gold"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 16V8h3a2.5 2.5 0 010 5h-3" />
            </svg>
        </x-guardia::metric>

        <x-guardia::metric
            label="Ingresos de hoy"
            :value="$resumen['ingresos_hoy']"
            :detail="$detalleIngresos"
            color="dark"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 7L7 17M17 17H7V7" />
            </svg>
        </x-guardia::metric>

        <x-guardia::metric
            label="Salidas de hoy"
            :value="$resumen['salidas_hoy']"
            detail="Flujo normal"
            color="gray"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10" />
            </svg>
        </x-guardia::metric>

        <x-guardia::metric
            label="Capacidad total"
            :value="$resumen['capacidad']"
            detail="Sin espacios individuales"
            color="dark"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 16V8h3a2.5 2.5 0 010 5h-3" />
            </svg>
        </x-guardia::metric>

        <x-guardia::metric
            label="Ocupación"
            :value="$occ"
            detail="Porcentaje actual"
            color="pink"
            suffix="%"
        >
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M9 17V9m4 8V5m4 12v-4" />
            </svg>
        </x-guardia::metric>
    </div>

    <x-guardia::card class="mt-5 overflow-hidden">
        <div class="flex flex-col gap-5 p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-[#26262b]">Ocupación del garaje</h2>
                    <p class="mt-1 text-xs text-[#6c6c75]">Capacidad general en tiempo real</p>
                </div>
                <x-guardia::badge :tone="$occTone">{{ $occLabel }}</x-guardia::badge>
            </div>
            <div>
                <div class="mb-2 flex items-end justify-between">
                    <p class="text-sm text-[#6c6c75]">
                        <strong class="text-2xl text-[#26262b]">{{ $resumen['vehiculos_dentro'] }}</strong> / {{ $resumen['capacidad'] }} vehículos
                    </p>
                    <p class="text-sm font-bold text-[#e30262]">{{ $occ }}%</p>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-[#e9e6e7]">
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-[#b5014d] to-[#e30262] transition-all duration-500"
                        style="width: {{ $occ }}%"
                    ></div>
                </div>
                <div class="mt-2 flex justify-between text-[10px] text-[#8c8c94]">
                    <span>Vacío</span>
                    <span>Capacidad máxima: {{ $resumen['capacidad'] }}</span>
                </div>
            </div>
        </div>
    </x-guardia::card>

    <div class="mt-5 grid gap-5 xl:grid-cols-[1.55fr_1fr]">
        <x-guardia::card class="overflow-hidden">
            <x-guardia::section-header title="Últimos movimientos" subtitle="Ingresos y salidas recientes">
                <x-slot:action>
                    <a href="{{ route('guardia.historial') }}" class="text-link">
                        Ver historial
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7l7 7-7 7" />
                        </svg>
                    </a>
                </x-slot:action>
            </x-guardia::section-header>
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Movimiento</th>
                            <th>Placa</th>
                            <th>Conductor</th>
                            <th>Categoría</th>
                            <th>Hora</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($resumen['ultimos_movimientos'] as $m)
                            <tr>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $m['movimiento'] === 'Ingreso' ? 'text-emerald-600' : 'text-[#e30262]' }}">
                                        @if($m['movimiento'] === 'Ingreso')
                                            <svg class="h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 7L7 17M17 17H7V7" />
                                            </svg>
                                        @else
                                            <svg class="h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10" />
                                            </svg>
                                        @endif
                                        {{ $m['movimiento'] }}
                                    </span>
                                </td>
                                <td class="font-semibold">{{ $m['placa'] }}</td>
                                <td>{{ $m['conductor'] }}</td>
                                <td><x-guardia::badge>{{ $m['categoria'] }}</x-guardia::badge></td>
                                <td class="font-semibold">{{ $m['hora'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-[#6c6c75]">
                                    Aún no hay movimientos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-guardia::card>

        <x-guardia::card>
            <x-guardia::section-header title="Novedades recientes" subtitle="Registro de la guardia">
                <x-slot:action>
                    <a href="{{ route('guardia.novedades') }}" class="text-link">
                        Ver todas
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7l7 7-7 7" />
                        </svg>
                    </a>
                </x-slot:action>
            </x-guardia::section-header>
            <div class="divide-y divide-[#ece9ea] px-5">
                @forelse($resumen['novedades_recientes'] as $notice)
                    <div class="flex gap-3 py-4">
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $notice->tipo === 'Incidente' ? 'bg-red-100 text-red-600' : 'bg-[#fff5c5] text-[#9a7900]' }}">
                            @if($notice->tipo === 'Incidente')
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                </svg>
                            @else
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
                                </svg>
                            @endif
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-xs font-bold">{{ $notice->tipo }}</p>
                                <span class="text-[10px] text-[#8c8c94]">{{ $notice->fecha_registro->format('H:i') }}</span>
                            </div>
                            <p class="mt-1 text-xs leading-5 text-[#6c6c75]">{{ $notice->descripcion }}</p>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-sm text-[#6c6c75]">Sin novedades registradas.</div>
                @endforelse
            </div>
        </x-guardia::card>
    </div>
</x-guardia::layout>
