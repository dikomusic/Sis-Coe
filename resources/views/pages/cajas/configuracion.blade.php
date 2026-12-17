@extends('templates.erp-layout', ['title' => 'Configuración Oferta'])

@section('content')
<div class="max-w-7xl mx-auto space-y-4" x-data="configuracionOfertaApp(window.__CONFIG_OFERTA_CFG__)">
    <!-- Cabecera Administrativa -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">
                Configuración de Oferta
            </h2>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $temporadaActiva === 'VACACIONES' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                Temporada {{ $temporadaActiva === 'VACACIONES' ? 'Vacaciones' : 'Regular' }}
            </span>
            <span class="text-xs text-slate-500 hidden sm:inline">
                {{ $resumen['total_turnos'] }} turno(s) activo(s)
                @if(($resumen['turnos_pausados'] ?? 0) > 0)
                    · {{ $resumen['turnos_pausados'] }} pausado(s)
                @endif
                · {{ $resumenCatalogo['profesores_activos'] ?? count($profesores ?? []) }} prof. activos
                @if(($resumen['total_alertas'] ?? 0) > 0)
                    · <strong class="text-rose-600">⚠ {{ $resumen['total_alertas'] }} alerta(s)</strong>
                @endif
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('cajas.horarios') }}"
                class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
            >
                Ver Mapa Horario →
            </a>

            <!-- Acción Primaria Contextual por Submódulo -->
            <button
                type="button"
                x-show="tab === 'horarios'"
                @click="abrirModalCrear()"
                class="px-3.5 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors"
            >
                + Nuevo Turno
            </button>
            <button
                type="button"
                x-show="tab === 'profesores'"
                x-cloak
                @click="abrirModalCrearProfesor()"
                class="px-3.5 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors"
            >
                + Nuevo Profesor
            </button>
            @if($esAdmin)
                <button
                    type="button"
                    x-show="tab === 'disciplinas'"
                    x-cloak
                    @click="abrirModalCrearDisciplina()"
                    class="px-3.5 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors"
                >
                    + Nueva Disciplina
                </button>
            @endif
        </div>
    </div>

    <!-- Selector de 4 Submódulos Claros -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex flex-wrap items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 gap-0.5">
            <button
                type="button"
                @click="cambiarTab('horarios')"
                class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-colors"
                :class="tab === 'horarios' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
            >
                Turnos y Horarios ({{ count($todosTurnos ?? []) }})
            </button>
            <button
                type="button"
                @click="cambiarTab('profesores')"
                class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-colors"
                :class="tab === 'profesores' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
            >
                Profesores ({{ $resumenCatalogo['profesores_activos'] ?? count($profesores ?? []) }})
            </button>
            <button
                type="button"
                @click="cambiarTab('ciclo')"
                class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-colors"
                :class="tab === 'ciclo' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
            >
                Ciclo Piscina (4 Sem.)
            </button>
            <button
                type="button"
                @click="cambiarTab('disciplinas')"
                class="px-3.5 py-1.5 rounded-lg text-xs font-black transition-colors"
                :class="tab === 'disciplinas' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'"
            >
                Disciplinas y Tarifas ({{ count($disciplinasCatalogo ?? []) }})
            </button>
        </div>

        @if(!$esAdmin)
            <span class="text-[11px] font-semibold text-slate-400">
                Cajas gestiona horarios, profesores y ciclo piscina · Catálogo de disciplinas: Gerencia
            </span>
        @endif
    </div>

    <!-- SUBMÓDULO 1: Turnos y Horarios (CRUD + Temporada) -->
    @include('organisms.cajas.config-turnos-table')

    <!-- SUBMÓDULO 2: Profesores (Lista Dual Layout + Acordeón) -->
    @include('organisms.cajas.profesores-list')

    <!-- SUBMÓDULO 3: Ciclo Piscina (4 Semanas) -->
    @include('organisms.cajas.config-ciclo-piscina')

    <!-- SUBMÓDULO 4: Disciplinas y Tarifas -->
    @include('organisms.cajas.disciplinas-table')

    <!-- Modales de Gestión -->
    @include('organisms.cajas.horarios-roster-modal', ['soloLectura' => false])
    @include('organisms.cajas.horarios-admin-modal')
    @include('organisms.cajas.profesores-disciplinas-modals')
</div>

@push('scripts')
<script>
    window.__CONFIG_OFERTA_CFG__ = {
        temporadaActiva: @js($temporadaActiva),
        defaultDisciplinaId: @js((string) ($disciplinas->first()?->id ?? '')),
        todos: @js($todosTurnos ?? []),
        profesores: @js($profesores ?? []),
        disciplinas: @js($disciplinasCatalogo ?? []),
        areasDisponibles: @js($areasDisponibles ?? []),
        routes: {
            mapaHorarios: @js(route('cajas.horarios')),
            horariosStore: @js(route('cajas.horarios.store')),
            horariosBase: @js(url('/cajas/horarios-cupos')),
            profesoresStore: @js(route('cajas.profesores.store')),
            profesoresBase: @js(url('/cajas/profesores')),
            disciplinasStore: @js(route('cajas.disciplinas.store')),
            disciplinasBase: @js(url('/cajas/disciplinas')),
        },
    };
</script>
<script src="{{ asset('js/cajas/configuracion.js') }}"></script>
@endpush
@endsection
