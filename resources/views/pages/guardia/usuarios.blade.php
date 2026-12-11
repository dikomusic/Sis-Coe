<x-guardia::layout title="Usuarios de Guardia">
    @php
        $turnosDefinidos = $turnos->isNotEmpty() ? $turnos : collect([
            (object) ['codigo' => 'MANANA', 'nombre' => 'Turno mañana', 'horario' => '07:00 – 15:00'],
            (object) ['codigo' => 'TARDE', 'nombre' => 'Turno tarde', 'horario' => '15:00 – 23:00'],
            (object) ['codigo' => 'NOCHE', 'nombre' => 'Turno noche', 'horario' => '23:00 – 07:00'],
        ]);
    @endphp

    <div x-data="{ showCreate: false, createRol: 'GUARDIA', editItem: null }">
        <x-guardia::page-title
            eyebrow="Supervisión de Guardia"
            title="Personal de Guardia"
            description="Cree usuarios con rol Guardia o Guardia Salonero, actualice credenciales y asigne turnos."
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
                    <label>Contraseña *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password" required placeholder="Mínimo 6 caracteres">
                    </div>
                </div>
                <div>
                    <label>Confirmar contraseña *</label>
                    <div class="mt-1.5">
                        <input type="password" name="password_confirmation" required placeholder="Repetir contraseña">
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
                    subtitle="Actualice datos, turno o contraseña"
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
                    <label>Nueva contraseña (opcional)</label>
                    <div class="mt-1.5">
                        <input type="password" name="password" placeholder="Dejar vacío para conservar">
                    </div>
                </div>
                <div>
                    <label>Confirmar nueva contraseña</label>
                    <div class="mt-1.5">
                        <input type="password" name="password_confirmation" placeholder="Repetir contraseña">
                    </div>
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
                                    'update_url' => route('guardia.usuarios.update', $g->id),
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
                                    <div class="flex gap-2">
                                        <button type="button" @click="editItem = @js($payload); showCreate = false" class="table-action">
                                            Editar
                                        </button>
                                        <form method="POST" action="{{ route('guardia.usuarios.destroy', $g->id) }}" onsubmit="return confirm('¿Eliminar al guardia {{ addslashes($g->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action !text-red-600 hover:!bg-red-50 hover:!border-red-400">
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-[#6c6c75]">
                                    No hay usuarios de Guardia registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-guardia::card>
    </div>
</x-guardia::layout>
