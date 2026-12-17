@extends('templates.erp-layout', ['title' => 'Panel de Caja'])

@section('content')
<div 
    x-data="dashboardCajaApp(window.__DASHBOARD_CAJA_CFG__)" 
    @keydown.window.f2.prevent="enfocarBuscador()"
    class="max-w-7xl mx-auto space-y-4"
>
    <!-- 1. Cabecera Operativa + Accesos Rápidos Eficientes -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Panel de Caja</h2>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ $temporadaActiva === 'VACACIONES' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                {{ $temporadaActiva === 'VACACIONES' ? 'Vacaciones' : 'Regular' }}
            </span>
            <span class="text-xs text-slate-500 hidden sm:inline">
                Cajero: <strong class="text-slate-800 dark:text-slate-200">{{ $arqueoHoy['cajero_nombre'] }}</strong> · {{ now()->format('d/m/Y') }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cajas.historial', ['fecha_desde' => $arqueoHoy['fecha_hoy'], 'fecha_hasta' => $arqueoHoy['fecha_hoy']]) }}"
               class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors">
                Historial Hoy
            </a>
            <a href="{{ route('cajas.reprogramaciones') }}"
               class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors">
                Reprogramar
            </a>
            <a href="{{ route('cajas.ventanilla') }}"
               class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm transition-colors">
                + Cobrar en Ventanilla
            </a>
        </div>
    </div>

    <!-- 2. Molécula: Arqueo Rápido de Hoy (Total, Facturado, Recibos, Comprobantes) -->
    @include('molecules.cajas.dashboard-arqueo-hoy')

    <!-- 3. Organismo: Consulta Rápida de Cliente (1 a N resultados + ir directo a Ventanilla) -->
    @include('organisms.cajas.dashboard-quick-search')

    <!-- 4. Vista Operativa en 2 Columnas: Últimos Comprobantes de Hoy + Alertas Reales -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <div class="lg:col-span-7">
            @include('organisms.cajas.dashboard-recent-receipts')
        </div>
        <div class="lg:col-span-5">
            @include('organisms.cajas.dashboard-operational-alerts')
        </div>
    </div>

    <!-- Modal de Alta Rápida de Particular (CI opcional + MAYÚSCULAS) -->
    <div 
        x-show="abrirModalParticular" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        x-cloak
    >
        <div 
            @click.away="abrirModalParticular = false"
            class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <div>
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">Alta Rápida de Particular</h3>
                    <p class="text-[11px] text-slate-500">Se guarda en MAYÚSCULAS y abre Ventanilla listo para cobrar.</p>
                </div>
                <button type="button" @click="abrirModalParticular = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
            </div>

            <div class="space-y-3" @keydown.enter.prevent="guardarNuevoParticular()">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Nombres *</label>
                        <input type="text" x-ref="inputNuevoNombre" x-model="nuevoParticular.nombres" placeholder="Ej. César" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 text-xs font-bold py-2 px-3 uppercase">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Apellidos *</label>
                        <input type="text" x-model="nuevoParticular.apellidos" placeholder="Ej. Bascopé" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 text-xs font-bold py-2 px-3 uppercase">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                            CI <span class="text-slate-400 font-normal normal-case">(Opcional)</span>
                        </label>
                        <input type="text" x-model="nuevoParticular.ci" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 text-xs font-mono font-bold py-2 px-3 uppercase">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Celular</label>
                        <input type="text" x-model="nuevoParticular.telefono" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 text-xs font-bold py-2 px-3">
                    </div>
                </div>
                <div x-show="errorParticular" x-cloak class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-[11px] font-bold text-rose-700" x-text="errorParticular"></div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="abrirModalParticular = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="button" @click="guardarNuevoParticular()" :disabled="guardandoParticular" class="px-4 py-2 rounded-lg text-xs font-bold bg-[#FF0066] hover:bg-[#E6005C] text-white flex items-center gap-1.5">
                    <template x-if="guardandoParticular">
                        @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
                    </template>
                    <span>Guardar y Cobrar</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    window.__DASHBOARD_CAJA_CFG__ = {
        buscarPersonaUrl: @js(route('cajas.api.buscarPersona')),
        registrarParticularUrl: @js(route('cajas.api.registrarParticular')),
        ventanillaUrl: @js(route('cajas.ventanilla')),
    };
</script>
<script src="{{ asset('js/cajas/dashboard.js') }}"></script>
@endpush
@endsection
