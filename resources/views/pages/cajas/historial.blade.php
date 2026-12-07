@extends('templates.erp-layout', ['title' => 'Historial de Cobros y Facturación'])

@section('content')
<div x-data="historialApp()" class="max-w-7xl mx-auto space-y-4">
    <!-- Cabecera Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div>
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Historial de Cobros y Facturación</h2>
            <p class="text-[11px] text-slate-500">Consulta de comprobantes (1:N), reimpresión de tarjetas, correcciones y anulaciones auditadas.</p>
        </div>

        <a href="{{ route('cajas.ventanilla') }}" 
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#FF0066] hover:bg-[#E6005C] text-white font-bold text-xs shadow-sm transition-colors">
            + Ir a Ventanilla
        </a>
    </div>

    <!-- Mensajes Flash / Validación -->
    @if(session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-800 dark:text-emerald-200">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-bold text-rose-800 dark:text-rose-200">
            {{ session('error') }}
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-bold text-rose-800 dark:text-rose-200">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Molécula: Resumen Financiero de Cuadre (excluye anulados) -->
    @include('molecules.historial-summary-strip')

    <!-- Molécula: Barra de Pestañas (2 vistas) y Filtros Rápidos -->
    @include('molecules.historial-filter-bar')

    <!-- Organismo: Tabla según la vista seleccionada -->
    @if($filtro->vista === 'comprobantes')
        @include('organisms.historial-comprobantes-table')
    @else
        @include('organisms.historial-inscripciones-table')
    @endif

    <!-- Organismo: Modales de Corrección y Anulación -->
    @include('organisms.historial-action-modals')
</div>

@push('scripts')
<script>
    function historialApp() {
        return {
            expandidos: [],
            modalCorregir: false,
            modalAnular: false,
            formCorregir: {
                id: null,
                numero_factura: '',
                metodo_pago: 'EFECTIVO',
                total_cobrado: 0,
                nota: '',
                url: ''
            },
            formAnular: {
                id: null,
                numero_factura: '',
                total_cobrado: 0,
                cantidad_turnos: 1,
                motivo_anulacion: '',
                url: ''
            },

            toggleExpand(id) {
                if (this.expandidos.includes(id)) {
                    this.expandidos = this.expandidos.filter(x => x !== id);
                } else {
                    this.expandidos.push(id);
                }
            },

            estaExpandido(id) {
                return this.expandidos.includes(id);
            },

            abrirModalCorregir(data) {
                this.formCorregir = {
                    id: data.id,
                    numero_factura: data.numero_factura || '',
                    metodo_pago: data.metodo_pago || 'EFECTIVO',
                    total_cobrado: Number(data.total_cobrado || 0),
                    nota: '',
                    url: data.url
                };
                this.modalCorregir = true;
            },

            abrirModalAnular(data) {
                this.formAnular = {
                    id: data.id,
                    numero_factura: data.numero_factura || '',
                    total_cobrado: Number(data.total_cobrado || 0),
                    cantidad_turnos: Number(data.cantidad_turnos || 1),
                    motivo_anulacion: '',
                    url: data.url
                };
                this.modalAnular = true;
            }
        };
    }
</script>
@endpush
@endsection
