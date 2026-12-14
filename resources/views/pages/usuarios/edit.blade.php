@extends('templates.erp-layout', ['title' => 'Editar Usuario'])

@section('content')
@php
    $turnosDefinidos = $turnos->isNotEmpty() ? $turnos : collect([
        (object) ['codigo' => 'MANANA', 'nombre' => 'Turno mañana', 'horario' => '07:00 – 15:00'],
        (object) ['codigo' => 'TARDE', 'nombre' => 'Turno tarde', 'horario' => '15:00 – 23:00'],
        (object) ['codigo' => 'NOCHE', 'nombre' => 'Turno noche', 'horario' => '23:00 – 07:00'],
    ]);
    $rolActual = old('rol', $usuario->rol);
    $turnoActual = old('turno_codigo', $usuario->guardiaTurno?->codigo ?? '');
@endphp

<div class="max-w-2xl mx-auto space-y-6" x-data="{ rolSeleccionado: @js($rolActual) }">
    <div class="border-b border-slate-200 dark:border-slate-800 pb-4 flex items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Editar Usuario</h2>
            <p class="text-xs text-slate-500 mt-0.5">Actualiza los datos, rol o turno asignado de {{ $usuario->name }}.</p>
        </div>
        <a href="{{ route('usuarios.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold hover:bg-slate-100">
            Volver al listado
        </a>
    </div>

    <form method="POST" action="{{ route('usuarios.update', $usuario->id) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Nombre Completo *</label>
                <input type="text" name="name" value="{{ old('name', $usuario->name) }}" required class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Correo Electrónico *</label>
                <input type="email" name="email" value="{{ old('email', $usuario->email) }}" required class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Rol en el Sistema *</label>
                <select name="rol" x-model="rolSeleccionado" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600" required>
                    <option value="ADMIN" @selected($rolActual === 'ADMIN')>ADMIN - Acceso Total al ERP</option>
                    <option value="SUPERVISOR_GUARDIA" @selected($rolActual === 'SUPERVISOR_GUARDIA')>SUPERVISOR_GUARDIA - Supervisor de Guardia (Panel, Informes, Turnos y Usuarios)</option>
                    <option value="GUARDIA" @selected($rolActual === 'GUARDIA')>GUARDIA - Control de Garaje y Guardia</option>
                    <option value="GUARDIA_SALONERO" @selected($rolActual === 'GUARDIA_SALONERO')>GUARDIA_SALONERO - Salonero (Solo Novedades e Informe · 08:30–17:30)</option>
                    <option value="SECRETARIA" @selected($rolActual === 'SECRETARIA')>SECRETARIA - Cronograma de Eventos COE</option>
                    <option value="CAJERO">CAJERO - Ventanilla de Cobros e Inscripciones</option>
                    <option value="CAJAS">CAJAS - Operaciones de Caja</option>
                    <option value="USUARIO">USUARIO - Oficial / Carnetización</option>
                    <option value="INVITADO">INVITADO - Portería / Consultas</option>
                </select>
            </div>

            <div x-show="rolSeleccionado === 'GUARDIA'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50/70 dark:bg-amber-950/20 p-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300 mb-1.5">Turno asignado de Guardia</label>
                <select name="turno_codigo" class="block w-full rounded-xl border border-amber-300 bg-white dark:bg-slate-800 sm:text-xs py-2.5 px-3">
                    <option value="" @selected($turnoActual === '')>Sin turno asignado</option>
                    @foreach($turnosDefinidos as $turno)
                        <option value="{{ $turno->codigo }}" @selected($turnoActual === $turno->codigo)>
                            {{ $turno->nombre }} ({{ $turno->horario }})
                            @if(!empty($turno->guardia_asignado) && $turno->guardia_asignado !== 'Por asignar' && (int) ($turno->user_id ?? 0) !== (int) $usuario->id)
                                — actual: {{ $turno->guardia_asignado }}
                            @endif
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-[11px] text-amber-800 dark:text-amber-200">
                    Al guardar cambios, el turno y el nombre actualizado se reflejarán automáticamente en el módulo Guardia y en el perfil del usuario.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Nueva Contraseña (opcional)</label>
                    <input type="password" name="password" placeholder="Dejar vacío para conservar" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Confirmar Nueva Contraseña</label>
                    <input type="password" name="password_confirmation" placeholder="Repetir contraseña" class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3 focus:border-blue-600">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('usuarios.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold border border-slate-300 hover:bg-slate-100 transition-colors">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-md shadow-[#FF0066]/25 transition-all">
                Guardar Cambios
            </button>
        </div>
    </form>
</div>
@endsection
