<x-guardia::layout title="Registrar ingreso">
    <x-guardia::page-title
        eyebrow="Control de acceso"
        title="Registrar ingreso"
        description="Identifique al conductor y registre los datos del vehículo."
    />

    @php
        $capacidadCompleta = $ocupados >= $capacidad;
        $fechaHoy = now()->locale('es')->isoFormat('DD MMM YYYY');
    @endphp

    <form
        method="POST"
        action="{{ route('guardia.ingreso.store') }}"
        x-data="entryFormApp({
            knownPlates: @js($placasRegistradas),
            buscarPersonaUrl: '{{ route('guardia.api.buscarPersona') }}',
            buscarPlacaUrl: '{{ route('guardia.api.buscarPlaca') }}',
            capacidadCompleta: @js($capacidadCompleta),
            oldMode: @js(old('modo_acceso', 'Socio')),
            oldPlate: @js(old('placa', '')),
            oldDriver: @js(old('conductor', '')),
            oldPhone: @js(old('telefono', '')),
            oldDestination: @js(old('destino', '')),
            oldType: @js(old('tipo_vehiculo', 'Automóvil')),
            oldCategory: @js(old('categoria', 'Socio activo')),
            oldCarnetCi: @js(old('carnet_ci', '')),
            oldPersonaId: @js(old('persona_id', '')),
            oldObs: @js(old('observaciones', '')),
        })"
        @submit="validarEnvio($event)"
        class="grid items-start gap-5 xl:grid-cols-[1fr_380px]"
    >
        @csrf
        <input type="hidden" name="modo_acceso" :value="mode">
        <input type="hidden" name="categoria" :value="category">
        <input type="hidden" name="persona_id" :value="personaId">
        <input type="hidden" name="carnet_ci" :value="carnetCi">

        <div class="space-y-5">
            <!-- Paso 1: Identificación del conductor -->
            <x-guardia::card class="p-5 sm:p-6">
                <x-guardia::step-title
                    number="1"
                    title="Identificación del conductor"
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
                            <template x-if="item === 'Socio' || item === 'Beneficiario'">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <circle cx="9" cy="12" r="2" />
                                    <path stroke-linecap="round" d="M14 10h4M14 14h4" />
                                </svg>
                            </template>
                            <template x-if="item !== 'Socio' && item !== 'Beneficiario'">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                </svg>
                            </template>
                            <span>
                                <strong x-text="item"></strong>
                                <small x-text="(item === 'Socio' || item === 'Beneficiario') ? 'Datos de Carnetización' : 'Identificación manual'"></small>
                            </span>
                            <svg x-show="mode === item" class="ml-auto h-[17px] w-[17px] text-[#e30262]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </button>
                    </template>
                </div>

                <!-- Búsqueda en Carnetización para Socio / Beneficiario -->
                <div x-show="isCarnetizacion()" class="mt-5">
                    <label for="entry-person" class="text-sm">Buscar por apellidos, nombres o carnet (C.I.)</label>
                    <div class="mt-1.5 flex gap-2">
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
                    <p class="mt-2 text-xs text-[#6c6c75]">Consulta en línea con el padrón de Carnetización COE.</p>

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
                        <p x-show="personResults && personResults.length === 0" class="text-sm text-[#6c6c75]">
                            No se encontraron coincidencias en Carnetización.
                        </p>
                    </div>

                    <div x-show="selectedPerson !== null" x-cloak class="mt-4 space-y-4">
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <span class="grid h-10 w-10 place-items-center rounded-full bg-emerald-600 text-white">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-bold" x-text="driver"></p>
                                <p class="text-sm text-[#6c6c75]">
                                    C.I. <span x-text="carnetCi"></span>
                                    <span x-show="linkedPlate !== ''"> · Sugerido por placa</span>
                                </p>
                            </div>
                            <span class="ml-auto inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700" x-text="mode + ' activo'"></span>
                        </div>

                        <div>
                            <label for="member-phone" class="mb-1.5 text-sm">Teléfono del <span x-text="mode.toLowerCase()"></span></label>
                            <input
                                id="member-phone"
                                type="tel"
                                :name="isCarnetizacion() ? 'telefono' : ''"
                                x-model="phone"
                                class="min-h-11 text-sm"
                                placeholder="Ej. 70123456"
                            >
                        </div>
                    </div>

                    <input type="hidden" :name="isCarnetizacion() ? 'conductor' : ''" :value="driver">

                    <p x-show="attempted && isCarnetizacion() && !selectedPerson" x-cloak class="mt-2 text-xs font-semibold text-red-600">
                        Debe identificar al conductor antes de continuar.
                    </p>
                </div>

                <!-- Identificación manual -->
                <div x-show="!isCarnetizacion()" x-cloak class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label>Nombre completo *</label>
                        <div class="mt-1.5">
                            <input
                                type="text"
                                :name="!isCarnetizacion() ? 'conductor' : ''"
                                :required="!isCarnetizacion()"
                                x-model="driver"
                                placeholder="Nombre del conductor"
                            >
                        </div>
                    </div>
                    <div>
                        <label>Celular *</label>
                        <div class="mt-1.5">
                            <input
                                type="tel"
                                :name="!isCarnetizacion() ? 'telefono' : ''"
                                :required="!isCarnetizacion()"
                                x-model="phone"
                                placeholder="Ej. 70123456"
                            >
                        </div>
                    </div>
                </div>
            </x-guardia::card>

            <!-- Paso 2: Datos del vehículo + OCR -->
            <x-guardia::card class="p-5 sm:p-6">
                <x-guardia::step-title
                    number="2"
                    title="Datos del vehículo"
                    subtitle="Complete la información del ingreso"
                />

                <div class="mt-5 rounded-xl border border-[#adadad] bg-[#f6f4f4] p-4">
                    <p class="text-sm font-bold text-[#26262b]">Lectura de placa por foto</p>
                    <p class="mt-1 text-sm text-[#6c6c75]">Toma una foto de cerca o selecciona una imagen. Revisa el resultado antes de confirmar el ingreso.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <label class="btn-secondary relative min-h-11 cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#b5014d]">
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>
                            Tomar foto
                            <input
                                aria-label="Tomar foto de la placa"
                                type="file"
                                accept="image/*"
                                capture="environment"
                                class="sr-only"
                                :disabled="reading"
                                @change="if ($event.target.files?.[0]) { readPhoto($event.target.files[0]); $event.target.value = ''; }"
                            >
                        </label>
                        <label class="btn-secondary relative min-h-11 cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#b5014d]">
                            Seleccionar imagen
                            <input
                                aria-label="Seleccionar imagen de la placa"
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                :disabled="reading"
                                @change="if ($event.target.files?.[0]) { readPhoto($event.target.files[0]); $event.target.value = ''; }"
                            >
                        </label>
                        <button
                            type="button"
                            class="min-h-11 rounded-lg px-2 text-sm font-bold text-[#b5014d] hover:underline"
                            :disabled="reading"
                            @click="trySample()"
                        >
                            Probar con una muestra
                        </button>
                    </div>
                    <p x-show="photoStatus !== ''" x-cloak role="status" class="mt-2 text-sm text-[#26262b]" x-text="photoStatus"></p>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label>Placa *</label>
                        <div class="mt-1.5">
                            <input
                                type="text"
                                name="placa"
                                required
                                x-model="plate"
                                :readonly="reading"
                                @input="onPlateChange($event.target.value)"
                                :class="{ '!border-red-500 !bg-red-50': attempted && !plate.trim() }"
                                class="uppercase"
                                placeholder="Ej. 5842-KYX"
                            >
                        </div>
                    </div>

                    <div>
                        <label>Tipo de vehículo *</label>
                        <div class="mt-1.5">
                            <select name="tipo_vehiculo" x-model="type">
                                <option value="Automóvil">Automóvil</option>
                                <option value="Vagoneta">Vagoneta</option>
                                <option value="Camioneta">Camioneta</option>
                                <option value="Motocicleta">Motocicleta</option>
                                <option value="Institucional">Institucional</option>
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

                    <div>
                        <label>Destino *</label>
                        <div class="mt-1.5">
                            <input
                                type="text"
                                name="destino"
                                required
                                x-model="destination"
                                :class="{ '!border-red-500 !bg-red-50': attempted && !destination.trim() }"
                                placeholder="Ej. Restaurante"
                            >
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
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Conductor</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="driver || 'Pendiente'"></p>
                </div>
                <div x-show="phone.trim() !== ''" x-cloak>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Teléfono</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="phone.trim()"></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Placa</p>
                    <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="plate || 'Pendiente'"></p>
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
                <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-700">
                    Capacidad máxima alcanzada. El ingreso está bloqueado.
                </div>
            @endif

            <button
                type="submit"
                :disabled="reading || capacidadCompleta"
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
                'Visitante externo': 'Visitante',
                'Particular': 'Particular',
                'Invitado': 'Invitado',
                'Personal institucional': 'Institucional',
            };

            const plateKey = (v) => String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '');

            return {
                modes: ['Socio', 'Beneficiario', 'Visitante externo', 'Particular', 'Invitado', 'Personal institucional'],
                mode: config.oldMode || 'Socio',
                category: config.oldCategory || 'Socio activo',
                personQuery: '',
                personResults: null,
                buscandoPersona: false,
                selectedPerson: config.oldDriver && (config.oldMode === 'Socio' || config.oldMode === 'Beneficiario')
                    ? { nombre: config.oldDriver, ci: config.oldCarnetCi, persona_id: config.oldPersonaId }
                    : null,
                linkedPlate: '',
                reading: false,
                photoStatus: '',
                plate: config.oldPlate || '',
                driver: config.oldDriver || '',
                phone: config.oldPhone || '',
                destination: config.oldDestination || '',
                type: config.oldType || 'Automóvil',
                personaId: config.oldPersonaId || '',
                carnetCi: config.oldCarnetCi || '',
                observations: config.oldObs || '',
                attempted: false,
                capacidadCompleta: config.capacidadCompleta,

                isCarnetizacion() {
                    return this.mode === 'Socio' || this.mode === 'Beneficiario';
                },

                cambiarModo(item) {
                    this.mode = item;
                    this.category = modeCategory[item];
                    this.selectedPerson = null;
                    this.personResults = null;
                    this.linkedPlate = '';
                    this.driver = '';
                    this.phone = '';
                    this.personaId = '';
                    this.carnetCi = '';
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
                    this.selectedPerson = match;
                    this.mode = match.modo || this.mode;
                    this.category = match.categoria || modeCategory[this.mode];
                    this.driver = match.nombre;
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
                        this.selectedPerson = null;
                        this.driver = '';
                        this.phone = '';
                        this.personaId = '';
                        this.carnetCi = '';
                        this.photoStatus = 'Se modificó la placa. Identifica al conductor para continuar.';
                    }
                },

                async loadTesseract() {
                    if (window.Tesseract) return window.Tesseract;
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
                        script.onload = resolve;
                        script.onerror = reject;
                        document.head.appendChild(script);
                    });
                    return window.Tesseract;
                },

                async recognizePlate(photo) {
                    const Tesseract = await this.loadTesseract();
                    const worker = await Tesseract.createWorker('eng');
                    try {
                        await worker.setParameters({
                            tessedit_pageseg_mode: Tesseract.PSM.SPARSE_TEXT,
                            tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789- ',
                        });
                        const { data } = await worker.recognize(photo);
                        if (data.confidence < 45) return null;
                        const text = data.text.toUpperCase();
                        const lines = text.split(/\r?\n/).map(plateKey);
                        const linked = (config.knownPlates || []).filter((p) => lines.includes(plateKey(p)));
                        if (linked.length) return linked.length === 1 ? linked[0] : null;
                        const matches = Array.from(text.matchAll(/\b(\d{3,4}|COE)[ \t-]*([A-Z]{3}|\d{3})\b/g))
                            .filter(([, prefix, suffix]) => (prefix === 'COE') === /^\d/.test(suffix))
                            .map(([, prefix, suffix]) => `${prefix}-${suffix}`);
                        const unique = [...new Set(matches)];
                        return unique.length === 1 ? unique[0] : null;
                    } finally {
                        await worker.terminate();
                    }
                },

                async readPhoto(photo) {
                    this.reading = true;
                    this.photoStatus = 'Leyendo la placa en este navegador…';
                    try {
                        const result = await this.recognizePlate(photo);
                        if (!result) {
                            this.photoStatus = 'No se distinguió una placa con claridad. Toma otra foto de cerca o escríbela manualmente.';
                            return;
                        }
                        this.plate = result;
                        const res = await fetch(`${config.buscarPlacaUrl}?placa=${encodeURIComponent(result)}`);
                        const data = await res.json();
                        if (data.vehiculo) {
                            this.type = data.vehiculo.tipo || this.type;
                        }
                        if (data.sugerencia_persona) {
                            this.seleccionarPersona(data.sugerencia_persona, result);
                            this.photoStatus = `Placa leída: ${result}. Verifica la placa y confirma que el conductor sugerido es quien ingresa.`;
                        } else {
                            this.photoStatus = `Placa leída: ${result}. Verifica la placa e identifica al conductor manualmente.`;
                        }
                    } catch {
                        this.photoStatus = 'No se pudo procesar la foto. Intenta con una imagen JPG o PNG, o escribe la placa.';
                    } finally {
                        this.reading = false;
                    }
                },

                trySample() {
                    const sample = document.createElement('canvas');
                    sample.width = 700;
                    sample.height = 180;
                    const ctx = sample.getContext('2d');
                    if (!ctx) return;
                    ctx.fillStyle = 'white';
                    ctx.fillRect(0, 0, sample.width, sample.height);
                    ctx.fillStyle = 'black';
                    ctx.font = 'bold 110px monospace';
                    ctx.textAlign = 'center';
                    ctx.fillText('2387-ZAM', 350, 127);
                    this.readPhoto(sample);
                },

                validarEnvio(event) {
                    this.attempted = true;
                    const normalized = this.plate.trim().toUpperCase();
                    this.plate = normalized;
                    if (!normalized || !this.driver.trim() || !this.destination.trim() || (this.isCarnetizacion() && !this.selectedPerson)) {
                        event.preventDefault();
                    }
                },
            };
        }
    </script>
    @endpush
</x-guardia::layout>
