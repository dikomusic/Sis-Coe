@extends('templates.erp-layout', ['title' => 'Alumnos y Clientes'])

@section('content')
<div class="max-w-7xl mx-auto space-y-4" x-data="alumnosDirectorioApp()">
    <!-- Cabecera Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div>
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Alumnos y Clientes</h2>
            <p class="text-[11px] text-slate-500">Consulta estados reales, modifica datos, revisa expedientes o procesa retiros con devolución proporcional.</p>
        </div>

        <a href="{{ route('cajas.ventanilla') }}"
           class="px-3.5 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors">
            + Nueva Inscripción
        </a>
    </div>

    <!-- Franja de 4 KPIs Compactos -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Alumnos Registrados</p>
            <p class="text-xl font-black font-mono text-slate-900 dark:text-white mt-0.5">{{ number_format($totalAlumnosUnicos) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Con Curso Activo</p>
            <p class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($totalActivosHoy) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Particulares</p>
            <p class="text-xl font-black font-mono text-amber-600 dark:text-amber-400 mt-0.5">{{ number_format($totalParticularesUnicos) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Socios & Beneficiarios</p>
            <p class="text-xl font-black font-mono text-blue-600 dark:text-blue-400 mt-0.5">{{ number_format($totalSociosUnicos) }}</p>
        </div>
    </div>

    <!-- Molécula: Filtros y Ordenamiento -->
    @include('molecules.cajas.alumnos-filter-bar')

    <!-- Organismo Multipantalla: Tabla Desktop + Tarjetas Móvil -->
    @include('organisms.cajas.alumnos-table')

    <!-- Organismo Compartido: Modal de Edición Rápida -->
    @include('organisms.cajas.alumno-edit-modal')
</div>

@push('scripts')
<script src="{{ asset('js/cajas/alumnos.js') }}"></script>
@endpush
@endsection
