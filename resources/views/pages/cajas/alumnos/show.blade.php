@extends('templates.erp-layout', ['title' => 'Expediente del Alumno'])

@section('content')
@php
    $esParticular = strtoupper((string) $alumno->tipo_persona) === 'PARTICULAR';
@endphp

<div x-data="expedienteAlumnoApp(window.__EXPEDIENTE_ALUMNO_CFG__)" class="max-w-7xl mx-auto space-y-4">
    <!-- Cabecera Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div>
            <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400">
                <a href="{{ route('cajas.alumnos') }}" class="hover:text-[#FF0066] transition-colors">← Alumnos</a>
                <span>/</span>
                <span class="text-slate-600 dark:text-slate-300">Expediente Completo</span>
            </div>
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight mt-0.5">
                {{ $alumno->nombre_completo }}
            </h2>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="modalEditar = true"
                class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors"
            >
                Editar Datos
            </button>
            <a href="{{ route('cajas.ventanilla', ['persona_id' => $alumno->id]) }}"
               class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors">
                + Cobrar / Renovar en Ventanilla
            </a>
        </div>
    </div>

    <!-- Perfil Compacto del Cliente -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase
                {{ $alumno->tipo_persona === 'SOCIO' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' : '' }}
                {{ $alumno->tipo_persona === 'BENEFICIARIO' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : '' }}
                {{ $esParticular ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : '' }}">
                {{ $alumno->tipo_persona ?? 'PARTICULAR' }}
            </span>

            @if($alumno->ci)
                <span class="text-xs font-mono font-bold text-slate-700 dark:text-slate-300">
                    CI: {{ $alumno->ci_completo }}
                </span>
            @else
                <span class="text-xs text-amber-700 dark:text-amber-400 font-semibold">
                    Sin CI registrado
                    @if($esParticular)
                        <button type="button" @click="modalEditar = true" class="underline font-bold ml-1 hover:text-[#FF0066]">
                            (Agregar CI)
                        </button>
                    @endif
                </span>
            @endif

            @if($alumno->telf_cel)
                <span class="text-xs text-slate-500">· Cel: <strong class="text-slate-700 dark:text-slate-300 font-mono">{{ $alumno->telf_cel }}</strong></span>
            @endif

            @if($alumno->direccion)
                <span class="text-xs text-slate-500">· {{ $alumno->direccion }}</span>
            @endif
        </div>

        <div class="text-xs font-mono text-slate-400 shrink-0">
            ID #{{ str_pad($alumno->id, 5, '0', STR_PAD_LEFT) }}
            @if($primeraInscripcion?->created_at)
                · Desde {{ $primeraInscripcion->created_at->format('d/m/Y') }}
            @endif
        </div>
    </div>

    <!-- 4 KPIs Limpios (vigencia real excluyendo vencidos y anulados) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Cursos Activos Hoy</p>
            <p class="text-xl font-black font-mono {{ $cursosActivosCount > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300' }} mt-0.5">
                {{ $cursosActivosCount }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Inscripciones</p>
            <div class="flex items-baseline gap-2 mt-0.5">
                <span class="text-xl font-black font-mono text-slate-900 dark:text-white">{{ $totalInscripciones }}</span>
                @if($totalAnuladas > 0)
                    <span class="text-[10px] font-bold text-rose-600">{{ $totalAnuladas }} anulada(s)</span>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Pagado</p>
            <p class="text-xl font-black font-mono text-slate-900 dark:text-white mt-0.5">
                Bs. {{ number_format($totalInvertido, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Disciplinas</p>
            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate mt-1.5" title="{{ $disciplinasTomadas->join(', ') }}">
                {{ $disciplinasTomadas->join(', ') ?: 'Ninguna' }}
            </p>
        </div>
    </div>

    <!-- Organismo Multipantalla: Tabla Desktop + Tarjetas Móvil de Inscripciones -->
    @include('organisms.cajas.alumno-inscripciones-table')

    <!-- Organismos: Modales Compartidos del Expediente -->
    @include('organisms.cajas.alumno-edit-modal')
    @include('organisms.cajas.alumno-cambio-horario-modal')
    @include('organisms.cajas.alumno-retiro-modal')
    @include('organisms.cajas.alumno-reposicion-modal')
</div>

@push('scripts')
<script>
    window.__EXPEDIENTE_ALUMNO_CFG__ = {
        abrirEditarInicial: @js(isset($errors) && $errors->any()),
        horariosActivos: @js($horariosActivos ?? []),
        form: @js([
            'id'           => $alumno->id,
            'nombres'      => old('nombres', $alumno->nombres ?? ''),
            'paterno'      => old('paterno', $alumno->paterno ?? ''),
            'materno'      => old('materno', $alumno->materno ?? ''),
            'ci'           => old('ci', $alumno->ci ?? ''),
            'telf_cel'     => old('telf_cel', $alumno->telf_cel ?? ''),
            'direccion'    => old('direccion', $alumno->direccion ?? ''),
            'esParticular' => $esParticular,
            'url'          => route('cajas.alumnos.update', $alumno->id),
        ]),
    };
</script>
<script src="{{ asset('js/cajas/alumnos.js') }}"></script>
@endpush
@endsection
