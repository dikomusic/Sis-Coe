@extends('templates.erp-layout', ['title' => 'Ventanilla POS · Cobro e Inscripción'])

@section('content')
<div 
    x-data="ventanillaApp(window.__VENTANILLA_CFG__)" 
    x-init="init()"
    @keydown.window.f2.prevent="enfocarBuscador()"
    @keydown.window.f4.prevent="enfocarBuscadorCurso()"
    @keydown.window.alt.n.prevent="abrirModalNuevoParticular()"
    class="max-w-7xl mx-auto space-y-4 pb-20 lg:pb-4"
>
    <!-- Átomo: Notificación Toast reactiva (reemplaza alert() nativo) -->
    @include('atoms.toast-alert')

    <!-- Barra Superior Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div class="flex items-center gap-2.5">
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Ventanilla de Cobro</h2>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase border {{ ($temporadaActiva ?? 'REGULAR') === 'VACACIONES' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                {{ ($temporadaActiva ?? 'REGULAR') === 'VACACIONES' ? 'Vacaciones' : 'Regular' }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Switch de Temporada en 1 clic -->
            <form action="{{ route('cajas.cambiar-temporada') }}" method="POST" class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                @csrf
                <button type="submit" name="temporada" value="REGULAR" 
                        class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors {{ ($temporadaActiva ?? 'REGULAR') === 'REGULAR' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                    Regular
                </button>
                <button type="submit" name="temporada" value="VACACIONES" 
                        class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors {{ ($temporadaActiva ?? 'REGULAR') === 'VACACIONES' ? 'bg-amber-500 text-white' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                    Vacaciones
                </button>
            </form>

            <button
                type="button"
                @click="modalCicloPiscina = true"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[11px] font-bold border border-cyan-300 dark:border-cyan-800 bg-cyan-50 dark:bg-cyan-950/40 text-cyan-800 dark:text-cyan-200 hover:bg-cyan-100 transition-colors"
                title="Configurar el ciclo oficial de 4 semanas de piscina"
            >
                <span>Ciclo Piscina:</span>
                <strong class="font-mono">
                    {{ !empty($cicloPiscinaActivo) ? ($cicloPiscinaActivo['inicio_fmt'] . ' → ' . $cicloPiscinaActivo['fin_fmt']) : 'Configurar' }}
                </strong>
            </button>

            <a href="{{ route('cajas.horarios') }}" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors">
                Mapa de Horarios
            </a>
        </div>
    </div>

    <!-- Layout Funcional POS en 2 Columnas (Desktop) / Apilado Táctil (Móvil-Tablet) -->
    <form @submit="procesarCobro($event)">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <!-- COLUMNA IZQUIERDA (8 cols): Paso 1 (1 a N Clientes) + Paso 2 (Turnos, Auto-Tarifa, Beneficios y Vigencia) -->
            <div class="lg:col-span-8 space-y-4">
                @include('organisms.cajas.step-person-selector')
                @include('organisms.cajas.step-course-selector')
            </div>

            <!-- COLUMNA DERECHA (4 cols, sticky en Desktop): Paso 3 (Resumen, Factura y Cobro) -->
            <div id="bloque-paso-3-cobro" class="lg:col-span-4 lg:sticky lg:top-4">
                @include('organisms.cajas.step-billing-box')
            </div>
        </div>
    </form>

    <!-- Barra Flotante Multipantalla (solo Móvil/Tablet < lg cuando ya hay turnos elegidos) -->
    <div
        x-show="asignaciones.length > 0"
        x-cloak
        class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-slate-900/95 dark:bg-slate-950/95 backdrop-blur border-t border-slate-700 px-4 py-2.5 flex items-center justify-between gap-3 text-white shadow-2xl"
    >
        <div>
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <span x-text="asignaciones.length"></span> <span x-text="asignaciones.length === 1 ? 'turno' : 'turnos'"></span>
            </span>
            <span class="font-mono text-lg font-black" x-text="'Bs. ' + totalFinal.toFixed(2)"></span>
        </div>
        <button
            type="button"
            @click="irACobroMovil()"
            class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow"
        >
            Ir a Cobrar ↓
        </button>
    </div>

    <!-- Organismos: Modales de Ventanilla -->
    @include('organisms.cajas.ventanilla-nuevo-particular-modal')
    @include('organisms.cajas.ventanilla-editar-cliente-modal')
    @include('organisms.cajas.ventanilla-exito-modal')
    @include('organisms.cajas.ciclo-piscina-modal')
</div>

@push('scripts')
<script>
    window.__VENTANILLA_CFG__ = {
        hoyStr: @js(date('Y-m-d')),
        numeroFacturaSugerido: @js($numeroFacturaSugerido),
        horariosTodos: @js($horariosTodos ?? []),
        todasTarifas: @js($tarifasData ?? []),
        personaPreseleccionada: @js($personaPreseleccionada ?? null),
        cicloPiscinaActivo: @js($cicloPiscinaActivo ?? null),
        routes: {
            buscarPersona: @js(route('cajas.api.buscarPersona')),
            registrarParticular: @js(route('cajas.api.registrarParticular')),
            actualizarClienteBase: @js(url('/cajas/api/clientes')),
            storeLote: @js(route('cajas.store-lote')),
        },
    };
</script>
<script src="{{ asset('js/cajas/ventanilla.js') }}"></script>
@endpush
@endsection
