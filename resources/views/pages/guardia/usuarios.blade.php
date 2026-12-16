<x-guardia::layout title="Usuarios de Guardia">
    @php
        $turnosMap = $turnos->keyBy('codigo');
        $turnosDefinidos = collect(\App\Modules\Seguridad\Services\UsuarioService::TURNOS_BASE)->map(function ($def, $codigo) use ($turnosMap) {
            return $turnosMap->get($codigo) ?? (object) [
                'codigo' => $codigo,
                'nombre' => $def['nombre'],
                'horario' => $def['horario'],
                'guardia_asignado' => 'Por asignar',
            ];
        })->values();
    @endphp

    <div x-data="{ showCreate: false, createRol: 'GUARDIA', createLapso: 'sin_limite', editItem: null, deleteItem: null }">
        <x-guardia::page-title
            eyebrow="Supervisión de Guardia"
            title="Personal de Guardia"
            description="Cree usuarios con contraseña genérica inicial, controle la vigencia de acceso y asigne turnos."
        >
            <x-slot:action>
                <button type="button" @click="showCreate = !showCreate; editItem = null" class="btn-primary">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Nuevo guardia
                </button>
            </x-slot:action>
        </x-guardia::page-title>

        <!-- Formulario Nuevo Guardia -->
        <x-guardia::card x-show="showCreate" x-cloak class="mb-5 p-5 sm:p-6">
            <div class="mb-5 flex items-center justify-between">
                <x-guardia::step-title
                    number="+"
                    title="Registrar nuevo usuario de Guardia"
                    subtitle="Crea cuentas operativas con rol GUARDIA o GUARDIA_SALONERO"
                />
                <button type="button" @click="showCreate = false" class="text-[#6c6c75] hover:text-[#26262b]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('guardia.usuarios.store') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label>Nombre completo *</label>
                    <div class="mt-1.5">
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Ej. Sgto. G. Rojas">
                    </div>
                </div>
                <div>
                    <label>Correo electrónico *</label>
                    <div class="mt-1.5">
                        <input type="email" name="email" required value="{{ old('email') }}" placeholder="guardia4@siscoe.bo">
                    </div>
                </div>
                <div>
                    <label>Contraseña inicial (genérica) *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password" required placeholder="Mínimo 6 caracteres (luego el guardia la cambia)">
                    </div>
                </div>
                <div>
                    <label>Confirmar contraseña *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password_confirmation" required placeholder="Repetir contraseña">
                    </div>
                </div>
                <div>
                    <label>Vigencia / Lapso de acceso</label>
                    <div class="mt-1.5">
                        <select name="lapso_tipo" x-model="createLapso">
                            <option value="sin_limite">Sin límite (permanente)</option>
                            <option value="7_dias">7 días</option>
                            <option value="15_dias">15 días</option>
                            <option value="1_mes">1 mes</option>
                            <option value="3_meses">3 meses</option>
                            <option value="6_meses">6 meses</option>
                            <option value="1_anio">1 año</option>
                            <option value="fecha_personalizada">Elegir fecha límite exacta</option>
                        </select>
                    </div>
                </div>
                <div x-show="createLapso === 'fecha_personalizada'" x-cloak>
                    <label>Acceso permitido hasta *</label>
                    <div class="mt-1.5">
                        <input type="date" name="acceso_hasta" :required="createLapso === 'fecha_personalizada'">
                    </div>
                </div>
                <div>
                    <label>Tipo de Guardia *</label>
                    <div class="mt-1.5">
                        <select name="rol" x-model="createRol" required>
                            <option value="GUARDIA">Guardia de Garaje (ingresos, salidas, novedades y turnos)</option>
                            <option value="GUARDIA_SALONERO">Guardia Salonero (solo novedades e informe · 08:30–17:30)</option>
                        </select>
                    </div>
                </div>
                <div x-show="createRol === 'GUARDIA'" x-cloak>
                    <label>Turno asignado (opcional)</label>
                    <div class="mt-1.5">
                        <select name="turno_codigo">
                            <option value="">Sin turno asignado por ahora</option>
                            @foreach($turnosDefinidos as $turno)
                                <option value="{{ $turno->codigo }}">
                                    {{ $turno->nombre }} ({{ $turno->horario }})
                                    @if(!empty($turno->guardia_asignado) && $turno->guardia_asignado !== 'Por asignar')
                                        — actual: {{ $turno->guardia_asignado }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div x-show="createRol === 'GUARDIA_SALONERO'" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                    <strong>Horario fijo Salonero:</strong> 08:30 – 17:30 toda la semana (lunes a domingo). Solo accede a Novedades y Turnos e informes.
                </div>
                <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                    <button type="button" @click="showCreate = false" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Crear usuario Guardia</button>
                </div>
            </form>
        </x-guardia::card>

        <!-- Formulario Editar Guardia -->
        <x-guardia::card x-show="editItem !== null" x-cloak class="mb-5 p-5 sm:p-6">
            <div class="mb-5 flex items-center justify-between">
                <x-guardia::step-title
                    number="E"
                    title="Editar usuario de Guardia"
                    subtitle="Actualice datos, rol, turno o vigencia (la contraseña solo la cambia el guardia)"
                />
                <button type="button" @click="editItem = null" class="text-[#6c6c75] hover:text-[#26262b]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="editItem ? editItem.update_url : '#'" class="grid gap-4 sm:grid-cols-2" x-if="editItem">
                @csrf
                @method('PUT')
                <div>
                    <label>Nombre completo *</label>
                    <div class="mt-1.5">
                        <input type="text" name="name" required x-model="editItem.name">
                    </div>
                </div>
                <div>
                    <label>Correo electrónico *</label>
                    <div class="mt-1.5">
                        <input type="email" name="email" required x-model="editItem.email">
                    </div>
                </div>
                <div>
                    <label>Vigencia / Lapso de acceso</label>
                    <div class="mt-1.5">
                        <select name="lapso_tipo" x-model="editItem.lapso_tipo">
                            <option value="sin_limite">Sin límite (permanente)</option>
                            <option value="7_dias">Renovar 7 días desde hoy</option>
                            <option value="15_dias">Renovar 15 días desde hoy</option>
                            <option value="1_mes">Renovar 1 mes desde hoy</option>
                            <option value="3_meses">Renovar 3 meses desde hoy</option>
                            <option value="6_meses">Renovar 6 meses desde hoy</option>
                            <option value="1_anio">Renovar 1 año desde hoy</option>
                            <option value="fecha_personalizada">Fecha límite específica</option>
                        </select>
                    </div>
                </div>
                <div x-show="editItem.lapso_tipo === 'fecha_personalizada'" x-cloak>
                    <label>Acceso permitido hasta *</label>
                    <div class="mt-1.5">
                        <input type="date" name="acceso_hasta" x-model="editItem.acceso_hasta" :required="editItem.lapso_tipo === 'fecha_personalizada'">
                    </div>
                </div>
                <div class="sm:col-span-2 rounded-xl border border-[#dedbdd] bg-[#faf8f8] p-3 text-xs text-[#6c6c75]">
                    <strong>Seguridad de contraseña:</strong> Cada guardia cambia su propia contraseña desde su perfil en la barra lateral. El Supervisor no puede modificar contraseñas de usuarios existentes.
                </div>
                <div>
                    <label>Tipo de Guardia *</label>
                    <div class="mt-1.5">
                        <select name="rol" x-model="editItem.rol" required>
                            <option value="GUARDIA">Guardia de Garaje</option>
                            <option value="GUARDIA_SALONERO">Guardia Salonero (08:30 – 17:30)</option>
                        </select>
                    </div>
                </div>
                <div x-show="editItem.rol === 'GUARDIA'" x-cloak>
                    <label>Turno asignado</label>
                    <div class="mt-1.5">
                        <select name="turno_codigo" x-model="editItem.turno_codigo">
                            <option value="">Sin turno asignado</option>
                            @foreach($turnosDefinidos as $turno)
                                <option value="{{ $turno->codigo }}">{{ $turno->nombre }} ({{ $turno->horario }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div x-show="editItem.rol === 'GUARDIA_SALONERO'" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                    <strong>Turno Salonero:</strong> 08:30 – 17:30 toda la semana (Lun–Dom).
                </div>
                <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                    <button type="button" @click="editItem = null" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar cambios</button>
                </div>
            </form>
        </x-guardia::card>

        <!-- Listado de Guardias -->
        <x-guardia::card class="overflow-hidden">
            <form method="GET" action="{{ route('guardia.usuarios.index') }}" class="flex gap-2 border-b border-[#ece9ea] p-4">
                <div class="input-icon max-w-xl flex-1">
                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input type="text" name="q" value="{{ $busqueda }}" placeholder="Buscar guardia por nombre o correo…">
                </div>
                <button type="submit" class="btn-secondary">Buscar</button>
            </form>

            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Turno asignado</th>
                            <th>Vigencia</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($guardias as $g)
                            @php
                                $payload = [
                                    'id' => $g->id,
                                    'name' => $g->name,
                                    'email' => $g->email,
                                    'rol' => $g->rol,
                                    'turno_codigo' => $g->guardiaTurno?->codigo ?? '',
                                    'lapso_tipo' => $g->acceso_hasta ? 'fecha_personalizada' : 'sin_limite',
                                    'acceso_hasta' => $g->acceso_hasta?->format('Y-m-d') ?? '',
                                    'update_url' => route('guardia.usuarios.update', $g->id),
                                    'destroy_url' => route('guardia.usuarios.destroy', $g->id),
                                ];
                            @endphp
                            <tr>
                                <td class="font-bold">{{ $g->name }}</td>
                                <td>{{ $g->email }}</td>
                                <td>
                                    <x-guardia::badge :tone="$g->rol === 'GUARDIA_SALONERO' ? 'pink' : 'gold'">
                                        {{ $g->rol === 'GUARDIA_SALONERO' ? 'SALONERO' : 'GUARDIA' }}
                                    </x-guardia::badge>
                                </td>
                                <td>
                                    @if($g->rol === 'GUARDIA')
                                        <form method="POST" action="{{ route('guardia.usuarios.turno', $g->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="turno_codigo" onchange="this.form.submit()" class="!py-1.5 !text-xs min-w-[190px]">
                                                <option value="">Sin turno asignado</option>
                                                @foreach($turnosDefinidos as $turno)
                                                    <option value="{{ $turno->codigo }}" @selected($g->guardiaTurno?->codigo === $turno->codigo)>
                                                        {{ $turno->nombre }} ({{ $turno->horario }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="text-xs font-medium text-[#6c6c75]">08:30 – 17:30 (Lun–Dom)</span>
                                    @endif
                                </td>
                                <td>
                                    @if($g->acceso_hasta === null)
                                        <x-guardia::badge tone="green">Sin límite</x-guardia::badge>
                                    @elseif(!$g->estaVigente())
                                        <x-guardia::badge tone="red">Vencido ({{ $g->acceso_hasta->format('d/m/Y') }})</x-guardia::badge>
                                    @else
                                        <x-guardia::badge tone="gold">Hasta {{ $g->acceso_hasta->format('d/m/Y') }}</x-guardia::badge>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <button type="button" @click="editItem = @js($payload); showCreate = false; deleteItem = null" class="table-action">
                                            Editar
                                        </button>
                                        <button type="button" @click="deleteItem = @js($payload); showCreate = false; editItem = null" class="table-action !text-red-600 hover:!bg-red-50 hover:!border-red-400">
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-[#6c6c75]">
                                    No hay usuarios de Guardia registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-guardia::card>

        <!-- Modal Eliminar Guardia con Contrato y Motivo -->
        <div x-show="deleteItem !== null" x-cloak class="fixed inset-0 z-[75] grid place-items-center overflow-y-auto bg-black/60 p-4">
            <div class="guardia-modal-surface w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" @click.outside="deleteItem = null" x-if="deleteItem">
                <div class="flex items-center justify-between bg-[#19191e] px-5 py-4 text-white">
                    <div>
                        <p class="text-[10px] uppercase tracking-[.18em] text-[#fcc803]">Baja de personal</p>
                        <h2 class="mt-0.5 text-base font-bold">Finalizar contrato y eliminar guardia</h2>
                    </div>
                    <button type="button" @click="deleteItem = null" class="text-white/60 hover:text-white">✕</button>
                </div>

                <form method="POST" :action="deleteItem.destroy_url" enctype="multipart/form-data" class="space-y-4 p-5">
                    @csrf
                    @method('DELETE')

                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        <p><strong>Usuario a eliminar:</strong> <span x-text="deleteItem.name"></span></p>
                        <p class="mt-0.5">Se enviará automáticamente el documento y el motivo al correo: <strong x-text="deleteItem.email"></strong></p>
                    </div>

                    <div>
                        <label>Motivo de eliminación / finalización *</label>
                        <div class="mt-1.5">
                            <textarea name="motivo" required rows="3" placeholder="Ej. Finalización de contrato temporal por cumplimiento de plazo..."></textarea>
                        </div>
                    </div>

                    <div>
                        <label>Documento de contrato finalizado (PDF, Word o Imagen) *</label>
                        <div class="mt-1.5">
                            <input type="file" name="documento_contrato" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>
                        <p class="mt-1 text-[11px] text-[#8c8c94]">Máximo 5 MB. Este archivo se adjuntará al correo enviado al guardia.</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="deleteItem = null" class="btn-secondary">Cancelar</button>
                        <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-700">
                            Eliminar y enviar correo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-guardia::layout>
