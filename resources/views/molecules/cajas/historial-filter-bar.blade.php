@php
    $hoy = now()->toDateString();
    $hace7 = now()->subDays(6)->toDateString();
    $inicioMes = now()->startOfMonth()->toDateString();

    $esHoy = ($filtro->fechaDesde === $hoy && $filtro->fechaHasta === $hoy);
    $es7Dias = ($filtro->fechaDesde === $hace7 && $filtro->fechaHasta === $hoy);
    $esMes = ($filtro->fechaDesde === $inicioMes && $filtro->fechaHasta === $hoy);
    $esTodo = ($filtro->fechaDesde === null && $filtro->fechaHasta === null);
@endphp

<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5 shadow-sm space-y-3">
    <!-- Fila superior: Selector de Modo (2 vistas) + Atajos de Fecha -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100 dark:border-slate-800">
        <!-- Pestañas: Por Comprobante (1:N) vs Por Inscripción -->
        <div class="inline-flex p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            <a 
                href="{{ route('cajas.historial', array_merge(request()->query(), ['vista' => 'comprobantes', 'page' => 1])) }}"
                class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors {{ $filtro->vista === 'comprobantes' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}"
            >
                Por Comprobante / Factura (1:N)
            </a>
            <a 
                href="{{ route('cajas.historial', array_merge(request()->query(), ['vista' => 'inscripciones', 'page' => 1])) }}"
                class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors {{ $filtro->vista === 'inscripciones' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}"
            >
                Por Inscripción (Detalle)
            </a>
        </div>

        <!-- Atajos rápidos de fecha -->
        <div class="flex flex-wrap items-center gap-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Periodo:</span>
            <a href="{{ route('cajas.historial', array_merge(request()->except(['page']), ['fecha_desde' => $hoy, 'fecha_hasta' => $hoy])) }}"
               class="px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors {{ $esHoy ? 'bg-[#FF0066] text-white border-[#FF0066]' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50' }}">
                Hoy
            </a>
            <a href="{{ route('cajas.historial', array_merge(request()->except(['page']), ['fecha_desde' => $hace7, 'fecha_hasta' => $hoy])) }}"
               class="px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors {{ $es7Dias ? 'bg-[#FF0066] text-white border-[#FF0066]' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50' }}">
                7 días
            </a>
            <a href="{{ route('cajas.historial', array_merge(request()->except(['page']), ['fecha_desde' => $inicioMes, 'fecha_hasta' => $hoy])) }}"
               class="px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors {{ $esMes ? 'bg-[#FF0066] text-white border-[#FF0066]' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50' }}">
                Este mes
            </a>
            <a href="{{ route('cajas.historial', array_merge(request()->except(['page', 'fecha_desde', 'fecha_hasta']))) }}"
               class="px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors {{ $esTodo ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50' }}">
                Todo
            </a>
        </div>
    </div>

    <!-- Formulario de filtros -->
    <form method="GET" action="{{ route('cajas.historial') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2">
        <input type="hidden" name="vista" value="{{ $filtro->vista }}">

        <div class="lg:col-span-3">
            <input 
                type="text" 
                name="buscar" 
                value="{{ $filtro->buscar }}" 
                placeholder="Nombre y apellido, CI, Factura o Código..."
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
            >
        </div>

        <div class="grid grid-cols-2 gap-2 sm:col-span-2 lg:col-span-4">
            <input 
                type="date" 
                name="fecha_desde" 
                value="{{ $filtro->fechaDesde ?? '' }}"
                title="Fecha desde"
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
            >
            <input 
                type="date" 
                name="fecha_hasta" 
                value="{{ $filtro->fechaHasta ?? '' }}"
                title="Fecha hasta"
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900"
            >
        </div>

        <div class="lg:col-span-1">
            <select name="tipo_comprobante" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                <option value="">Tipo</option>
                <option value="FACTURA_EXTERNA" @selected($filtro->tipoComprobante === 'FACTURA_EXTERNA')>Factura</option>
                <option value="RECIBO_INTERNO" @selected($filtro->tipoComprobante === 'RECIBO_INTERNO')>Recibo</option>
                <option value="EXONERADO" @selected($filtro->tipoComprobante === 'EXONERADO')>Becado/Exon.</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="disciplina_id" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                <option value="">Todas las disciplinas</option>
                @foreach($disciplinas as $disc)
                    <option value="{{ $disc->id }}" @selected($filtro->disciplinaId === $disc->id)>{{ $disc->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-1">
            <select name="estado" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-slate-900 focus:ring-1 focus:ring-slate-900">
                <option value="">Estado</option>
                @if($filtro->vista === 'comprobantes')
                    <option value="EMITIDO" @selected($filtro->estado === 'EMITIDO')>Emitidos</option>
                    <option value="ANULADO" @selected($filtro->estado === 'ANULADO')>Anulados</option>
                @else
                    <option value="ACTIVA" @selected($filtro->estado === 'ACTIVA')>Activas (vigentes)</option>
                    <option value="VENCIDA" @selected($filtro->estado === 'VENCIDA' || $filtro->estado === 'FINALIZADA')>Vencidas</option>
                    <option value="ANULADA" @selected($filtro->estado === 'ANULADA')>Anuladas</option>
                    <option value="REPROGRAMADA" @selected($filtro->estado === 'REPROGRAMADA')>Reprogram.</option>
                @endif
            </select>
        </div>

        <div class="lg:col-span-1 flex gap-1.5">
            <button type="submit" class="flex-1 py-1.5 px-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white text-xs font-bold transition-colors">
                Filtrar
            </button>
            @if($filtro->tieneFiltrosActivos())
                <a href="{{ route('cajas.historial', ['vista' => $filtro->vista]) }}" title="Limpiar filtros" class="py-1.5 px-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold">
                    ✕
                </a>
            @endif
        </div>
    </form>
</div>
