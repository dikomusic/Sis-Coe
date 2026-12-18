@extends('templates.erp-layout', ['title' => 'Crear Usuario'])

@section('content')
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
    $rolInicial = old('rol', strtoupper((string) $rol));
@endphp

<div class="max-w-2xl mx-auto space-y-6" x-data="{ rolSeleccionado: @js($rolInicial) }">
    <div class="border-b border-slate-200 dark:border-slate-800 pb-4 flex items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Crear Nuevo Usuario del Sistema</h2>
            <p class="text-xs text-slate-500 mt-0.5">Asignación de roles, turno de guardia y credenciales de acceso al SISCOE ERP.</p>
        </div>
        <a href="{{ route('usuarios.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold hover:bg-slate-100">
            Ver listado
        </a>
    </div>

    <form method="POST" action="{{ route('usuarios.store') }}" class="space-y-6">
        @csrf

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Nombre Completo *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Ej. Juan Pérez Ramos" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Correo Electrónico *</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="usuario@siscoe.bo" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Rol en el Sistema *</label>
                <select name="rol" x-model="rolSeleccionado" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600" required>
                    <option value="ADMIN">ADMIN - Acceso Total al ERP</option>
                    <option value="SUPERVISOR_GUARDIA" @selected($rolInicial === 'SUPERVISOR_GUARDIA')>SUPERVISOR_GUARDIA - Supervisor de Guardia (Panel, Informes, Turnos y Usuarios)</option>
                    <option value="GUARDIA" @selected($rolInicial === 'GUARDIA')>GUARDIA - Control de Garaje y Guardia</option>
                    <option value="GUARDIA_SALONERO" @selected($rolInicial === 'GUARDIA_SALONERO')>GUARDIA_SALONERO - Salonero (Solo Novedades e Informe · 08:30–17:30)</option>
                    <option value="CAJERO">CAJERO - Ventanilla de Cobros e Inscripciones</option>
                    <option value="CAJAS">CAJAS - Operaciones de Caja</option>
                    <option value="USUARIO">USUARIO - Oficial / Carnetización</option>
                    <option value="INVITADO">INVITADO - Portería / Consultas</option>
                </select>
            </div>

            <div x-show="rolSeleccionado === 'GUARDIA'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50/70 dark:bg-amber-950/20 p-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300 mb-1.5">Turno asignado de Guardia (opcional)</label>
                <select name="turno_codigo" class="block w-full rounded-xl border border-amber-300 bg-white dark:bg-slate-800 sm:text-xs py-2.5 px-3">
                    <option value="">Sin turno asignado por ahora</option>
                    @foreach($turnosDefinidos as $turno)
                        <option value="{{ $turno->codigo }}" @selected(old('turno_codigo') === $turno->codigo)>
                            {{ $turno->nombre }} ({{ $turno->horario }})
                            @if(!empty($turno->guardia_asignado) && $turno->guardia_asignado !== 'Por asignar')
                                — actual: {{ $turno->guardia_asignado }}
                            @endif
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-[11px] text-amber-800 dark:text-amber-200">
                    Si el turno ya tenía otro guardia asignado, será actualizado automáticamente con este usuario.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Contraseña *</label>
                    <input type="password" name="password" required placeholder="Mínimo 6 caracteres" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Confirmar Contraseña *</label>
                    <input type="password" name="password_confirmation" required placeholder="Repetir contraseña" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('usuarios.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold border border-slate-300 hover:bg-slate-100 transition-colors">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-md shadow-[#FF0066]/25 transition-all">
                Registrar Usuario
            </button>
        </div>
    </form>
</div>
@endsection
git add .env.example app/Console/Commands/CrearAdminSiscoeCommand.php database/seeders/CajasCatalogoOficialSeeder.php database/seeders/DatabaseSeeder.php database/seeders/GuardiaSaloneroSeeder.php database/seeders/GuardiaUsersSeeder.php database/seeders/SupervisorGuardiaSeeder.php tests/Feature/Cajas/CajasFlujoOperativoTest.php