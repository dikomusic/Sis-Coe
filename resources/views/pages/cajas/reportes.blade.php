@extends('templates.erp-layout', ['title' => 'Arqueo y Reportes de Caja'])

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <!-- Cabecera Compacta + Molécula de Filtros y Exportación -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Arqueo y Reportes</h2>
                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $filtro === 'todo' ? 'bg-[#FF0066] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                    {{ $etiquetaPeriodo }}
                </span>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">Conciliación de facturación, recibos internos, comprobantes emitidos y anulados.</p>
        </div>

        @include('molecules.cajas.reportes-filter-bar')
    </div>

    <!-- Molécula: Franja de Arqueo + KPIs -->
    @include('molecules.cajas.reportes-summary-strip')

    <!-- Organismo: Gráficos Analíticos -->
    @include('organisms.cajas.reportes-charts')

    <!-- Organismo: Tabla Detallada de Comprobantes + Acta Imprimible -->
    @include('organisms.cajas.reportes-detail-table')
</div>
@endsection
