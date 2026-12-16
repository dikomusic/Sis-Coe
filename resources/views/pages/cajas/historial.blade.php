@extends('templates.erp-layout', ['title' => 'Historial de Cobros y Facturación'])

@section('content')
<div x-data="historialApp()" class="max-w-7xl mx-auto space-y-4">
    <!-- Cabecera Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div>
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Historial de Cobros y Facturación</h2>
            <p class="text-[11px] text-slate-500">Consulta de comprobantes (1:N), reimpresión de tarjetas 8×12.7 cm, correcciones y anulaciones auditadas.</p>
        </div>

        <a href="{{ route('cajas.ventanilla') }}" 
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-sm transition-colors">
            + Ir a Ventanilla
        </a>
    </div>

    <!-- Molécula: Resumen Financiero de Cuadre (excluye anulados) -->
    @include('molecules.cajas.historial-summary-strip')

    <!-- Molécula: Barra de Pestañas (2 vistas) y Filtros Rápidos -->
    @include('molecules.cajas.historial-filter-bar')

    <!-- Organismo Multipantalla: Tabla Desktop + Tarjetas Móvil según la vista seleccionada -->
    @if($filtro->vista === 'comprobantes')
        @include('organisms.cajas.historial-comprobantes-table')
    @else
        @include('organisms.cajas.historial-inscripciones-table')
    @endif

    <!-- Organismo: Modales de Corrección y Anulación -->
    @include('organisms.cajas.historial-action-modals')
</div>

@push('scripts')
<script src="{{ asset('js/cajas/historial.js') }}"></script>
@endpush
@endsection
