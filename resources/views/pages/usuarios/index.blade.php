@extends('templates.erp-layout', ['title' => 'Gestión de Usuarios'])

@section('content')
@php
    $rolesBadge = [
        'ADMIN' => 'bg-rose-100 text-rose-700 border-rose-200',
        'SUPERVISOR_GUARDIA' => 'bg-violet-100 text-violet-800 border-violet-200',
        'GUARDIA' => 'bg-amber-100 text-amber-800 border-amber-200',
        'GUARDIA_SALONERO' => 'bg-pink-100 text-pink-800 border-pink-200',
        'SECRETARIA' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
        'CAJERO' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'CAJAS' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'USUARIO' => 'bg-blue-100 text-blue-700 border-blue-200',
        'INVITADO' => 'bg-slate-100 text-slate-700 border-slate-200',
    ];
    $turnosDefinidos = $turnos->isNotEmpty() ? $turnos : collect([
        (object) ['codigo' => 'MANANA', 'nombre' => 'Turno mañana', 'horario' => '07:00 – 15:00'],
        (object) ['codigo' => 'TARDE', 'nombre' => 'Turno tarde', 'horario' => '15:00 – 23:00'],
        (object) ['codigo' => 'NOCHE', 'nombre' => 'Turno noche', 'horario' => '23:00 – 07:00'],
    ]);
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#FF0066]">Seguridad y Accesos</span>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Administración de Usuarios y Guardias</h2>
            <p class="text-xs text-slate-500 mt-0.5">Cree, edite, elimine usuarios y asigne o modifique los turnos del personal de Guardia.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('usuarios.create', ['rol' => 'GUARDIA']) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition-all">
                + Nuevo Guardia
            </a>
            <a href="{{ route('usuarios.create', ['rol' => 'USUARIO']) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-md shadow-[#FF0066]/25 transition-all">
                + Nuevo Usuario
            </a>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" action="{{ route('usuarios.index') }}" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
        <input
            type="text"
            name="q"
            value="{{ $busqueda }}"
            placeholder="Buscar por nombre o correo..."
            class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3"
        >
        <select name="rol" onchange="this.form.submit()" class="rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 sm:text-xs py-2.5 px-3">
            <option value="TODOS" @selected($rolFiltro === 'TODOS')>Todos los roles</option>
            <option value="GUARDIA" @selected($rolFiltro === 'GUARDIA')>GUARDIA</option>
            <option value="GUARDIA_SALONERO" @selected($rolFiltro === 'GUARDIA_SALONERO')>GUARDIA_SALONERO</option>
            <option value="SECRETARIA" @selected($rolFiltro === 'SECRETARIA')>SECRETARIA</option>
            <option value="SUPERVISOR_GUARDIA" @selected($rolFiltro === 'SUPERVISOR_GUARDIA')>SUPERVISOR_GUARDIA</option>
            <option value="ADMIN" @selected($rolFiltro === 'ADMIN')>ADMIN</option>
            <option value="CAJERO" @selected($rolFiltro === 'CAJERO')>CAJERO</option>
            <option value="CAJAS" @selected($rolFiltro === 'CAJAS')>CAJAS</option>
            <option value="USUARIO" @selected($rolFiltro === 'USUARIO')>USUARIO</option>
            <option value="INVITADO" @selected($rolFiltro === 'INVITADO')>INVITADO</option>
        </select>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition-colors">
            Filtrar
        </button>
        @if($busqueda !== '' || $rolFiltro !== 'TODOS')
            <a href="{{ route('usuarios.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold flex items-center justify-center hover:bg-slate-100">
                Limpiar
            </a>
        @endif
    </form>

    <!-- Tabla -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">Nombre</th>
                        <th class="px-4 py-3 font-bold">Correo</th>
                        <th class="px-4 py-3 font-bold">Rol</th>
                        <th class="px-4 py-3 font-bold">Turno Asignado (Guardia)</th>
                        <th class="px-4 py-3 font-bold text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($usuarios as $u)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                {{ $u->name }}
                                @if((int) $u->id === (int) auth()->id())
                                    <span class="ml-1.5 text-[10px] font-semibold text-[#FF0066]">(Tú)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $u->email }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $rolesBadge[$u->rol] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    {{ $u->rol }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($u->rol === 'GUARDIA')
                                    <form method="POST" action="{{ route('usuarios.turno', $u->id) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="turno_codigo"
                                            onchange="this.form.submit()"
                                            class="rounded-lg border border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs py-1.5 px-2.5 font-medium"
                                        >
                                            <option value="">Sin turno asignado</option>
                                            @foreach($turnosDefinidos as $turno)
                                                <option value="{{ $turno->codigo }}" @selected($u->guardiaTurno?->codigo === $turno->codigo)>
                                                    {{ $turno->nombre }} ({{ $turno->horario }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @elseif($u->rol === 'GUARDIA_SALONERO')
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300">08:30 – 17:30 (Lun–Dom)</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('usuarios.edit', $u->id) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:border-blue-500 hover:text-blue-600 font-bold text-[11px] transition-colors">
                                        Editar
                                    </a>

                                    @if((int) $u->id !== (int) auth()->id())
                                        <form method="POST" action="{{ route('usuarios.destroy', $u->id) }}" onsubmit="return confirm('¿Seguro que deseas eliminar al usuario {{ addslashes($u->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 font-bold text-[11px] transition-colors">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                No se encontraron usuarios con los criterios indicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($usuarios->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $usuarios->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
