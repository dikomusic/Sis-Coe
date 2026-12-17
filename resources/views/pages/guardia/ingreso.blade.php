<x-guardia::layout title="Registrar ingreso">
    <x-guardia::page-title
        eyebrow="Control de acceso"
        title="Registrar ingreso"
        description="Identifique a la persona o conductor y complete los datos del ingreso."
    />

    @php
        $capacidadCompleta = $ocupados >= $capacidad;
        $fechaHoy = now()->locale('es')->isoFormat('DD MMM YYYY');
        $destinosPredefinidos = ['Piscina', 'Parrillero', 'Salón', 'Hotel'];
        $oldDestinoVal = (string) old('destino', 'Piscina');
        $oldDestOpt = in_array($oldDestinoVal, $destinosPredefinidos, true) ? $oldDestinoVal : ($oldDestinoVal !== '' ? 'Otro' : 'Piscina');
        $oldDestCustom = $oldDestOpt === 'Otro' ? $oldDestinoVal : '';
    @endphp

    <form
        method="POST"
        action="{{ route('guardia.ingreso.store') }}"
        x-data="entryFormApp({
            buscarPersonaUrl: '{{ route('guardia.api.buscarPersona') }}',
            buscarPlacaUrl: '{{ route('guardia.api.buscarPlaca') }}',
            capacidadCompleta: @js($capacidadCompleta),
            oldMode: @js(old('modo_acceso', 'Socio')),
            oldWithVehicle: @js(filter_var(old('con_vehiculo', true), FILTER_VALIDATE_BOOLEAN)),
            oldPlate: @js(old('placa', '')),
            oldDriver: @js(old('conductor', '')),
            oldGrado: @js(old('grado', 'Civil')),
            oldPhone: @js(old('telefono', '')),
            oldDestOpt: @js($oldDestOpt),
            oldDestCustom: @js($oldDestCustom),
            oldType: @js(old('tipo_vehiculo', 'Automóvil')),
            oldCategory: @js(old('categoria', 'Socio activo')),
            oldCarnetCi: @js(old('carnet_ci', '')),
            oldPersonaId: @js(old('persona_id', '')),
            oldObs: @js(old('observaciones', '')),
            oldManualEntry: @js(filter_var(old('manual_entry', false), FILTER_VALIDATE_BOOLEAN)),
        })"
        @submit="validarEnvio($event)"
        class="grid items-start gap-5 xl:grid-cols-[1fr_380px]"
    >
        @csrf
        <input type="hidden" name="modo_acceso" :value="mode">
        <input type="hidden" name="categoria" :value="category">
        <input type="hidden" name="persona_id" :value="personaId">
        <input type="hidden" name="carnet_ci" :value="carnetCi">
        <input type="hidden" name="con_vehiculo" :value="withVehicle ? 1 : 0">
        <input type="hidden" name="manual_entry" :value="manualEntry ? 1 : 0">
        <input type="hidden" name="destino" :value="resolvedDestination()">

        <div class="space-y-5">
            <!-- Paso 1: Identificación de la persona / conductor -->
            <x-guardia::card class="p-5 sm:p-6">
                <x-guardia::step-title
                    number="1"
                    title="Identificación de la persona o conductor"
                    subtitle="Seleccione el tipo de acceso"
                />

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="item in modes" :key="item">
                        <button
                            type="button"
                            @click="cambiarModo(item)"
                            :aria-pressed="mode === item"
                            class="choice-card min-h-11"
                            :class="{ 'active': mode === item }"
                        >
                            <template x-if="item === 'Socio' || item === 'Beneficiario' || item === 'Particular'">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <circle cx="9" cy="12" r="2" />
                                    <path stroke-linecap="round" d="M14 10h4M14 14h4" />
                                </svg>
                            </template>
                            <template x-if="item !== 'Socio' && item !== 'Beneficiario' && item !== 'Particular'">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                </svg>
                            </template>
                            <span>
                                <strong x-text="item"></strong>
                                <small x-text="(item === 'Socio' || item === 'Beneficiario' || item === 'Particular') ? 'Buscar en BD o manual' : 'Identificación manual'"></small>
                            </span>
                            <svg x-show="mode === item" class="ml-auto h-[17px] w-[17px] text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </button>
                    </template>
                </div>

                <!-- Búsqueda en base de datos para Socio / Beneficiario / Particular -->
                <div x-show="hasDatabaseSearch()" class="mt-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="entry-person" class="text-sm">Buscar en la base de datos por apellidos, nombres o C.I.</label>
                        <button
                            type="button"
                            @click="activarIngresoManual()"
                            class="text-xs font-bold text-[#e30262] hover:underline"
                        >
                            <span x-text="manualEntry ? 'Volver a búsqueda' : 'Ingresar manualmente solo el nombre'"></span>
                        </button>
                    </div>

                    <div x-show="!manualEntry" class="mt-1.5">
                        <div class="flex gap-2">
                            <div class="input-icon min-w-0 flex-1">
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8" />
                                    <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                                </svg>
                                <input
                                    id="entry-person"
                                    type="text"
                                    class="min-h-11 text-sm"
                                    x-model="personQuery"
                                    @input="personResults = null"
                                    @keydown.enter.prevent="buscarPersona()"
                                    placeholder="Ej. Mendoza Carlos o 4587210"
                                >
                            </div>
                            <button type="button" @click="buscarPersona()" :disabled="buscandoPersona" class="btn-secondary min-h-11 text-sm">
                                <span x-text="buscandoPersona ? 'Buscando...' : 'Buscar'"></span>
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-[#6c6c75]">
                            Consulta en línea en el padrón de <span x-text="mode === 'Particular' ? 'Particulares registrados' : 'Carnetización COE'"></span>.
                        </p>

                        <div x-show="personResults !== null" x-cloak class="mt-3 space-y-2" aria-live="polite">
                            <template x-for="match in (personResults || [])" :key="match.persona_id + '-' + match.modo">
                                <button
                                    type="button"
                                    @click="seleccionarPersona(match)"
                                    class="flex min-h-11 w-full flex-wrap items-center justify-between gap-2 rounded-lg border border-[#dedbdd] bg-white px-3.5 py-2.5 text-left text-sm transition hover:border-[#e30262] hover:bg-[#fff8fb]"
                                >
                                    <div>
                                        <strong x-text="match.nombre"></strong>
                                        <span class="block text-xs text-[#6c6c75]" x-text="match.detalle"></span>
                                    </div>
                                    <span class="text-xs font-semibold text-[#55555e]" x-text="match.modo + ' · C.I. ' + match.ci"></span>
                                </button>
                            </template>
                            <div x-show="personResults && personResults.length === 0" class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                                <p class="font-semibold">No se encontraron coincidencias en la base de datos.</p>
                                <button type="button" @click="activarIngresoManual(true)" class="mt-2 btn-secondary !py-1.5 !text-xs">
                                    Ingresar manualmente solo el nombre
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Persona seleccionada desde BD -->
                    <div x-show="selectedPerson !== null && !manualEntry" x-cloak class="mt-4 space-y-4">
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <span class="grid h-10 w-10 place-items-center rounded-full bg-emerald-600 text-white">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-bold" x-text="driver"></p>
                                <p class="text-sm text-[#6c6c75]">
                                    C.I. <span x-text="carnetCi || 'S/CI'"></span>
                                    <span x-show="linkedPlate !== ''"> · Sugerido por placa</span>
                                </p>
                            </div>
                            <span class="ml-auto inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700" x-text="mode + ' registrado'"></span>
                        </div>

                        <div>
                            <label for="member-phone" class="mb-1.5 text-sm">Nro. del conductor (opcional)</label>
                            <input
                                id="member-phone"
                                type="tel"
                                :name="(hasDatabaseSearch() && !manualEntry) ? 'telefono' : ''"
                                x-model="phone"
                                class="min-h-11 text-sm"
                                placeholder="Ej. 70123456"
                            >
                        </div>
                    </div>

                    <input type="hidden" :name="(hasDatabaseSearch() && !manualEntry) ? 'conductor' : ''" :value="driver">

                    <!-- Ingreso manual fallback (solo nombre obligatorio, teléfono opcional) -->
                    <div x-show="manualEntry" x-cloak class="mt-4 rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-4 space-y-4">
                        <p class="text-xs font-semibold text-[#55555e]">Registro manual (cuando no figura en base de datos)</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label>Nombre completo *</label>
                                <div class="mt-1.5">
                                    <input
                                        type="text"
                                        :name="(hasDatabaseSearch() && manualEntry) ? 'conductor' : ''"
                                        :required="hasDatabaseSearch() && manualEntry"
                                        x-model="driver"
                                        :class="{ '!border-red-500 !bg-red-50': attempted && !driver.trim() }"
                                        placeholder="Nombre completo de la persona"
                                    >
                                </div>
                            </div>
                            <div>
                                <label>Nro. del conductor (opcional)</label>
                                <div class="mt-1.5">
                                    <input
                                        type="tel"
                                        :name="(hasDatabaseSearch() && manualEntry) ? 'telefono' : ''"
                                        x-model="phone"
                                        placeholder="Ej. 70123456"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <p x-show="attempted && hasDatabaseSearch() && !manualEntry && !selectedPerson" x-cloak class="mt-2 text-xs font-semibold text-red-600">
                        Busque y seleccione una persona de la base de datos o elija ingresar manualmente solo el nombre.
                    </p>
                </div>

                <!-- Identificación manual directa (Visitante externo, Invitado, Personal institucional) -->
                <div x-show="!hasDatabaseSearch()" x-cloak class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label>Nombre completo *</label>
                        <div class="mt-1.5">
                            <input
                                type="text"
                                :name="!hasDatabaseSearch() ? 'conductor' : ''"
                                :required="!hasDatabaseSearch()"
                                x-model="driver"
                                :class="{ '!border-red-500 !bg-red-50': attempted && !driver.trim() }"
                                placeholder="Nombre de la persona o conductor"
                            >
                        </div>
                    </div>
                    <div>
                        <label>Nro. del conductor (opcional)</label>
                        <div class="mt-1.5">
                            <input
                                type="tel"
                                :name="!hasDatabaseSearch() ? 'telefono' : ''"
                                x-model="phone"
                                placeholder="Ej. 70123456"
                            >
                        </div>
                    </div>
                </div>
            </x-guardia::card>

            <!-- Paso 2: Datos del vehículo o ingreso peatonal -->
            <x-guardia::card class="p-5 sm:p-6">
                <x-guardia::step-title
                    number="2"
                    title="Datos del vehículo y destino"
                    subtitle="Indique si ingresa con vehículo o sin vehículo (peatonal)"
                />

                <!-- Selector Con vehículo / Sin vehículo -->
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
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
                            <small>Ingreso vehicular al garaje</small>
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
                            <strong>Sin vehículo (Peatonal)</strong>
                            <small>Persona ingresando a pie</small>
                        </span>
                    </button>
                </div>

                <div x-show="!withVehicle" x-cloak class="mt-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs font-medium text-blue-900">
                    Registro sin vehículo: la persona quedará registrada dentro de las instalaciones sin ocupar espacio vehicular en el garaje.
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <template x-if="withVehicle">
                        <div>
                            <label>Placa *</label>
                            <div class="mt-1.5 flex gap-2">
                                <input
                                    type="text"
                                    name="placa"
                                    required
                                    x-model="plate"
                                    @input="onPlateChange($event.target.value)"
                                    :class="{ '!border-red-500 !bg-red-50': attempted && withVehicle && !plate.trim() }"
                                    class="uppercase"
                                    placeholder="Ej. 5842-KYX"
                                >
                                <button type="button" @click="buscarPorPlaca()" class="btn-secondary shrink-0 !px-3" title="Autocompletar si la placa está registrada">
                                    Verificar
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="withVehicle">
                        <div>
                            <label>Tipo de vehículo *</label>
                            <div class="mt-1.5">
                                <select name="tipo_vehiculo" x-model="type" required>
                                    <option value="Automóvil">Automóvil</option>
                                    <option value="Vagoneta">Vagoneta</option>
                                    <option value="Camioneta">Camioneta</option>
                                    <option value="Motocicleta">Motocicleta</option>
                                    <option value="Institucional">Institucional</option>
                                </select>
                            </div>
                        </div>
                    </template>

                    <template x-if="!withVehicle">
                        <input type="hidden" name="tipo_vehiculo" value="Peatonal">
                    </template>

                    <div>
                        <label>Grado en el COE *</label>
                        <div class="mt-1.5">
                            <select name="grado" x-model="grado">
                                <option value="Civil">Civil</option>
                                @foreach($grados as $g)
                                    <option value="{{ $g->nombre }}">
                                        {{ $g->abreviatura ? "{$g->abreviatura} · {$g->nombre}" : $g->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label>Categoría de acceso *</label>
                        <div class="mt-1.5">
                            <select :value="category" disabled>
                                <option value="Socio activo">Socio activo</option>
                                <option value="Beneficiario">Beneficiario</option>
                                <option value="Invitado">Invitado</option>
                                <option value="Institucional">Institucional</option>
                                <option value="Visitante">Visitante</option>
                                <option value="Particular">Particular</option>
                            </select>
                        </div>
                    </div>

                    <div class="sm:col-span-2 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label>Destino *</label>
                            <div class="mt-1.5">
                                <select x-model="destinationOption" required>
                                    <option value="Piscina">Piscina</option>
                                    <option value="Parrillero">Parrillero</option>
                                    <option value="Salón">Salón</option>
                                    <option value="Hotel">Hotel</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <div x-show="destinationOption === 'Otro'" x-cloak>
                            <label>Especifique otro destino *</label>
                            <div class="mt-1.5">
                                <input
                                    type="text"
                                    x-model="customDestination"
                                    :required="destinationOption === 'Otro'"
                                    :class="{ '!border-red-500 !bg-red-50': attempted && destinationOption === 'Otro' && !customDestination.trim() }"
                                    placeholder="Ej. Administración / Canchas"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label>Observaciones (opcional)</label>
                        <div class="mt-1.5">
                            <textarea
                                name="observaciones"
                                rows="3"
                                x-model="observations"
                                placeholder="Añada información relevante para la guardia"
                            ></textarea>
                        </div>
                    </div>
                </div>
            </x-guardia::card>
        </div>

        <!-- Resumen lateral sticky -->
        <x-guardia::card class="p-5 xl:sticky xl:top-[94px]">
            <h3 class="font-bold text-[#26262b]">Resumen del ingreso</h3>
            <div class="my-5 space-y-3 border-y border-[#ece9ea] py-5">
                <x-guardia::summary-line label="Fecha" :value="$fechaHoy" />
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Hora</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="nowTime + ' (automática)'"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Persona / Conductor</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="driver || 'Pendiente'"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Grado COE</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="grado || 'Civil'"></p>
                </div>
                <div x-show="phone.trim() !== ''" x-cloak>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Teléfono</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="phone.trim()"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Modalidad / Placa</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="withVehicle ? (plate || 'Pendiente') : 'Sin vehículo (Peatonal)'"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Destino</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="resolvedDestination() || 'Pendiente'"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Categoría</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="category || 'Pendiente'"></p>
                </div>
            </div>

            <div class="mb-5 flex gap-2 rounded-lg bg-[#fff8d8] p-3 text-xs leading-5 text-[#6f5900]">
                <svg class="mt-0.5 h-[17px] w-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                La fecha y hora se registran automáticamente al confirmar.
            </div>

            @if($capacidadCompleta)
                <div x-show="withVehicle" class="mb-4 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-700">
                    Capacidad máxima vehicular alcanzada. Puedes registrar ingresos sin vehículo (peatonales).
                </div>
            @endif

            <button
                type="submit"
                :disabled="withVehicle && capacidadCompleta"
                class="btn-primary w-full justify-center"
            >
                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" />
                </svg>
                Confirmar ingreso
            </button>
        </x-guardia::card>
    </form>

    @push('scripts')
    <script>
        function entryFormApp(config) {
            const modeCategory = {
                'Socio': 'Socio activo',
                'Beneficiario': 'Beneficiario',
                'Particular': 'Particular',
                'Visitante externo': 'Visitante',
                'Invitado': 'Invitado',
                'Personal institucional': 'Institucional',
            };

            const plateKey = (v) => String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '');

            return {
                modes: ['Socio', 'Beneficiario', 'Particular', 'Visitante externo', 'Invitado', 'Personal institucional'],
                mode: config.oldMode || 'Socio',
                category: config.oldCategory || 'Socio activo',
                withVehicle: config.oldWithVehicle !== false,
                manualEntry: Boolean(config.oldManualEntry),
                personQuery: '',
                personResults: null,
                buscandoPersona: false,
                selectedPerson: config.oldDriver && !config.oldManualEntry && ['Socio', 'Beneficiario', 'Particular'].includes(config.oldMode)
                    ? { nombre: config.oldDriver, ci: config.oldCarnetCi, persona_id: config.oldPersonaId }
                    : null,
                linkedPlate: '',
                plate: config.oldPlate || '',
                driver: config.oldDriver || '',
                grado: config.oldGrado || 'Civil',
                phone: config.oldPhone || '',
                destinationOption: config.oldDestOpt || 'Piscina',
                customDestination: config.oldDestCustom || '',
                type: config.oldType || 'Automóvil',
                personaId: config.oldPersonaId || '',
                carnetCi: config.oldCarnetCi || '',
                observations: config.oldObs || '',
                attempted: false,
                capacidadCompleta: config.capacidadCompleta,

                hasDatabaseSearch() {
                    return ['Socio', 'Beneficiario', 'Particular'].includes(this.mode);
                },

                resolvedDestination() {
                    if (this.destinationOption === 'Otro') {
                        return (this.customDestination || '').trim();
                    }
                    return this.destinationOption;
                },

                cambiarModo(item) {
                    this.mode = item;
                    this.category = modeCategory[item];
                    this.selectedPerson = null;
                    this.personResults = null;
                    this.manualEntry = false;
                    this.linkedPlate = '';
                    this.driver = '';
                    this.grado = 'Civil';
                    this.phone = '';
                    this.personaId = '';
                    this.carnetCi = '';
                },

                cambiarModalidadVehiculo(esVehiculo) {
                    this.withVehicle = esVehiculo;
                    if (!esVehiculo) {
                        this.plate = '';
                        this.linkedPlate = '';
                    }
                },

                activarIngresoManual(forzarManual = null) {
                    const activar = forzarManual === null ? !this.manualEntry : Boolean(forzarManual);
                    this.manualEntry = activar;
                    if (activar) {
                        this.selectedPerson = null;
                        this.personaId = '';
                        this.carnetCi = '';
                        this.linkedPlate = '';
                        this.driver = '';
                        this.phone = '';
                    } else {
                        this.driver = '';
                        this.phone = '';
                    }
                },

                async buscarPersona() {
                    if (!this.personQuery.trim()) return;
                    this.buscandoPersona = true;
                    try {
                        const url = `${config.buscarPersonaUrl}?q=${encodeURIComponent(this.personQuery.trim())}&modo=${encodeURIComponent(this.mode)}`;
                        const res = await fetch(url);
                        const json = await res.json();
                        this.personResults = json.data || [];
                    } catch {
                        this.personResults = [];
                    } finally {
                        this.buscandoPersona = false;
                    }
                },

                seleccionarPersona(match, sourcePlate = '') {
                    this.manualEntry = false;
                    this.selectedPerson = match;
                    this.mode = match.modo || this.mode;
                    this.category = match.categoria || modeCategory[this.mode];
                    this.driver = match.nombre;
                    this.grado = match.grado || 'Civil';
                    this.phone = match.telefono || '';
                    this.personaId = match.persona_id || '';
                    this.carnetCi = match.ci || '';
                    this.personResults = null;
                    this.linkedPlate = sourcePlate;
                },

                onPlateChange(val) {
                    this.plate = String(val || '').toUpperCase();
                    if (this.linkedPlate && plateKey(this.plate) !== plateKey(this.linkedPlate)) {
                        this.linkedPlate = '';
                    }
                },

                async buscarPorPlaca() {
                    const placa = this.plate.trim().toUpperCase();
                    if (!placa) return;
                    try {
                        const res = await fetch(`${config.buscarPlacaUrl}?placa=${encodeURIComponent(placa)}`);
                        const data = await res.json();
                        if (data.vehiculo) {
                            this.type = data.vehiculo.tipo || this.type;
                            if (data.vehiculo.grado) {
                                this.grado = data.vehiculo.grado;
                            }
                            if (data.vehiculo.telefono && !this.phone) {
                                this.phone = data.vehiculo.telefono;
                            }
                        }
                        if (data.sugerencia_persona && !this.driver.trim()) {
                            this.seleccionarPersona(data.sugerencia_persona, placa);
                        }
                    } catch {
                        // Silencioso si no hay coincidencia
                    }
                },

                validarEnvio(event) {
                    this.attempted = true;
                    if (this.withVehicle) {
                        this.plate = this.plate.trim().toUpperCase();
                        if (!this.plate) {
                            event.preventDefault();
                            return;
                        }
                    }
                    const dest = this.resolvedDestination();
                    if (!dest || !this.driver.trim()) {
                        event.preventDefault();
                        return;
                    }
                    if (this.hasDatabaseSearch() && !this.manualEntry && !this.selectedPerson) {
                        event.preventDefault();
                    }
                },
            };
        }
    </script>
    @endpush
</x-guardia::layout>
