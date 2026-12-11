<x-guardia::layout title="Ingresos y salidas">
    @php
        $capacidadCompleta = $ocupados >= $capacidad;
        $fechaHoy = now()->locale('es')->isoFormat('DD MMM YYYY');
        $enHorario = auth()->user()?->enHorarioGuardia() ?? true;
        $todosDestinos = \App\Modules\Guardia\Support\GuardiaCatalogos::todosLosDestinos();
        $oldDestinoVal = (string) old('destino', '');
        $oldDestOpt = in_array($oldDestinoVal, $todosDestinos, true)
            ? $oldDestinoVal
            : ($oldDestinoVal !== '' ? 'Otro' : '');
        $oldDestCustom = $oldDestOpt === 'Otro' ? $oldDestinoVal : '';
    @endphp

    <div x-data="{
        activeTab: @js($tab),
        exitItem: null,
        detailItem: null
    }">
        <x-guardia::page-title
            eyebrow="Control operativo"
            title="Ingresos y salidas"
            description="Registre ingresos rápidos y marque salidas al instante desde cualquier dispositivo."
        >
            <x-slot:action>
                <div class="flex flex-wrap items-center gap-2">
                    <x-guardia::badge tone="pink">{{ $ocupados }} / {{ $capacidad }} vehículos</x-guardia::badge>
                    <x-guardia::badge tone="gold">{{ $enSitioTotal }} en sitio</x-guardia::badge>
                </div>
            </x-slot:action>
        </x-guardia::page-title>

        <!-- Pestañas unificadas estilo SIRECOE -->
        <div class="mb-6 grid grid-cols-2 rounded-xl border border-[#dedbdd] bg-white p-1 sm:inline-grid sm:w-auto guardia-card">
            <button
                type="button"
                @click="activeTab = 'ingreso'"
                class="rounded-lg px-4 py-2.5 text-xs font-bold transition text-center"
                :class="activeTab === 'ingreso' ? 'bg-[#e30262] text-white shadow-sm' : 'text-[#6c6c75]'"
            >
                Registrar ingreso
            </button>
            <button
                type="button"
                @click="activeTab = 'salidas'"
                class="rounded-lg px-4 py-2.5 text-xs font-bold transition text-center"
                :class="activeTab === 'salidas' ? 'bg-[#e30262] text-white shadow-sm' : 'text-[#6c6c75]'"
            >
                Salidas ({{ $enSitioTotal }} en sitio)
            </button>
        </div>

        <!-- TAB 1: REGISTRAR INGRESO -->
        <div x-show="activeTab === 'ingreso'" x-cloak>
            <form
                method="POST"
                action="{{ route('guardia.ingreso.store') }}"
                x-data="controlIngresoApp({
                    buscarPersonaUrl: '{{ route('guardia.api.buscarPersona') }}',
                    buscarPlacaUrl: '{{ route('guardia.api.buscarPlaca') }}',
                    capacidadCompleta: @js($capacidadCompleta),
                    oldWithVehicle: @js(filter_var(old('con_vehiculo', true), FILTER_VALIDATE_BOOLEAN)),
                    oldPlate: @js(old('placa', '')),
                    oldDriver: @js(old('conductor', '')),
                    oldGrado: @js(old('grado', 'Civil')),
                    oldPhone: @js(old('telefono', '')),
                    oldDestOpt: @js($oldDestOpt),
                    oldDestCustom: @js($oldDestCustom),
                    oldType: @js(old('tipo_vehiculo', 'Automóvil')),
                    oldCategory: @js(old('categoria', 'Socio')),
                    oldCarnetCi: @js(old('carnet_ci', '')),
                    oldPersonaId: @js(old('persona_id', '')),
                    oldObs: @js(old('observaciones', '')),
                })"
                @submit="validarEnvio($event)"
                class="grid items-start gap-5 xl:grid-cols-[1fr_360px]"
            >
                @csrf
                <input type="hidden" name="persona_id" :value="personaId">
                <input type="hidden" name="carnet_ci" :value="carnetCi">
                <input type="hidden" name="con_vehiculo" :value="withVehicle ? 1 : 0">
                <input type="hidden" name="destino" :value="resolvedDestination()">

                <div class="space-y-5">
                    <!-- Paso 1: Datos de la persona / conductor -->
                    <x-guardia::card class="p-4 sm:p-6">
                        <x-guardia::step-title
                            number="1"
                            title="Identificación de la persona o conductor"
                            subtitle="Completa los datos. La fecha y hora se guardan automáticamente."
                        />

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label>Categoría *</label>
                                <div class="mt-1.5">
                                    <select name="categoria" x-model="category" @change="onCategoryChange()" required>
                                        @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::CATEGORIAS as $cat)
                                            <option value="{{ $cat }}">{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label>Grado *</label>
                                <div class="mt-1.5">
                                    <select name="grado" x-model="grado">
                                        @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::GRADOS_AGRUPADOS as $grupo => $listaGrados)
                                            <optgroup label="{{ $grupo }}">
                                                @foreach($listaGrados as $nombreGrado)
                                                    <option value="{{ $nombreGrado }}">{{ $nombreGrado }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                        <option value="Civil">Civil</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Búsqueda rápida en BD (opcional para Socio / Beneficiario / Particular) -->
                        <div x-show="hasDatabaseSearch()" x-cloak class="mt-4 rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-3.5 guardia-card">
                            <div class="flex items-center justify-between gap-2">
                                <label for="ctrl-search-person" class="text-xs">Buscar en padrón COE (opcional)</label>
                                <span x-show="selectedPerson !== null" x-cloak class="text-[11px] font-bold text-emerald-600">
                                    ✓ Vinculado (C.I. <span x-text="carnetCi || 'S/CI'"></span>)
                                </span>
                            </div>
                            <div class="mt-1.5 flex gap-2">
                                <div class="input-icon min-w-0 flex-1">
                                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <circle cx="11" cy="11" r="8" />
                                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                                    </svg>
                                    <input
                                        id="ctrl-search-person"
                                        type="text"
                                        class="min-h-10 text-sm"
                                        x-model="personQuery"
                                        @input="personResults = null"
                                        @keydown.enter.prevent="buscarPersona()"
                                        placeholder="Buscar por nombre o C.I. (o escribe abajo directo)"
                                    >
                                </div>
                                <button type="button" @click="buscarPersona()" :disabled="buscandoPersona" class="btn-secondary min-h-10 shrink-0 text-xs">
                                    <span x-text="buscandoPersona ? '...' : 'Buscar'"></span>
                                </button>
                            </div>

                            <div x-show="personResults !== null" x-cloak class="mt-2.5 space-y-1.5" aria-live="polite">
                                <template x-for="match in (personResults || [])" :key="match.persona_id + '-' + match.modo">
                                    <button
                                        type="button"
                                        @click="seleccionarPersona(match)"
                                        class="flex w-full flex-wrap items-center justify-between gap-2 rounded-lg border border-[#dedbdd] bg-white px-3 py-2 text-left text-xs transition hover:border-[#e30262] guardia-card"
                                    >
                                        <div>
                                            <strong x-text="match.nombre"></strong>
                                            <span class="block text-[11px] text-[#6c6c75]" x-text="match.detalle"></span>
                                        </div>
                                        <span class="font-semibold text-[#e30262]" x-text="'C.I. ' + match.ci"></span>
                                    </button>
                                </template>
                                <p x-show="personResults && personResults.length === 0" class="text-xs text-[#6c6c75]">
                                    Sin coincidencias en BD. Puedes escribir el nombre completo manualmente abajo.
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label>Nombre completo *</label>
                                <div class="mt-1.5">
                                    <input
                                        type="text"
                                        name="conductor"
                                        required
                                        x-model="driver"
                                        @input="if (!driver.trim()) { selectedPerson = null; personaId = ''; carnetCi = ''; }"
                                        :class="{ '!border-red-500': attempted && !driver.trim() }"
                                        placeholder="Nombre y apellidos"
                                    >
                                </div>
                            </div>
                            <div>
                                <label>Celular / Nro. del conductor (opcional)</label>
                                <div class="mt-1.5">
                                    <input
                                        type="tel"
                                        name="telefono"
                                        x-model="phone"
                                        placeholder="7XXXXXXX"
                                    >
                                </div>
                            </div>
                        </div>
                    </x-guardia::card>

                    <!-- Paso 2: Vehículo y Lugar de ingreso -->
                    <x-guardia::card class="p-4 sm:p-6">
                        <x-guardia::step-title
                            number="2"
                            title="Vehículo y lugar de ingreso"
                            subtitle="Placa opcional; seleccione vehículo o ingreso peatonal"
                        />

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="cambiarModalidadVehiculo(true)"
                                class="choice-card min-h-11"
                                :class="{ 'active': withVehicle }"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 12l2-5h8l2 5M5 17a1 1 0 01-1-1v-3a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1M7 17v2m10-2v2" />
                                </svg>
                                <span>
                                    <strong>Con vehículo</strong>
                                    <small>Garaje COE</small>
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="cambiarModalidadVehiculo(false)"
                                class="choice-card min-h-11"
                                :class="{ 'active': !withVehicle }"
                            >
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>
                                    <strong>Sin vehículo</strong>
                                    <small>Peatonal</small>
                                </span>
                            </button>
                        </div>

                        <div x-show="withVehicle && personVehicles.length > 0" x-cloak class="mt-4 rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-3 guardia-card">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#26262b]">Vehículos guardados de esta persona</span>
                                <button type="button" @click="usarOtroVehiculo()" class="text-[11px] font-bold text-[#e30262] hover:underline">
                                    Cambiar / usar otro vehículo
                                </button>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="veh in personVehicles" :key="veh.placa">
                                    <button
                                        type="button"
                                        @click="plate = veh.placa; type = veh.tipo || type"
                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                                        :class="plate.toUpperCase() === veh.placa.toUpperCase() ? 'border-[#e30262] bg-[#fde8f1] text-[#b5014d]' : 'border-[#dedbdd] bg-white text-[#26262b] hover:border-[#e30262]'"
                                    >
                                        <span x-text="veh.placa"></span>
                                        <span class="text-[10px] opacity-75" x-text="'· ' + (veh.tipo || 'Vehículo')"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <template x-if="withVehicle">
                                <div>
                                    <label>Placa del vehículo (opcional)</label>
                                    <div class="mt-1.5 flex gap-2">
                                        <input
                                            type="text"
                                            name="placa"
                                            x-ref="plateInput"
                                            x-model="plate"
                                            @input="plate = plate.toUpperCase(); placaMensaje = ''"
                                            @blur="if (plate.trim().length >= 3) buscarPorPlaca()"
                                            @keydown.enter.prevent="buscarPorPlaca()"
                                            class="uppercase"
                                            placeholder="1234ABC"
                                        >
                                        <button type="button" @click="buscarPorPlaca()" class="btn-secondary shrink-0 !px-3" title="Autocompletar si está registrada">
                                            Verificar
                                        </button>
                                    </div>
                                    <p x-show="placaMensaje !== ''" x-cloak class="mt-1 text-[11px] font-medium text-emerald-700" x-text="placaMensaje"></p>
                                </div>
                            </template>

                            <template x-if="withVehicle">
                                <div>
                                    <label>Tipo de vehículo</label>
                                    <div class="mt-1.5">
                                        <select name="tipo_vehiculo" x-model="type">
                                            @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::TIPOS_VEHICULO as $tipoVeh)
                                                <option value="{{ $tipoVeh }}">{{ $tipoVeh }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!withVehicle">
                                <input type="hidden" name="tipo_vehiculo" value="Peatonal">
                            </template>

                            <div class="sm:col-span-2 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label>Lugar de ingreso *</label>
                                    <div class="mt-1.5">
                                        <select x-model="destinationOption" required>
                                            <option value="" disabled>Selecciona el lugar...</option>
                                            @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::DESTINOS_AGRUPADOS as $grupo => $lugares)
                                                <optgroup label="{{ $grupo }}">
                                                    @foreach($lugares as $lugar)
                                                        <option value="{{ $lugar }}">{{ $lugar }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                            <option value="Otro">Otro (especificar)</option>
                                        </select>
                                    </div>
                                </div>

                                <div x-show="destinationOption === 'Otro'" x-cloak>
                                    <label>Especifique otro lugar *</label>
                                    <div class="mt-1.5">
                                        <input
                                            type="text"
                                            x-model="customDestination"
                                            :required="destinationOption === 'Otro'"
                                            placeholder="Ej.: Evento especial, mantenimiento..."
                                        >
                                    </div>
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label>Detalle (opcional)</label>
                                <div class="mt-1.5">
                                    <input
                                        type="text"
                                        name="observaciones"
                                        x-model="observations"
                                        placeholder="Ej.: evento, reunión, invitado..."
                                    >
                                </div>
                            </div>
                        </div>
                    </x-guardia::card>
                </div>

                <!-- Resumen / Confirmar -->
                <x-guardia::card class="p-5 xl:sticky xl:top-[94px]">
                    <h3 class="font-bold text-[#26262b]">Resumen del ingreso</h3>
                    <div class="my-4 space-y-2.5 border-y border-[#ece9ea] py-4">
                        <x-guardia::summary-line label="Fecha" :value="$fechaHoy" />
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Hora</p>
                            <p class="mt-0.5 text-sm font-semibold text-[#26262b]" x-text="nowTime + ' (automática)'"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Grado / Persona</p>
                            <p class="mt-0.5 text-sm font-semibold text-[#26262b]" x-text="(grado || 'Civil') + ' · ' + (driver || 'Pendiente')"></p>
                        </div>
                        <div x-show="phone.trim() !== ''" x-cloak>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Celular</p>
                            <p class="mt-0.5 text-sm font-semibold text-[#26262b]" x-text="phone.trim()"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Vehículo / Placa</p>
                            <p class="mt-0.5 text-sm font-semibold text-[#26262b]" x-text="withVehicle ? (type + ' · ' + (plate.trim() || 'Sin placa')) : 'Peatonal (Sin vehículo)'"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Categoría / Lugar</p>
                            <p class="mt-0.5 text-sm font-semibold text-[#26262b]" x-text="category + ' · ' + (resolvedDestination() || 'Pendiente')"></p>
                        </div>
                    </div>

                    @if($capacidadCompleta)
                        <div x-show="withVehicle" class="mb-4 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-700">
                            Capacidad vehicular máxima alcanzada. Puedes registrar ingresos sin vehículo.
                        </div>
                    @endif

                    <button
                        type="submit"
                        :disabled="!@js($enHorario) || (withVehicle && capacidadCompleta)"
                        class="btn-primary w-full justify-center py-3 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ $enHorario ? 'Registrar ingreso' : 'Solo lectura fuera de turno' }}
                    </button>
                </x-guardia::card>
            </form>
        </div>

        <!-- TAB 2: PANEL EN SITIO Y SALIDAS -->
        <div x-show="activeTab === 'salidas'" x-cloak>
            <x-guardia::card class="overflow-hidden">
                <div class="border-b border-[#ece9ea] p-4 sm:p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-[#6c6c75]">
                            En sitio ahora: <strong class="text-[#26262b]">{{ $enSitioTotal }}</strong> ·
                            <strong class="text-[#26262b]">{{ $movimientosPanel->count() }}</strong> registro(s)
                            @if($q === '') el {{ $dia }} @endif
                        </p>
                        <p class="text-[11px] text-[#8c8c94]">
                            Al buscar se muestran todos los días. Toca «Salida» para registrar la salida al instante.
                        </p>
                    </div>

                    <form method="GET" action="{{ route('guardia.control') }}" class="grid gap-3 md:grid-cols-[1fr_180px_auto]">
                        <input type="hidden" name="tab" value="salidas">
                        <div>
                            <label class="mb-1">Buscar por placa o nombre</label>
                            <div class="input-icon">
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8" />
                                    <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                                </svg>
                                <input
                                    type="text"
                                    name="q"
                                    value="{{ $q }}"
                                    placeholder="Ej.: 3667 o José"
                                >
                            </div>
                        </div>
                        <div>
                            <label class="mb-1">Día</label>
                            <input type="date" name="dia" value="{{ $dia }}" onchange="this.form.submit()">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="btn-secondary w-full justify-center">Buscar</button>
                        </div>
                    </form>

                    <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap">
                        <a href="{{ route('guardia.exportar.excel', ['dia' => $dia, 'q' => $q]) }}" class="btn-primary justify-center">
                            Descargar Excel
                        </a>
                        <a href="{{ route('guardia.exportar.pdf', ['dia' => $dia, 'q' => $q]) }}" class="inline-flex items-center justify-center gap-2 rounded-[9px] bg-[#fcc803] px-4 py-2.5 text-[13px] font-bold text-[#19191e] transition hover:brightness-95">
                            Descargar PDF
                        </a>
                    </div>
                </div>

                <!-- Vista Móvil (Tarjetas rápidas para celular) -->
                <div class="divide-y divide-[#ece9ea] md:hidden">
                    @forelse($movimientosPanel as $m)
                        @php
                            $payload = [
                                'id' => $m->id,
                                'placa' => $m->placa_display,
                                'conductor' => $m->conductor,
                                'grado' => $m->grado ?? 'Civil',
                                'categoria' => $m->categoria,
                                'tipo' => $m->tipo_vehiculo,
                                'destino' => $m->destino,
                                'telefono' => $m->telefono ?: 'No registrado',
                                'ingreso_hora' => $m->fecha_ingreso->format('H:i'),
                                'ingreso_fecha' => $m->fecha_ingreso->locale('es')->isoFormat('DD MMM YYYY'),
                                'salida_texto' => $m->fecha_salida ? $m->fecha_salida->locale('es')->isoFormat('DD MMM YYYY') . ' · ' . $m->fecha_salida->format('H:i') : 'En sitio',
                                'permanencia' => $m->permanencia_actual,
                                'observaciones' => $m->observaciones,
                                'exit_url' => route('guardia.salida.confirmar', $m->id),
                            ];
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm text-[#26262b]">{{ $m->placa_display }}</span>
                                        <x-guardia::badge :tone="$m->estado === 'DENTRO' ? 'green' : 'neutral'">
                                            {{ $m->estado === 'DENTRO' ? 'En sitio' : 'Salió ' . ($m->fecha_salida?->format('H:i') ?? '') }}
                                        </x-guardia::badge>
                                    </div>
                                    <p class="mt-1 text-sm font-semibold text-[#26262b]">
                                        {{ ($m->grado && $m->grado !== 'Civil') ? $m->grado . ' ' : '' }}{{ $m->conductor }}
                                    </p>
                                    <p class="text-xs text-[#6c6c75]">
                                        {{ $m->categoria }} · {{ $m->tipo_vehiculo }} · {{ $m->destino }}
                                    </p>
                                </div>
                                <span class="text-xs font-semibold text-[#8c8c94]">{{ $m->fecha_ingreso->format('H:i') }}</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="detailItem = @js($payload)" class="table-action flex-1 justify-center py-2">
                                    Detalle
                                </button>
                                @if($m->estado === 'DENTRO' && $enHorario)
                                    <button type="button" @click="exitItem = @js($payload)" class="btn-primary flex-1 justify-center !py-2 !text-xs">
                                        Salida
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-sm text-[#6c6c75]">
                            No hay registros para el {{ $dia }}.
                        </div>
                    @endforelse
                </div>

                <!-- Vista Escritorio (Tabla) -->
                <div class="hidden overflow-x-auto md:block">
                    <table>
                        <thead>
                            <tr>
                                <th>Placa / Modalidad</th>
                                <th>Persona / Conductor</th>
                                <th>Categoría</th>
                                <th>Vehículo</th>
                                <th>Lugar de ingreso</th>
                                <th>Ingreso / Salida</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movimientosPanel as $m)
                                @php
                                    $payload = [
                                        'id' => $m->id,
                                        'placa' => $m->placa_display,
                                        'conductor' => $m->conductor,
                                        'grado' => $m->grado ?? 'Civil',
                                        'categoria' => $m->categoria,
                                        'tipo' => $m->tipo_vehiculo,
                                        'destino' => $m->destino,
                                        'telefono' => $m->telefono ?: 'No registrado',
                                        'ingreso_hora' => $m->fecha_ingreso->format('H:i'),
                                        'ingreso_fecha' => $m->fecha_ingreso->locale('es')->isoFormat('DD MMM YYYY'),
                                        'salida_texto' => $m->fecha_salida ? $m->fecha_salida->locale('es')->isoFormat('DD MMM YYYY') . ' · ' . $m->fecha_salida->format('H:i') : 'En sitio',
                                        'permanencia' => $m->permanencia_actual,
                                        'observaciones' => $m->observaciones,
                                        'exit_url' => route('guardia.salida.confirmar', $m->id),
                                    ];
                                @endphp
                                <tr>
                                    <td class="font-bold">{{ $m->placa_display }}</td>
                                    <td>
                                        <span class="font-semibold">{{ $m->conductor }}</span>
                                        <small>{{ $m->grado ?? 'Civil' }}{{ $m->telefono ? ' · ' . $m->telefono : '' }}</small>
                                    </td>
                                    <td><x-guardia::badge tone="pink">{{ $m->categoria }}</x-guardia::badge></td>
                                    <td>{{ $m->tipo_vehiculo }}</td>
                                    <td>{{ $m->destino }}</td>
                                    <td>
                                        <div class="font-semibold text-emerald-600">{{ $m->fecha_ingreso->format('H:i') }}</div>
                                        <small>{{ $m->fecha_salida ? 'Salió ' . $m->fecha_salida->format('H:i') : $m->permanencia_actual }}</small>
                                    </td>
                                    <td>
                                        <x-guardia::badge :tone="$m->estado === 'DENTRO' ? 'green' : 'neutral'">
                                            {{ $m->estado === 'DENTRO' ? 'En sitio' : 'Cerrado' }}
                                        </x-guardia::badge>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <button type="button" @click="detailItem = @js($payload)" class="table-action">Detalle</button>
                                            @if($m->estado === 'DENTRO' && $enHorario)
                                                <button type="button" @click="exitItem = @js($payload)" class="btn-primary !px-3 !py-1.5 !text-[11px]">
                                                    Salida
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-sm text-[#6c6c75]">
                                        No hay registros para el {{ $dia }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-guardia::card>
        </div>

        <!-- Modal Detalle -->
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="guardia-modal-surface my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="detailItem = null">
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
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Persona / Conductor</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.conductor"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Grado</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.grado"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Celular</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.telefono"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Placa / Vehículo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.placa + ' · ' + detailItem.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Categoría</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.categoria"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Lugar de ingreso</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.destino"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Ingreso</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.ingreso_fecha + ' · ' + detailItem.ingreso_hora"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Salida / Permanencia</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="detailItem.salida_texto + ' (' + detailItem.permanencia + ')'"></p>
                        </div>
                    </div>
                    <div x-show="detailItem.observaciones" class="mt-5 rounded-lg bg-[#f6f4f4] p-3 text-xs text-[#6c6c75]" x-text="detailItem.observaciones"></div>
                </div>
            </div>
        </div>

        <!-- Modal Confirmar Salida -->
        <div x-show="exitItem !== null" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-black/60 p-4">
            <div class="guardia-modal-surface w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="exitItem = null">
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
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Lugar</p>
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
                        <button type="submit" class="btn-primary flex-1 justify-center">Confirmar salida</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function controlIngresoApp(config) {
            return {
                withVehicle: config.oldWithVehicle !== false,
                personQuery: '',
                personResults: null,
                buscandoPersona: false,
                selectedPerson: null,
                personVehicles: [],
                placaMensaje: '',
                plate: config.oldPlate || '',
                driver: config.oldDriver || '',
                grado: config.oldGrado || 'Civil',
                phone: config.oldPhone || '',
                destinationOption: config.oldDestOpt || '',
                customDestination: config.oldDestCustom || '',
                type: config.oldType || 'Automóvil',
                category: config.oldCategory || 'Socio',
                personaId: config.oldPersonaId || '',
                carnetCi: config.oldCarnetCi || '',
                observations: config.oldObs || '',
                attempted: false,
                capacidadCompleta: config.capacidadCompleta,

                hasDatabaseSearch() {
                    return ['Socio', 'Beneficiario', 'Particular'].includes(this.category);
                },

                onCategoryChange() {
                    this.personResults = null;
                    this.selectedPerson = null;
                    this.personVehicles = [];
                    this.personaId = '';
                    this.carnetCi = '';
                },

                usarOtroVehiculo() {
                    this.plate = '';
                    this.placaMensaje = '';
                    this.$nextTick(() => this.$refs.plateInput?.focus());
                },

                cambiarModalidadVehiculo(esVehiculo) {
                    this.withVehicle = esVehiculo;
                    if (!esVehiculo) {
                        this.plate = '';
                    }
                },

                resolvedDestination() {
                    if (this.destinationOption === 'Otro') {
                        return (this.customDestination || '').trim();
                    }
                    return this.destinationOption;
                },

                async buscarPersona() {
                    if (!this.personQuery.trim()) return;
                    this.buscandoPersona = true;
                    try {
                        const modoParam = ['Socio', 'Beneficiario', 'Particular'].includes(this.category)
                            ? `&modo=${encodeURIComponent(this.category)}`
                            : '';
                        const res = await fetch(`${config.buscarPersonaUrl}?q=${encodeURIComponent(this.personQuery.trim())}${modoParam}`);
                        const json = await res.json();
                        this.personResults = json.data || [];
                    } catch {
                        this.personResults = [];
                    } finally {
                        this.buscandoPersona = false;
                    }
                },

                seleccionarPersona(match, preservePlate = false) {
                    this.selectedPerson = match;
                    this.driver = match.nombre;
                    this.grado = match.grado || 'Civil';
                    this.phone = match.telefono || '';
                    this.personaId = match.persona_id || '';
                    this.carnetCi = match.ci || '';
                    if (match.categoria) {
                        this.category = match.categoria;
                    }
                    this.personVehicles = Array.isArray(match.vehiculos) ? match.vehiculos : [];
                    if (!preservePlate && this.personVehicles.length > 0) {
                        this.withVehicle = true;
                        this.plate = this.personVehicles[0].placa || '';
                        this.type = this.personVehicles[0].tipo || this.type;
                        this.placaMensaje = `Vehículo autocompletado (${this.plate}). Puedes cambiarlo si viene en otro.`;
                    }
                    this.personResults = null;
                },

                async buscarPorPlaca() {
                    const placa = this.plate.trim().toUpperCase();
                    if (!placa) return;
                    try {
                        const res = await fetch(`${config.buscarPlacaUrl}?placa=${encodeURIComponent(placa)}`);
                        const data = await res.json();
                        if (!data.vehiculo && !data.sugerencia_persona) {
                            this.placaMensaje = '';
                            return;
                        }
                        if (data.vehiculo) {
                            this.withVehicle = true;
                            this.type = data.vehiculo.tipo || this.type;
                        }
                        if (data.sugerencia_persona) {
                            this.seleccionarPersona(data.sugerencia_persona, true);
                            if (data.vehiculo?.telefono && !this.phone) {
                                this.phone = data.vehiculo.telefono;
                            }
                            this.placaMensaje = `Placa vinculada a ${this.driver}.`;
                        } else if (data.vehiculo) {
                            if (data.vehiculo.propietario_vigente) {
                                this.driver = data.vehiculo.propietario_vigente;
                            }
                            if (data.vehiculo.grado) {
                                this.grado = data.vehiculo.grado;
                            }
                            if (data.vehiculo.telefono) {
                                this.phone = data.vehiculo.telefono;
                            }
                            if (data.categoria_sugerida) {
                                this.category = data.categoria_sugerida;
                            }
                            this.placaMensaje = `Datos cargados para la placa ${placa}.`;
                        }
                    } catch {}
                },

                validarEnvio(event) {
                    this.attempted = true;
                    if (this.withVehicle) {
                        this.plate = this.plate.trim().toUpperCase();
                    }
                    if (!this.driver.trim() || !this.resolvedDestination()) {
                        event.preventDefault();
                    }
                },
            };
        }
    </script>
    @endpush
</x-guardia::layout>
