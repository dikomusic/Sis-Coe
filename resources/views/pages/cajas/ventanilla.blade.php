@extends('templates.erp-layout', ['title' => 'Ventanilla POS · Cobro e Inscripción'])

@section('content')
<div 
    x-data="ventanillaApp()" 
    x-init="init()"
    @keydown.window.f2.prevent="enfocarBuscador()"
    @keydown.window.f4.prevent="enfocarBuscadorCurso()"
    @keydown.window.alt.n.prevent="abrirModalNuevoParticular()"
    class="max-w-7xl mx-auto space-y-4"
>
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

            <a href="{{ route('cajas.horarios') }}" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors">
                Ver Cupos
            </a>
        </div>
    </div>

    <!-- Mensajes Flash -->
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

    <!-- Layout Funcional POS en 2 Columnas -->
    <form action="{{ route('cajas.store') }}" method="POST" @submit="procesarCobro($event)">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <!-- COLUMNA IZQUIERDA (8 cols): Paso 1 (1 a N Clientes) + Paso 2 (Buscador Turno/Hora + Auto-Tarifa) -->
            <div class="lg:col-span-8 space-y-4">
                @include('organisms.step-person-selector')
                @include('organisms.step-course-selector')
            </div>

            <!-- COLUMNA DERECHA (4 cols, sticky): Paso 3 (Resumen, Fechas, Factura y Cobro) -->
            <div class="lg:col-span-4 lg:sticky lg:top-4">
                @include('organisms.step-billing-box')
            </div>
        </div>
    </form>

    <!-- Modal de Alta Rápida de Particular (CI Opcional, guardado en MAYÚSCULAS) -->
    <div 
        x-show="abrirModalParticular" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        x-cloak
    >
        <div 
            @click.away="abrirModalParticular = false"
            class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <div>
                    <h3 class="font-bold text-base text-slate-900 dark:text-white">Alta Rápida de Particular</h3>
                    <p class="text-[11px] text-slate-500">Se guarda en MAYÚSCULAS y se agrega directo a la lista.</p>
                </div>
                <button type="button" @click="abrirModalParticular = false" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
            </div>

            <div class="space-y-3" @keydown.enter.prevent="guardarNuevoParticular()">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Nombres *</label>
                        <input type="text" x-ref="inputNuevoNombre" x-model="nuevoParticular.nombres" placeholder="Ej. César" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Apellidos *</label>
                        <input type="text" x-model="nuevoParticular.apellidos" placeholder="Ej. Bascopé" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3 uppercase">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Carnet de Identidad <span class="text-slate-400 font-normal normal-case">(Opcional)</span></label>
                        <input type="text" x-model="nuevoParticular.ci" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-mono font-bold py-2 px-3 uppercase">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1">Teléfono / Celular</label>
                        <input type="text" x-model="nuevoParticular.telefono" placeholder="Opcional" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs font-bold py-2 px-3">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="abrirModalParticular = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="button" @click="guardarNuevoParticular()" :disabled="guardandoParticular" class="px-4 py-2 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white flex items-center gap-1.5">
                    <template x-if="guardandoParticular">
                        @include('atoms.spinner', ['size' => 'sm', 'color' => 'white'])
                    </template>
                    <span>Guardar y Agregar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Unificado de Confirmación e Impresión Guiada (1 o N Tarjetas de Cartón) -->
    <div 
        x-show="modalLoteExitoso" 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        x-cloak
    >
        <div 
            class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
        >
            <div class="text-center space-y-1">
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                    Cobro Registrado
                </span>
                <h3 class="text-base font-black text-slate-900 dark:text-white" x-text="(loteResultado?.total_inscripciones || 0) === 1 ? 'Inscripción Registrada' : 'Inscripciones Registradas'"></h3>
                <p class="text-xs text-slate-500">
                    <strong x-text="loteResultado?.total_inscripciones"></strong>
                    <span x-text="(loteResultado?.total_inscripciones || 0) === 1 ? 'tarjeta' : 'tarjetas'"></span> ·
                    Comprobante <strong class="font-mono text-slate-900 dark:text-white" x-text="'#' + loteResultado?.numero_factura"></strong> ·
                    <span class="font-bold text-slate-700 dark:text-slate-300" x-text="loteResultado?.metodo_pago || 'EFECTIVO'"></span> ·
                    <strong class="font-mono text-emerald-600">Bs. <span x-text="Number(loteResultado?.total_cobrado || 0).toFixed(2)"></span></strong>
                </p>
            </div>

            <template x-if="(loteResultado?.tarjetas?.length || 0) > 1">
                <div class="px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300">
                    Imprima una tarjeta a la vez según ingrese cada cartulina en la impresora. Cada tarjeta se marcará como impresa al abrirla.
                </div>
            </template>

            <div class="space-y-2 max-h-64 overflow-y-auto">
                <template x-for="(t, i) in loteResultado?.tarjetas" :key="t.tarjeta_id">
                    <div 
                        class="p-2.5 rounded-lg border flex items-center justify-between gap-2 text-xs transition-colors"
                        :class="estaTarjetaImpresa(t.tarjeta_id)
                            ? 'border-emerald-300 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-950/30'
                            : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50'"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 dark:text-white truncate">
                                <span class="text-slate-400 mr-1" x-text="(i + 1) + '.'"></span>
                                <span x-text="t.alumno"></span>
                            </p>
                            <p class="text-[11px] text-slate-500 truncate" x-text="t.disciplina + (t.horario ? ' · ' + t.horario : '')"></p>
                            <p class="text-[10px] text-slate-400 font-mono" x-text="t.codigo_tarjeta + (t.vence ? ' · Vence ' + t.vence : '')"></p>
                        </div>
                        <a 
                            :href="t.url" 
                            target="_blank" 
                            @click="marcarTarjetaImpresa(t.tarjeta_id)"
                            class="px-3 py-1.5 rounded-md text-xs font-bold shrink-0 transition-colors"
                            :class="estaTarjetaImpresa(t.tarjeta_id)
                                ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                                : 'bg-slate-900 hover:bg-slate-800 text-white'"
                            x-text="estaTarjetaImpresa(t.tarjeta_id) ? '✓ Reimprimir' : 'Imprimir #' + (i + 1)"
                        ></a>
                    </div>
                </template>
            </div>

            <button 
                type="button" 
                @click="cerrarModalLoteExitoso()" 
                class="w-full py-2.5 rounded-lg font-bold text-xs bg-[#FF0066] hover:bg-[#E6005C] text-white"
            >
                Atender Siguiente Cliente
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function ventanillaApp() {
        const sumarDias = (fechaStr, dias) => {
            if (!fechaStr) return '';
            const partes = fechaStr.split('-');
            if (partes.length !== 3) return '';
            const d = new Date(parseInt(partes[0]), parseInt(partes[1]) - 1, parseInt(partes[2]));
            d.setDate(d.getDate() + dias);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        };

        const normalizar = (str) => (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

        const horaAMinutos = (hhmm) => {
            if (!hhmm) return 0;
            const [h, m] = hhmm.split(':');
            return (parseInt(h || 0) * 60) + parseInt(m || 0);
        };

        const hoyStr = '{{ date("Y-m-d") }}';

        return {
            // === PASO 1: 1 a N clientes ===
            busquedaPersona: '',
            cargando: false,
            resultados: [],
            sinResultadosBusqueda: false,
            avisoDuplicado: '',
            personasSeleccionadas: [],

            // === PASO 2: Filtros directos + Asignaciones ===
            horariosTodos: @json($horariosTodos ?? []),
            todasTarifas: @json($tarifasData ?? []),
            destinoPersonaId: 'TODOS',
            busquedaCurso: '',
            desdeHora: '',
            filtroDisciplinaId: '',
            avisoCupo: '',
            asignaciones: [],

            // === PASO 3: Fechas, Método de Pago, Factura, Descuento Oficial (Beneficiario / U.E.E.), Cobro ===
            fechaInicio: hoyStr,
            fechaFin: sumarDias(hoyStr, 30),
            metodoPago: 'EFECTIVO',
            numeroFacturaSugerido: '{{ $numeroFacturaSugerido }}',
            numeroFactura: '',
            facturaAutoCompletada: false,
            tipoDescuento: 'NINGUNO',
            respaldoDescuento: '',
            cobrandoLote: false,
            modalLoteExitoso: false,
            loteResultado: null,
            tarjetasImpresas: [],

            // Modal Nuevo Particular
            abrirModalParticular: false,
            guardandoParticular: false,
            nuevoParticular: {
                nombres: '',
                apellidos: '',
                ci: '',
                expedido: 'LP',
                telefono: '',
                email: ''
            },

            init() {
                @if(isset($personaPreseleccionada) && $personaPreseleccionada)
                    this.agregarPersonaSeleccionada(@json($personaPreseleccionada));
                @endif

                this.$nextTick(() => {
                    if (this.personasSeleccionadas.length === 0 && this.$refs.inputBusqueda) {
                        this.$refs.inputBusqueda.focus();
                    }
                });
            },

            // Compatibilidad Paso 1
            get personaSeleccionada() {
                return this.personasSeleccionadas.length > 0 ? this.personasSeleccionadas[0] : null;
            },

            // === FILTRADO EN VIVO DEL PASO 2 (Profesor/Deporte + Desde Hora en Adelante) ===
            get horariosFiltrados() {
                const minFiltro = this.desdeHora ? horaAMinutos(this.desdeHora) : null;
                const palabras = this.busquedaCurso.trim()
                    ? normalizar(this.busquedaCurso.trim()).split(/\s+/).filter(Boolean)
                    : [];

                return this.horariosTodos.filter(h => {
                    if (this.filtroDisciplinaId !== '' && String(h.disciplina_id) !== String(this.filtroDisciplinaId)) {
                        return false;
                    }
                    if (minFiltro !== null && h.hora_minutos < minFiltro) {
                        return false;
                    }
                    if (palabras.length > 0) {
                        const texto = normalizar(`${h.disciplina_nombre} ${h.instructor} ${h.dias} ${h.rango_horario}`);
                        return palabras.every(p => texto.includes(p));
                    }
                    return true;
                });
            },

            get primeraAsignacion() {
                return this.asignaciones.length === 1 ? this.asignaciones[0] : null;
            },

            get totalBase() {
                return this.asignaciones.reduce((s, a) => s + (parseFloat(a.importe_base) || 0), 0);
            },

            get totalFinal() {
                return this.asignaciones.reduce((s, a) => s + (parseFloat(a.importe_final) || 0), 0);
            },

            get totalDescuentos() {
                return Math.max(0, this.totalBase - this.totalFinal);
            },

            get diasVigencia() {
                if (!this.fechaInicio || !this.fechaFin) return -1;
                const d1 = new Date(this.fechaInicio + 'T00:00:00');
                const d2 = new Date(this.fechaFin + 'T00:00:00');
                return Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            },

            get fechasInvalidas() {
                return Boolean(this.fechaInicio && this.fechaFin && this.fechaFin < this.fechaInicio);
            },

            get cantidadSinTarifaUee() {
                return this.asignaciones.filter(a => a.sin_tarifa_uee).length;
            },

            get puedeCobrar() {
                if (this.asignaciones.length === 0) return false;
                if (!this.fechaInicio || !this.fechaFin || this.fechasInvalidas) return false;
                if (!this.numeroFactura.trim()) return false;
                return this.asignaciones.every(a => a.tarifa_id);
            },

            get textoBotonCobro() {
                if (this.asignaciones.length === 0) return 'Seleccione turnos para cobrar';
                if (this.fechasInvalidas) return 'Corrija fechas de vigencia';
                if (this.totalFinal > 0 && !this.numeroFactura.trim()) return 'Ingrese N° de Factura para cobrar';
                const n = this.asignaciones.length;
                if (this.totalFinal === 0) {
                    return n === 1 ? 'Emitir Tarjeta Gratuita (Bs. 0.00)' : `Emitir ${n} Tarjetas Gratuitas (Bs. 0.00)`;
                }
                return n === 1
                    ? `Cobrar y Emitir Tarjeta (Bs. ${this.totalFinal.toFixed(2)})`
                    : `Cobrar ${n} Turnos (Bs. ${this.totalFinal.toFixed(2)})`;
            },

            sincronizarFacturaSegunTotal() {
                if (this.asignaciones.length > 0 && this.totalFinal === 0) {
                    if (!this.numeroFactura.trim()) {
                        this.numeroFactura = this.numeroFacturaSugerido;
                        this.facturaAutoCompletada = true;
                    }
                } else if (this.facturaAutoCompletada) {
                    this.numeroFactura = '';
                    this.facturaAutoCompletada = false;
                }
            },

            usarReciboInterno() {
                this.numeroFactura = this.numeroFacturaSugerido;
                this.facturaAutoCompletada = false;
            },

            // === ATASJOS ===
            enfocarBuscador() {
                this.$nextTick(() => {
                    if (this.$refs.inputBusqueda) this.$refs.inputBusqueda.focus();
                });
            },

            enfocarBuscadorCurso() {
                this.$nextTick(() => {
                    if (this.$refs.inputBusquedaCurso) this.$refs.inputBusquedaCurso.focus();
                });
            },

            limpiarFiltrosCurso() {
                this.busquedaCurso = '';
                this.desdeHora = '';
                this.filtroDisciplinaId = '';
            },

            actualizarFechaFinAutomatica() {
                this.fechaFin = sumarDias(this.fechaInicio, 30);
            },

            // === MÉTODOS PASO 1 (1 a N Personas) ===
            estaPersonaSeleccionada(id) {
                return this.personasSeleccionadas.some(p => p.id === id);
            },

            async buscar() {
                const q = this.busquedaPersona.trim();
                this.sinResultadosBusqueda = false;
                if (q.length < 2) {
                    this.resultados = [];
                    return;
                }
                this.cargando = true;
                try {
                    const res = await fetch(`{{ route('cajas.api.buscarPersona') }}?q=${encodeURIComponent(q)}`);
                    this.resultados = await res.json();
                    this.sinResultadosBusqueda = this.resultados.length === 0;
                } catch (e) {
                    console.error('Error al buscar:', e);
                } finally {
                    this.cargando = false;
                }
            },

            agregarPersonaSeleccionada(persona) {
                if (!persona || !persona.id) return;

                if (this.estaPersonaSeleccionada(persona.id)) {
                    this.avisoDuplicado = `${persona.nombre_completo} ya está en la lista.`;
                    this.busquedaPersona = '';
                    this.resultados = [];
                    setTimeout(() => { this.avisoDuplicado = ''; }, 2500);
                    this.enfocarBuscador();
                    return;
                }

                this.personasSeleccionadas.push(persona);
                this.resultados = [];
                this.sinResultadosBusqueda = false;
                this.busquedaPersona = '';
                this.avisoDuplicado = '';
                this.enfocarBuscador();
            },

            quitarPersonaSeleccionada(idx) {
                const eliminada = this.personasSeleccionadas[idx];
                this.personasSeleccionadas.splice(idx, 1);
                if (eliminada) {
                    this.asignaciones = this.asignaciones.filter(a => a.persona_id !== eliminada.id);
                    if (this.destinoPersonaId === eliminada.id) {
                        this.destinoPersonaId = 'TODOS';
                    }
                }
                if (this.personasSeleccionadas.length <= 1) {
                    this.destinoPersonaId = 'TODOS';
                }
                if (this.personasSeleccionadas.length === 0) {
                    this.enfocarBuscador();
                }
                this.sincronizarFacturaSegunTotal();
            },

            limpiarPersonasSeleccionadas() {
                this.personasSeleccionadas = [];
                this.asignaciones = [];
                this.destinoPersonaId = 'TODOS';
                this.sincronizarFacturaSegunTotal();
                this.enfocarBuscador();
            },

            // === MÉTODOS PASO 2 (Asignaciones + Auto-Tarifa) ===
            obtenerPersonasDestino() {
                if (this.personasSeleccionadas.length === 0) return [];
                if (this.personasSeleccionadas.length === 1 || this.destinoPersonaId === 'TODOS') {
                    return this.personasSeleccionadas;
                }
                const una = this.personasSeleccionadas.find(p => p.id === this.destinoPersonaId);
                return una ? [una] : this.personasSeleccionadas;
            },

            contarAsignacionesPersona(personaId) {
                return this.asignaciones.filter(a => a.persona_id === personaId).length;
            },

            estaHorarioAsignadoADestino(horarioId) {
                const destino = this.obtenerPersonasDestino();
                if (destino.length === 0) return false;
                return destino.every(p => this.asignaciones.some(a => a.persona_id === p.id && a.horario_curso_id === horarioId));
            },

            categoriaDePersona(p) {
                if (p.es_socio || p.tipo_persona === 'SOCIO') return 'SOCIO';
                if (p.es_beneficiario || p.tipo_persona === 'BENEFICIARIO') return 'BENEFICIARIO';
                return 'PARTICULAR';
            },

            obtenerOpcionesTarifaPorDatos(disciplinaId, esFinDeSemana, categoria) {
                let lista = this.todasTarifas.filter(t =>
                    String(t.disciplina_id) === String(disciplinaId)
                    && String(t.tipo_persona).toUpperCase() !== 'UEE'
                );
                const porCat = lista.filter(t => String(t.tipo_persona).toUpperCase() === categoria);
                if (porCat.length > 0) lista = porCat;

                // Si es sábado/domingo y existen tarifas específicas de sábado, filtrarlas
                const tarifasSab = lista.filter(t => t.es_sabado);
                const tarifasSem = lista.filter(t => !t.es_sabado);
                if (esFinDeSemana && tarifasSab.length > 0) {
                    return tarifasSab;
                }
                if (!esFinDeSemana && tarifasSem.length > 0) {
                    return tarifasSem;
                }
                return lista;
            },

            buscarTarifaPorModalidadYTipo(modalidadId, tipoPersona) {
                return this.todasTarifas.find(t =>
                    String(t.modalidad_id) === String(modalidadId)
                    && String(t.tipo_persona).toUpperCase() === tipoPersona
                ) || null;
            },

            obtenerOpcionesTarifa(asig) {
                return this.obtenerOpcionesTarifaPorDatos(asig.disciplina_id, asig.es_fin_de_semana, asig.categoria);
            },

            resolverTarifaInicial(persona, horario) {
                const cat = this.categoriaDePersona(persona);
                const opciones = this.obtenerOpcionesTarifaPorDatos(horario.disciplina_id, horario.es_fin_de_semana, cat);
                if (opciones.length === 0) return null;
                // Preferir 8 CLASES por defecto si existe (paquete más frecuente), sino la primera
                return opciones.find(t => t.cantidad_clases === 8) || opciones[0];
            },

            recalcularAsignacion(asig) {
                const base = parseFloat(asig.importe_base) || 0;
                asig.sin_tarifa_uee = false;
                asig.descuento_etiqueta = '';
                asig.es_credencial_coe = (base === 0 && (asig.disciplina_nombre === 'GIMNASIO' || asig.disciplina_nombre === 'PISCINA LIBRE'));

                if (asig.exonerado_vigente) {
                    asig.descuento_porcentaje = 100;
                    asig.monto_descuento = base;
                    asig.importe_final = 0;
                    asig.motivo_descuento = 'Tarjeta física vigente activa (Regla COE)';
                    asig.autorizacion_descuento = 'Regla COE Institucional';
                    return;
                }

                if (this.tipoDescuento === 'BENEFICIARIO') {
                    const tarifaBenef = this.buscarTarifaPorModalidadYTipo(asig.modalidad_id, 'BENEFICIARIO');
                    if (tarifaBenef && parseFloat(tarifaBenef.costo) < base) {
                        const finalBenef = parseFloat(tarifaBenef.costo);
                        const desc = Math.max(0, base - finalBenef);
                        asig.monto_descuento = Number(desc.toFixed(2));
                        asig.descuento_porcentaje = base > 0 ? Number(((desc / base) * 100).toFixed(2)) : 0;
                        asig.importe_final = Number(finalBenef.toFixed(2));
                        asig.tipo_beneficio = 'BENEFICIARIO_FAMILIAR';
                        asig.motivo_descuento = 'Descuento Beneficiario';
                        asig.autorizacion_descuento = this.respaldoDescuento.trim();
                        asig.descuento_etiqueta = finalBenef === 0 ? 'Ingreso con Credencial COE' : 'Desc. Beneficiario';
                        asig.es_credencial_coe = (finalBenef === 0 && (asig.disciplina_nombre === 'GIMNASIO' || asig.disciplina_nombre === 'PISCINA LIBRE'));
                        return;
                    }
                } else if (this.tipoDescuento === 'UEE') {
                    const tarifaUee = this.buscarTarifaPorModalidadYTipo(asig.modalidad_id, 'UEE');
                    if (tarifaUee) {
                        const finalUee = Math.min(base, parseFloat(tarifaUee.costo));
                        const desc = Math.max(0, base - finalUee);
                        asig.monto_descuento = Number(desc.toFixed(2));
                        asig.descuento_porcentaje = base > 0 ? Number(((desc / base) * 100).toFixed(2)) : 0;
                        asig.importe_final = Number(finalUee.toFixed(2));
                        asig.tipo_beneficio = 'UEE';
                        asig.motivo_descuento = 'Descuento U.E.E.';
                        asig.autorizacion_descuento = this.respaldoDescuento.trim();
                        asig.descuento_etiqueta = 'Tarifa U.E.E.';
                        return;
                    } else {
                        asig.sin_tarifa_uee = true;
                    }
                }

                // Normal (sin descuento adicional)
                asig.descuento_porcentaje = 0;
                asig.monto_descuento = 0;
                asig.importe_final = base;
                asig.tipo_beneficio = asig.categoria === 'SOCIO'
                    ? 'SOCIO_TITULAR'
                    : (asig.categoria === 'BENEFICIARIO' ? 'BENEFICIARIO_FAMILIAR' : 'PARTICULAR');
                asig.motivo_descuento = '';
                asig.autorizacion_descuento = '';
            },

            toggleAsignacionHorario(horario) {
                this.avisoCupo = '';
                const destino = this.obtenerPersonasDestino();

                if (destino.length === 0) {
                    this.avisoCupo = 'Primero seleccione al menos 1 cliente en el Paso 1.';
                    setTimeout(() => { this.avisoCupo = ''; }, 2500);
                    this.enfocarBuscador();
                    return;
                }

                // Si todos los del destino ya tienen este horario -> quitarlo (toggle)
                const todosYaTienen = destino.every(p => this.asignaciones.some(a => a.persona_id === p.id && a.horario_curso_id === horario.id));
                if (todosYaTienen) {
                    const idsDestino = new Set(destino.map(p => p.id));
                    this.asignaciones = this.asignaciones.filter(a => !(a.horario_curso_id === horario.id && idsDestino.has(a.persona_id)));
                    return;
                }

                // Validar aforo disponible real antes de agregar
                const faltantes = destino.filter(p => !this.asignaciones.some(a => a.persona_id === p.id && a.horario_curso_id === horario.id));
                const yaAsignadosEnEsteTurno = this.asignaciones.filter(a => a.horario_curso_id === horario.id).length;
                const cupoRestante = horario.cupos_disponibles - yaAsignadosEnEsteTurno;

                if (faltantes.length > cupoRestante) {
                    this.avisoCupo = `Cupo insuficiente en ${horario.rango_horario}: solo quedan ${Math.max(0, cupoRestante)} cupo(s) disponible(s).`;
                    setTimeout(() => { this.avisoCupo = ''; }, 3500);
                    return;
                }

                for (const p of faltantes) {
                    const tarifa = this.resolverTarifaInicial(p, horario);
                    const cat = this.categoriaDePersona(p);
                    const esVigente = Boolean(p.tarjeta_activa || p.esta_activo);

                    const asig = {
                        key: `${p.id}_${horario.id}`,
                        persona_id: p.id,
                        persona_nombre: p.nombre_completo,
                        categoria: cat,
                        tipo_beneficio: cat === 'SOCIO' ? 'SOCIO_TITULAR' : (cat === 'BENEFICIARIO' ? 'BENEFICIARIO_FAMILIAR' : 'PARTICULAR'),
                        horario_curso_id: horario.id,
                        disciplina_id: horario.disciplina_id,
                        disciplina_nombre: horario.disciplina_nombre,
                        es_fin_de_semana: horario.es_fin_de_semana,
                        rango_horario: horario.rango_horario,
                        dias: horario.dias,
                        instructor: horario.instructor,
                        tarifa_id: tarifa ? tarifa.id : '',
                        modalidad_id: tarifa ? tarifa.modalidad_id : '',
                        tarifa_nombre: tarifa ? `${tarifa.modalidad_nombre} (${tarifa.cantidad_clases}cl)` : 'Sin tarifa',
                        importe_base: tarifa ? parseFloat(tarifa.costo) : 0,
                        tarjeta_vigente: esVigente,
                        exonerado_vigente: false,
                        es_credencial_coe: false,
                        sin_tarifa_uee: false,
                        descuento_etiqueta: '',
                        descuento_porcentaje: 0,
                        monto_descuento: 0,
                        importe_final: 0,
                        motivo_descuento: '',
                        autorizacion_descuento: '',
                    };

                    this.recalcularAsignacion(asig);
                    this.asignaciones.push(asig);
                }
                this.sincronizarFacturaSegunTotal();
            },

            cambiarTarifaAsignacion(idx, tarifa) {
                const asig = this.asignaciones[idx];
                if (!asig || !tarifa) return;
                asig.tarifa_id = tarifa.id;
                asig.modalidad_id = tarifa.modalidad_id;
                asig.tarifa_nombre = `${tarifa.modalidad_nombre} (${tarifa.cantidad_clases}cl)`;
                asig.importe_base = parseFloat(tarifa.costo || 0);
                this.recalcularAsignacion(asig);
                this.sincronizarFacturaSegunTotal();
            },

            toggleExoneracionAsignacion(idx) {
                const asig = this.asignaciones[idx];
                if (!asig) return;
                asig.exonerado_vigente = !asig.exonerado_vigente;
                this.recalcularAsignacion(asig);
                this.sincronizarFacturaSegunTotal();
            },

            quitarAsignacion(idx) {
                this.asignaciones.splice(idx, 1);
                this.sincronizarFacturaSegunTotal();
            },

            limpiarAsignaciones() {
                this.asignaciones = [];
                this.sincronizarFacturaSegunTotal();
            },

            seleccionarTipoDescuento(tipo) {
                this.tipoDescuento = tipo;
                if (tipo === 'NINGUNO') {
                    this.respaldoDescuento = '';
                }
                this.recalcularTodasAsignaciones();
            },

            recalcularTodasAsignaciones() {
                for (const asig of this.asignaciones) {
                    this.recalcularAsignacion(asig);
                }
                this.sincronizarFacturaSegunTotal();
            },

            marcarTarjetaImpresa(tarjetaId) {
                if (!this.tarjetasImpresas.includes(tarjetaId)) {
                    this.tarjetasImpresas.push(tarjetaId);
                }
            },

            estaTarjetaImpresa(tarjetaId) {
                return this.tarjetasImpresas.includes(tarjetaId);
            },

            // === MÉTODOS PASO 3 (Flujo Unificado 1 a N bajo 1 Comprobante) ===
            async procesarCobro(event) {
                event.preventDefault();
                if (!this.puedeCobrar) {
                    return;
                }

                // Sincronizar motivo/autorización si hay descuento global
                for (const asig of this.asignaciones) {
                    this.recalcularAsignacion(asig);
                }

                this.cobrandoLote = true;
                try {
                    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const itemsPayload = this.asignaciones.map(a => ({
                        persona_id: a.persona_id,
                        horario_curso_id: a.horario_curso_id,
                        tarifa_id: a.tarifa_id,
                        fecha_inicio: this.fechaInicio,
                        fecha_fin: this.fechaFin,
                        importe_base: a.importe_base,
                        descuento_porcentaje: a.descuento_porcentaje,
                        monto_descuento: a.monto_descuento,
                        importe_final: a.importe_final,
                        tipo_beneficio: a.tipo_beneficio,
                        motivo_descuento: a.motivo_descuento,
                        autorizacion_descuento: a.autorizacion_descuento,
                    }));

                    const res = await fetch('{{ route("cajas.store-lote") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            numero_factura: this.numeroFactura.trim().toUpperCase(),
                            metodo_pago: this.totalFinal === 0 ? 'EXONERADO' : this.metodoPago,
                            items: itemsPayload
                        })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.loteResultado = data.data;
                        this.tarjetasImpresas = [];
                        this.modalLoteExitoso = true;
                        this.personasSeleccionadas = [];
                        this.asignaciones = [];
                        this.destinoPersonaId = 'TODOS';
                        this.tipoDescuento = 'NINGUNO';
                        this.respaldoDescuento = '';
                        this.metodoPago = 'EFECTIVO';
                        this.numeroFactura = '';
                        this.facturaAutoCompletada = false;
                    } else {
                        alert(data.message || 'No se pudo procesar el cobro.');
                    }
                } catch (e) {
                    console.error('Error al cobrar:', e);
                    alert('Error de conexión con el servidor.');
                } finally {
                    this.cobrandoLote = false;
                }
            },

            cerrarModalLoteExitoso() {
                this.modalLoteExitoso = false;
                this.loteResultado = null;
                this.tarjetasImpresas = [];
                this.enfocarBuscador();
            },

            // === ALTA RÁPIDA DE PARTICULAR ===
            abrirModalNuevoParticular() {
                const q = this.busquedaPersona.trim();
                this.nuevoParticular = {
                    nombres: '',
                    apellidos: '',
                    ci: '',
                    expedido: 'LP',
                    telefono: '',
                    email: ''
                };
                if (q.length > 0) {
                    if (/^\d+/.test(q)) {
                        this.nuevoParticular.ci = q;
                    } else {
                        const partes = q.split(/\s+/);
                        this.nuevoParticular.nombres = partes[0] || '';
                        this.nuevoParticular.apellidos = partes.slice(1).join(' ');
                    }
                }
                this.abrirModalParticular = true;
                this.$nextTick(() => {
                    if (this.$refs.inputNuevoNombre) this.$refs.inputNuevoNombre.focus();
                });
            },

            async guardarNuevoParticular() {
                if (!this.nuevoParticular.nombres.trim() || !this.nuevoParticular.apellidos.trim()) {
                    alert('Complete Nombres y Apellidos.');
                    return;
                }
                this.guardandoParticular = true;
                try {
                    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const payload = {
                        ...this.nuevoParticular,
                        nombres: this.nuevoParticular.nombres.trim().toUpperCase(),
                        apellidos: this.nuevoParticular.apellidos.trim().toUpperCase(),
                        ci: this.nuevoParticular.ci ? this.nuevoParticular.ci.trim().toUpperCase() : null,
                    };
                    const res = await fetch('{{ route("cajas.api.registrarParticular") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.persona) {
                        this.agregarPersonaSeleccionada(data.persona);
                        this.abrirModalParticular = false;
                    } else {
                        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                        alert(firstErr || data.message || 'No se pudo registrar el particular.');
                    }
                } catch (e) {
                    console.error('Error al registrar particular:', e);
                    alert('Error de conexión con el servidor.');
                } finally {
                    this.guardandoParticular = false;
                }
            }
        };
    }
</script>
@endpush
@endsection
