@extends('templates.erp-layout', ['title' => 'Horarios y Cupos'])

@section('content')
<div class="max-w-7xl mx-auto space-y-4" x-data="horariosVisualApp(window.__HORARIOS_VISUAL_CFG__)">
    <!-- Cabecera Limpia de Solo Visualización -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">
                Horarios y Cupos
            </h2>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $temporadaActiva === 'VACACIONES' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                {{ $temporadaActiva === 'VACACIONES' ? 'Vacaciones' : 'Regular' }}
            </span>
            <span class="text-xs text-slate-500 hidden sm:inline">
                {{ $resumen['total_turnos'] }} turno(s) · {{ $resumen['activos_totales'] }} alumno(s)
                @if($resumen['turnos_llenos'] > 0)
                    · <strong class="text-rose-600">{{ $resumen['turnos_llenos'] }} lleno(s)</strong>
                @endif
                @if(($resumen['total_alertas'] ?? 0) > 0)
                    · <strong class="text-amber-600">⚠ {{ $resumen['total_alertas'] }} alerta(s)</strong>
                @endif
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($cicloPiscinaActivo))
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[11px] font-bold border border-cyan-200 dark:border-cyan-900 bg-cyan-50/70 dark:bg-cyan-950/30 text-cyan-800 dark:text-cyan-200">
                    <span>Ciclo Piscina:</span>
                    <strong class="font-mono">{{ $cicloPiscinaActivo['inicio_fmt'] }} → {{ $cicloPiscinaActivo['fin_fmt'] }}</strong>
                </span>
            @endif

            <a
                href="{{ route('cajas.configuracion') }}"
                class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
            >
                Configurar Oferta →
            </a>

            <a
                href="{{ route('cajas.ventanilla') }}"
                class="px-3.5 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors"
            >
                + Ventanilla
            </a>
        </div>
    </div>

    <!-- Barra de Filtros y Switch Mapa / Lista -->
    @include('molecules.cajas.horarios-filter-bar')

    <!-- Mapa Visual Semanal (Solo Visualización) -->
    @include('organisms.cajas.horarios-mapa')

    <!-- Lista de Consulta (Solo Visualización) -->
    @include('organisms.cajas.horarios-table')

    <!-- Modal de Nómina (Solo Lectura + Imprimir) -->
    @include('organisms.cajas.horarios-roster-modal', ['soloLectura' => true])
</div>

@push('scripts')
<script>
    window.__HORARIOS_VISUAL_CFG__ = {
        todos: @js($todosTurnos ?? []),
    };
</script>
<script src="{{ asset('js/cajas/horarios.js') }}"></script>
@endpush
@endsection
