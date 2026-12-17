@extends('templates.erp-layout', ['title' => 'Horarios y Cupos'])

@section('content')
<div class="max-w-7xl mx-auto space-y-3" x-data="horariosVisualApp(window.__HORARIOS_VISUAL_CFG__)">
    <!-- Barra Superior Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase border {{ $temporadaActiva === 'VACACIONES' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                {{ $temporadaActiva === 'VACACIONES' ? 'Vacaciones' : 'Regular' }}
            </span>
            @if(!empty($cicloPiscinaActivo))
                <span class="px-2 py-0.5 rounded text-[10px] font-bold border border-cyan-200 dark:border-cyan-900 bg-cyan-50/70 dark:bg-cyan-950/30 text-cyan-800 dark:text-cyan-200 font-mono">
                    Piscina: {{ $cicloPiscinaActivo['inicio_fmt'] }} → {{ $cicloPiscinaActivo['fin_fmt'] }}
                </span>
            @endif
            <span class="text-[11px] font-semibold text-slate-500 hidden sm:inline">
                {{ $resumen['total_turnos'] }} turnos · {{ $resumen['activos_totales'] }} inscritos
                @if($resumen['turnos_llenos'] > 0)
                    · <strong class="text-rose-600">{{ $resumen['turnos_llenos'] }} llenos</strong>
                @endif
                @if(($resumen['total_alertas'] ?? 0) > 0)
                    · <strong class="text-amber-600">⚠ {{ $resumen['total_alertas'] }}</strong>
                @endif
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="abrirModalCompartir()"
                class="px-3 py-1.5 rounded-lg text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors"
                title="Generar imagen PNG de horarios y cupos para WhatsApp"
            >
                Compartir PNG
            </button>
            <a
                href="{{ route('cajas.configuracion') }}"
                class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
            >
                Configuración Horario →
            </a>
            <a
                href="{{ route('cajas.ventanilla') }}"
                class="px-3 py-1.5 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors"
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

    <!-- Modal Compartir Afiche PNG por WhatsApp -->
    @include('organisms.cajas.horarios-share-modal')
</div>

@push('scripts')
<script>
    window.__HORARIOS_VISUAL_CFG__ = {
        temporadaActiva: @js($temporadaActiva),
        cicloPiscinaActivo: @js($cicloPiscinaActivo ?? null),
        todos: @js($todosTurnos ?? []),
        tarifasPorDisciplina: @js($tarifasPorDisciplina ?? []),
        logoUrl: @js(asset('images/logo-coe.jpg')),
        nominaBase: @js(url('/cajas/api/horarios')),
    };
</script>
<script src="{{ asset('js/cajas/horarios-share-canvas.js') }}"></script>
<script src="{{ asset('js/cajas/horarios.js') }}"></script>
@endpush
@endsection
