@extends('templates.erp-layout', ['title' => 'Panel de Carnetización'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#FF0066]">Panel Administrativo</span>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Carnetización COE</h2>
            <p class="text-xs text-slate-500 mt-0.5">Gestión de socios titulares, beneficiarios, credenciales CR80 y usuarios del sistema.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('carnetizacion.inicio') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-md shadow-[#FF0066]/25 transition-all">
                <span>Abrir Carnetización</span>
            </a>
            <a href="{{ route('carnetizacion.socios.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition-all">
                + Nuevo Socio
            </a>
        </div>
    </div>

    <!-- KPIs de Carnetización -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @include('molecules.stat-card', [
            'title' => 'Socios Titulares',
            'value' => number_format($stats['total_socios']),
            'icon' => 'users',
            'color' => 'blue',
            'subtitle' => 'Oficiales registrados'
        ])

        @include('molecules.stat-card', [
            'title' => 'Beneficiarios Activos',
            'value' => number_format($stats['total_beneficiarios']),
            'icon' => 'users',
            'color' => 'emerald',
            'subtitle' => 'Familiares habilitados'
        ])

        @include('molecules.stat-card', [
            'title' => 'Credenciales Vigentes',
            'value' => number_format($stats['credenciales_activas']),
            'icon' => 'shield',
            'color' => 'purple',
            'subtitle' => 'Carnets CR80 activos'
        ])
    </div>

    <!-- Accesos Directos -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('carnetizacion.inicio') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-[#FF0066] hover:shadow-md transition-all">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-pink-50 text-[#FF0066] flex items-center justify-center font-bold">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-800 dark:text-white group-hover:text-[#FF0066]">Buscador y Alertas</h4>
                    <p class="text-xs text-slate-500">Buscar por CI, nombre o COSSMIL</p>
                </div>
            </div>
        </a>

        <a href="{{ route('carnetizacion.socios.index') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-blue-500 hover:shadow-md transition-all">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-800 dark:text-white group-hover:text-blue-600">Socios y Beneficiarios</h4>
                    <p class="text-xs text-slate-500">Expedientes, bajas y documentos</p>
                </div>
            </div>
        </a>

        <a href="{{ route('carnetizacion.credenciales.index') }}" class="group rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm hover:border-purple-500 hover:shadow-md transition-all">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-800 dark:text-white group-hover:text-purple-600">Credenciales CR80</h4>
                    <p class="text-xs text-slate-500">Emisión, impresión PDF y renovaciones</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Últimos Socios Incorporados -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 dark:text-white text-sm uppercase tracking-wider">Últimos Socios Incorporados</h3>
            <a href="{{ route('carnetizacion.socios.index') }}" class="text-xs font-bold text-[#FF0066] hover:underline">Ver padrón →</a>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($ultimosSocios as $s)
                @php($gradoTexto = $s->gradoRel?->nombre ?? $s->gradoRel?->abreviatura ?? 'Sin grado')
                @php($armaTexto = $s->armaRel?->nombre ?? 'Sin arma')
                <a href="{{ route('carnetizacion.socios.show', $s) }}" class="p-4 flex items-center justify-between hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                            {{ strtoupper(substr($s->persona?->nombres ?? 'S', 0, 1)) }}
                        </div>
                        <div>
                            <span class="font-bold text-xs text-slate-900 dark:text-white block">{{ $s->persona?->nombre_completo ?? 'Sin nombre' }}</span>
                            <span class="text-[11px] text-slate-500">{{ $gradoTexto }} • {{ $armaTexto }}</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-600 uppercase">
                        {{ $s->situacion_actual ?: ($s->estado_socio ?? 'ACTIVO') }}
                    </span>
                </a>
            @empty
                <div class="p-6 text-center text-xs text-slate-400">Sin socios registrados recientemente.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
