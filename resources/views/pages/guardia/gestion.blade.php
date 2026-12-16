<x-guardia::layout title="Gestión de vehículos">
    @php
        $enHorario = auth()->user()?->enHorarioGuardia() ?? true;
        $puedeEditarVehiculos = (auth()->user()?->puedeGestionarVehiculosGuardia() ?? false) && $enHorario;
        $esSupervisor = auth()->user()?->puedeGestionarGuardia() ?? false;
    @endphp
    <div x-data="vehicleManagementApp({
        storeUrl: '{{ route('guardia.gestion.store') }}',
        updateBaseUrl: '{{ url('/guardia/gestion') }}',
    })">
        <x-guardia::page-title
            eyebrow="Registro maestro"
            title="Gestión de vehículos"
            description="Administre vehículos, propietarios y conductores autorizados."
        >
            <x-slot:action>
                @if($puedeEditarVehiculos)
                    <button type="button" @click="abrirNuevo()" class="btn-primary">
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Registrar vehículo
                    </button>
                @elseif($esSupervisor)
                    <span class="rounded-lg border border-[#dedbdd] bg-[#faf8f8] px-3 py-2 text-xs font-semibold text-[#6c6c75]">Solo lectura</span>
                @else
                    <span class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">Solo lectura fuera de turno</span>
                @endif
            </x-slot:action>
        </x-guardia::page-title>

        @if($puedeEditarVehiculos)
            <!-- Formulario Nuevo / Editar -->
            <x-guardia::card x-show="showForm" x-cloak class="mb-5 p-5 sm:p-6">
            <div class="mb-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#19191e] text-xs font-bold text-[#fcc803]" x-text="editingId ? 'E' : 'N'"></span>
                    <div>
                        <h2 class="text-sm font-bold text-[#26262b]" x-text="editingId ? 'Editar vehículo' : 'Nuevo vehículo'"></h2>
                        <p class="mt-0.5 text-xs text-[#8c8c94]">La categoría de acceso se asigna al conductor en cada movimiento</p>
                    </div>
                </div>
                <button type="button" @click="showForm = false" class="text-[#6c6c75] hover:text-[#26262b]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label>Placa única *</label>
                        <div class="mt-1.5">
                            <input type="text" name="placa" required x-model="form.placa" @input="form.placa = form.placa.toUpperCase()" class="uppercase" placeholder="Ej. 5842-KYX">
                        </div>
                    </div>
                    <div>
                        <label>Tipo de vehículo *</label>
                        <div class="mt-1.5">
                            <select name="tipo" x-model="form.tipo">
                                @foreach(\App\Modules\Guardia\Support\GuardiaCatalogos::TIPOS_VEHICULO as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label>Marca *</label>
                        <div class="mt-1.5">
                            <input type="text" name="marca" required x-model="form.marca" placeholder="Ej. Toyota">
                        </div>
                    </div>
                    <div>
                        <label>Modelo *</label>
                        <div class="mt-1.5">
                            <input type="text" name="modelo" required x-model="form.modelo" placeholder="Ej. Corolla 2022">
                        </div>
                    </div>
                    <div>
                        <label>Color *</label>
                        <div class="mt-1.5">
                            <input type="text" name="color" required x-model="form.color" placeholder="Ej. Plata">
                        </div>
                    </div>
                    <div>
                        <label>Propietario vigente *</label>
                        <div class="mt-1.5">
                            <input type="text" name="propietario_vigente" required x-model="form.propietario_vigente" placeholder="Nombre completo o institución">
                        </div>
                    </div>
                    <div>
                        <label>Nro. del conductor (opcional)</label>
                        <div class="mt-1.5">
                            <input type="tel" name="telefono" x-model="form.telefono" placeholder="Ej. 70123456">
                        </div>
                    </div>
                    <div>
                        <label>Grado en el COE</label>
                        <div class="mt-1.5">
                            <select name="grado" x-model="form.grado">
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
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label>Conductores autorizados</label>
                        <div class="mt-1.5">
                            <input type="text" name="conductores" x-model="form.conductores" placeholder="Separe varios nombres con comas">
                        </div>
                    </div>
                </div>

                <div x-show="form.tipo === 'Institucional'" x-cloak class="mt-4 rounded-lg bg-[#fff8d8] p-3 text-xs text-[#6f5900]">
                    Los vehículos institucionales no requieren asignación de unidad.
                </div>

                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" @click="showForm = false" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" />
                            <polyline points="17 21 17 13 7 13 7 21" />
                            <polyline points="7 3 7 8 15 8" />
                        </svg>
                        <span x-text="editingId ? 'Guardar cambios' : 'Registrar vehículo'"></span>
                    </button>
                </div>
            </form>
        </x-guardia::card>
        @endif

        <!-- Listado maestro -->
        <x-guardia::card class="overflow-hidden">
            <form method="GET" action="{{ route('guardia.gestion') }}" class="flex gap-2 border-b border-[#ece9ea] p-4">
                <div class="input-icon max-w-xl flex-1">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $query }}"
                        placeholder="Buscar placa, marca, modelo o propietario…"
                    >
                </div>
                <button type="submit" class="btn-secondary">Buscar</button>
            </form>

            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Placa</th>
                            <th>Vehículo</th>
                            <th>Color</th>
                            <th>Propietario vigente</th>
                            <th>Conductores</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehiculos as $v)
                            @php
                                $drivers = $v->conductores_autorizados ?? [];
                                $payload = [
                                    'id' => $v->id,
                                    'placa' => $v->placa,
                                    'tipo' => $v->tipo,
                                    'marca' => $v->marca,
                                    'modelo' => $v->modelo,
                                    'color' => $v->color,
                                    'propietario_vigente' => $v->propietario_vigente,
                                    'telefono' => $v->telefono,
                                    'grado' => $v->grado ?? 'Civil',
                                    'conductores' => $drivers,
                                    'historial_propietarios' => $v->historial_propietarios ?? [],
                                    'historial_conductores' => $v->historial_conductores ?? [],
                                ];
                            @endphp
                            <tr>
                                <td class="font-bold">{{ $v->placa }}</td>
                                <td>
                                    <span class="font-semibold">{{ $v->marca }} {{ $v->modelo }}</span>
                                    <small>{{ $v->tipo }}</small>
                                </td>
                                <td>{{ $v->color }}</td>
                                <td>{{ $v->propietario_vigente }}</td>
                                <td><x-guardia::badge tone="neutral">{{ count($drivers) }} autorizados</x-guardia::badge></td>
                                <td>
                                    <div class="flex gap-2">
                                        <button type="button" @click="selected = @js($payload)" class="table-action">
                                            <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            Ver
                                        </button>
                                        @if($puedeEditarVehiculos)
                                            <button type="button" @click="editar(@js($payload))" class="table-action">
                                                <svg class="h-[14px] w-[14px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z" />
                                                </svg>
                                                Editar
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-[#6c6c75]">
                                    No se encontraron vehículos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-guardia::card>

        <!-- Modal Ver Vehículo -->
        <div x-show="selected !== null" x-cloak class="fixed inset-0 z-[65] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="my-8 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="selected = null">
                <div class="flex items-center justify-between bg-[#19191e] px-6 py-5 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Información registrada</p>
                        <h2 class="mt-1 text-lg font-bold" x-text="'Vehículo · ' + (selected?.placa || '')"></h2>
                    </div>
                    <button type="button" @click="selected = null" class="text-white/60 hover:text-white">
                        <svg class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-6" x-if="selected">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Tipo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.tipo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Marca y modelo</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.marca + ' ' + selected.modelo"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Color</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.color"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Propietario vigente</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.propietario_vigente"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Grado COE</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.grado || 'Civil'"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-[#8c8c94]">Nro. del conductor</p>
                            <p class="mt-1 text-sm font-semibold text-[#26262b]" x-text="selected.telefono || 'No registrado'"></p>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-[#8c8c94]">Conductores autorizados</h4>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="d in (selected.conductores || [])" :key="d">
                                <span class="inline-flex rounded-full bg-[#fde8f1] px-2.5 py-1 text-xs font-semibold text-[#b5014d]" x-text="d"></span>
                            </template>
                            <span x-show="!selected.conductores || selected.conductores.length === 0" class="text-xs text-[#6c6c75]">Sin conductores adicionales registrados.</span>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl bg-[#f6f4f4] p-4">
                            <h4 class="text-xs font-bold">Historial de propietarios</h4>
                            <div class="mt-3 space-y-2">
                                <template x-for="(item, idx) in (selected.historial_propietarios || [])" :key="idx">
                                    <div class="flex gap-2 text-xs text-[#6c6c75]">
                                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e30262]"></span>
                                        <span x-text="item"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="rounded-xl bg-[#f6f4f4] p-4">
                            <h4 class="text-xs font-bold">Historial de autorizaciones</h4>
                            <div class="mt-3 space-y-2">
                                <template x-for="(item, idx) in (selected.historial_conductores || [])" :key="idx">
                                    <div class="flex gap-2 text-xs text-[#6c6c75]">
                                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#e30262]"></span>
                                        <span x-text="item"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    @if($puedeEditarVehiculos)
                        <button type="button" @click="editar(selected)" class="btn-primary mt-6">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z" />
                            </svg>
                            Editar vehículo
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function vehicleManagementApp(config) {
            const emptyForm = {
                placa: '',
                tipo: 'Automóvil',
                marca: '',
                modelo: '',
                color: '',
                propietario_vigente: '',
                telefono: '',
                grado: 'Civil',
                conductores: '',
            };

            return {
                storeUrl: config.storeUrl,
                updateBaseUrl: config.updateBaseUrl,
                showForm: false,
                editingId: null,
                selected: null,
                form: { ...emptyForm },

                abrirNuevo() {
                    this.editingId = null;
                    this.form = { ...emptyForm };
                    this.showForm = true;
                },

                editar(v) {
                    this.editingId = v.id;
                    this.form = {
                        placa: v.placa,
                        tipo: v.tipo,
                        marca: v.marca,
                        modelo: v.modelo,
                        color: v.color,
                        propietario_vigente: v.propietario_vigente,
                        telefono: v.telefono || '',
                        grado: v.grado || 'Civil',
                        conductores: (v.conductores || []).join(', '),
                    };
                    this.selected = null;
                    this.showForm = true;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
            };
        }
    </script>
    @endpush
</x-guardia::layout>
