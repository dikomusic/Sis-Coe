/**
 * Módulo Ventanilla POS (SISCOE)
 * Separado de Blade para mantener Atomic Design puro y arquitectura mantenible.
 */
window.ventanillaApp = function (cfg) {
    const formatearFecha = (d) => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };

    const parsearFecha = (fechaStr) => {
        if (!fechaStr) return null;
        const partes = fechaStr.split('-');
        if (partes.length !== 3) return null;
        return new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10));
    };

    const sumarDias = (fechaStr, dias) => {
        const d = parsearFecha(fechaStr);
        if (!d) return '';
        d.setDate(d.getDate() + dias);
        return formatearFecha(d);
    };

    const sumarUnMesCalendario = (fechaStr) => {
        const d = parsearFecha(fechaStr);
        if (!d) return '';
        const diaOriginal = d.getDate();
        const mesSiguiente = new Date(d.getFullYear(), d.getMonth() + 1, 1);
        const ultimoDiaMesSiguiente = new Date(mesSiguiente.getFullYear(), mesSiguiente.getMonth() + 1, 0).getDate();
        mesSiguiente.setDate(Math.min(diaOriginal, ultimoDiaMesSiguiente));
        return formatearFecha(mesSiguiente);
    };

    // Ciclo oficial de 4 semanas en piscina (ej. Mar 24 Nov -> Vie 18 Dic = fin de la 4ta semana)
    const calcularFinCiclo4SemanasPiscina = (fechaStr) => {
        const d = parsearFecha(fechaStr);
        if (!d) return '';
        const dow = d.getDay();
        if (dow >= 2 && dow <= 5) {
            const diasHastaViernes = 5 - dow;
            d.setDate(d.getDate() + 21 + diasHastaViernes);
        } else {
            d.setDate(d.getDate() + 27);
        }
        return formatearFecha(d);
    };

    const cicloPiscinaCfg = cfg.cicloPiscinaActivo || null;

    const calcularFechaFinItem = (fechaInicioStr, disciplinaNombre, tarifaNombre, cantidadClases) => {
        if (!fechaInicioStr) return '';
        const modUpper = (tarifaNombre || '').toUpperCase();
        const discUpper = (disciplinaNombre || '').toUpperCase();

        // 1. 1 Sesión -> vence el mismo día
        if (Number(cantidadClases) === 1 || modUpper.includes('1 SESION')) {
            return fechaInicioStr;
        }
        // 2. 1/2 Mes -> 15 días
        if (modUpper.includes('1/2 MES')) {
            return sumarDias(fechaInicioStr, 15);
        }
        // 3. Piscina (Natación / Natación Niños / Piscina Libre) -> usa el Ciclo Oficial de 4 Semanas configurado
        if (discUpper.includes('NATACION') || discUpper.includes('PISCINA')) {
            if (cicloPiscinaCfg && cicloPiscinaCfg.fecha_fin && cicloPiscinaCfg.fecha_fin >= fechaInicioStr) {
                return cicloPiscinaCfg.fecha_fin;
            }
            return calcularFinCiclo4SemanasPiscina(fechaInicioStr);
        }
        // 4. Mensual / resto -> 1 mes calendario real
        return sumarUnMesCalendario(fechaInicioStr);
    };

    const normalizar = (str) => (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    const horaAMinutos = (hhmm) => {
        if (!hhmm) return 0;
        const [h, m] = hhmm.split(':');
        return (parseInt(h || 0, 10) * 60) + parseInt(m || 0, 10);
    };

    const hoyStr = cfg.hoyStr || formatearFecha(new Date());
    let toastTimer = null;

    return {
        // === Notificación Toast no bloqueante ===
        toast: { visible: false, tipo: 'error', mensaje: '' },
        modalCicloPiscina: false,
        cicloPiscinaActivo: cicloPiscinaCfg,

        // === PASO 1: 1 a N clientes ===
        busquedaPersona: '',
        cargando: false,
        resultados: [],
        sinResultadosBusqueda: false,
        avisoDuplicado: '',
        personasSeleccionadas: [],

        // === PASO 2: Filtros directos + Asignaciones ===
        horariosTodos: cfg.horariosTodos || [],
        todasTarifas: cfg.todasTarifas || [],
        destinoPersonaId: 'TODOS',
        busquedaCurso: '',
        desdeHora: '',
        filtroDisciplinaId: '',
        avisoCupo: '',
        asignaciones: [],

        // === PASO 3: Fechas, Factura, Cobro (sin Efectivo/QR) ===
        fechaInicio: hoyStr,
        numeroFacturaSugerido: cfg.numeroFacturaSugerido || '',
        numeroFactura: '',
        facturaAutoCompletada: false,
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
            email: '',
        },

        // Modal Editar Cliente ahí mismo en Ventanilla
        abrirModalEditarCliente: false,
        guardandoEdicionCliente: false,
        editandoClienteIdx: null,
        editandoCliente: {
            id: null,
            nombres: '',
            paterno: '',
            materno: '',
            ci: '',
            telf_cel: '',
            es_particular: true,
        },

        init() {
            if (cfg.personaPreseleccionada) {
                this.agregarPersonaSeleccionada(cfg.personaPreseleccionada);
            }

            // Puente directo desde Horarios y Cupos (?disciplina_id=X&horario_q=15:00)
            const params = new URLSearchParams(window.location.search);
            if (params.get('disciplina_id')) {
                this.filtroDisciplinaId = params.get('disciplina_id');
            }
            if (params.get('horario_q')) {
                this.busquedaCurso = params.get('horario_q');
            }

            this.$nextTick(() => {
                if (this.personasSeleccionadas.length === 0 && this.$refs.inputBusqueda) {
                    this.$refs.inputBusqueda.focus();
                }
            });
        },

        mostrarToast(mensaje, tipo = 'error') {
            this.toast = { visible: true, tipo, mensaje };
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                this.toast.visible = false;
            }, 4000);
        },

        get personaSeleccionada() {
            return this.personasSeleccionadas.length > 0 ? this.personasSeleccionadas[0] : null;
        },

        // === FILTRADO EN VIVO DEL PASO 2 ===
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

        get totalBase() {
            return this.asignaciones.reduce((s, a) => s + (parseFloat(a.importe_base) || 0), 0);
        },

        get totalFinal() {
            return this.asignaciones.reduce((s, a) => s + (parseFloat(a.importe_final) || 0), 0);
        },

        get totalDescuentos() {
            return Math.max(0, this.totalBase - this.totalFinal);
        },

        get fechasInvalidas() {
            return this.asignaciones.some(a => !a.fecha_inicio || !a.fecha_fin || a.fecha_fin < a.fecha_inicio);
        },

        get resumenVigenciasUnicas() {
            const fechas = [...new Set(this.asignaciones.map(a => a.fecha_fin).filter(Boolean))];
            if (fechas.length === 0) return '';
            if (fechas.length === 1) return this.formatearFechaCorta(fechas[0]);
            return `${fechas.length} vigencias distintas`;
        },

        get cantidadSinTarifaUee() {
            return this.asignaciones.filter(a => a.sin_tarifa_uee).length;
        },

        get hayBecados() {
            return this.asignaciones.some(a => a.beneficio_aplicado === 'BECADO');
        },

        get hayBeneficiosAplicados() {
            return this.asignaciones.some(a => a.beneficio_aplicado && a.beneficio_aplicado !== 'NORMAL');
        },

        get puedeCobrar() {
            if (this.asignaciones.length === 0) return false;
            if (!this.fechaInicio || this.fechasInvalidas) return false;
            if (this.totalFinal > 0 && !this.numeroFactura.trim()) return false;
            return this.asignaciones.every(a => a.tarifa_id);
        },

        get textoBotonCobro() {
            if (this.asignaciones.length === 0) return 'Seleccione turnos para cobrar';
            if (this.fechasInvalidas) return 'Corrija fechas de vigencia';
            if (this.totalFinal > 0 && !this.numeroFactura.trim()) return 'Ingrese N° de Factura para cobrar';
            const n = this.asignaciones.length;
            if (this.totalFinal === 0) {
                if (this.hayBecados) {
                    return n === 1 ? 'Registrar Becado Sin Factura (Bs. 0.00)' : `Registrar ${n} Becados Sin Factura (Bs. 0.00)`;
                }
                return n === 1 ? 'Emitir Tarjeta Gratuita (Bs. 0.00)' : `Emitir ${n} Tarjetas Gratuitas (Bs. 0.00)`;
            }
            return n === 1
                ? `Cobrar y Emitir Tarjeta (Bs. ${this.totalFinal.toFixed(2)})`
                : `Cobrar ${n} Turnos (Bs. ${this.totalFinal.toFixed(2)})`;
        },

        formatearFechaCorta(iso) {
            if (!iso) return '-';
            const [y, m, d] = iso.split('-');
            return `${d}/${m}/${y}`;
        },

        sincronizarFacturaSegunTotal() {
            if (this.asignaciones.length > 0 && this.totalFinal === 0) {
                if (!this.numeroFactura.trim() || this.facturaAutoCompletada) {
                    const prefijo = this.hayBecados ? 'BECA-' : 'REC-';
                    this.numeroFactura = this.hayBecados
                        ? (prefijo + this.numeroFacturaSugerido.replace(/^REC-/, ''))
                        : this.numeroFacturaSugerido;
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

        irACobroMovil() {
            const el = document.getElementById('bloque-paso-3-cobro');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        // === ATAJOS ===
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

        actualizarFechasInicioGlobal() {
            if (!this.fechaInicio) return;
            for (const asig of this.asignaciones) {
                asig.fecha_inicio = this.fechaInicio;
                asig.fecha_fin = calcularFechaFinItem(
                    this.fechaInicio,
                    asig.disciplina_nombre,
                    asig.tarifa_nombre,
                    asig.cantidad_clases
                );
            }
        },

        // === PASO 1 (1 a N Personas) ===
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
                const res = await fetch(`${cfg.routes.buscarPersona}?q=${encodeURIComponent(q)}`);
                this.resultados = await res.json();
                this.sinResultadosBusqueda = this.resultados.length === 0;
            } catch (e) {
                this.mostrarToast('No se pudo buscar en el padrón. Verifique su conexión.', 'error');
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

        // === PASO 2 (Asignaciones + Auto-Tarifa + Vigencia Individual) ===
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

            const tarifasSab = lista.filter(t => t.es_sabado);
            const tarifasSem = lista.filter(t => !t.es_sabado);
            if (esFinDeSemana && tarifasSab.length > 0) return tarifasSab;
            if (!esFinDeSemana && tarifasSem.length > 0) return tarifasSem;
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

            const benef = asig.beneficio_aplicado || 'NORMAL';

            if (benef === 'BECADO') {
                asig.descuento_porcentaje = 100;
                asig.monto_descuento = base;
                asig.importe_final = 0;
                asig.tipo_beneficio = 'BECADO';
                asig.motivo_descuento = 'Becado autorizado por Jefatura (Sin factura)';
                asig.autorizacion_descuento = this.respaldoDescuento.trim() || 'JEFATURA COE';
                asig.descuento_etiqueta = 'Becado (Bs. 0 · Sin factura)';
                return;
            }

            if (benef === 'BENEFICIARIO') {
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
            } else if (benef === 'UEE') {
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

            const todosYaTienen = destino.every(p => this.asignaciones.some(a => a.persona_id === p.id && a.horario_curso_id === horario.id));
            if (todosYaTienen) {
                const idsDestino = new Set(destino.map(p => p.id));
                this.asignaciones = this.asignaciones.filter(a => !(a.horario_curso_id === horario.id && idsDestino.has(a.persona_id)));
                this.sincronizarFacturaSegunTotal();
                return;
            }

            const faltantes = destino.filter(p => !this.asignaciones.some(a => a.persona_id === p.id && a.horario_curso_id === horario.id));
            const yaAsignadosEnEsteTurno = this.asignaciones.filter(a => a.horario_curso_id === horario.id).length;
            const cupoRestante = horario.cupos_disponibles - yaAsignadosEnEsteTurno;

            if (!horario.es_acceso_libre && faltantes.length > cupoRestante) {
                this.avisoCupo = `Cupo insuficiente en ${horario.rango_horario}: solo quedan ${Math.max(0, cupoRestante)} cupo(s) disponible(s).`;
                setTimeout(() => { this.avisoCupo = ''; }, 3500);
                return;
            }

            for (const p of faltantes) {
                const tarifa = this.resolverTarifaInicial(p, horario);
                const cat = this.categoriaDePersona(p);
                const esVigente = Boolean(p.tarjeta_activa || p.esta_activo);
                const cantClases = tarifa ? Number(tarifa.cantidad_clases || 12) : 12;
                const nombreTarifa = tarifa ? `${tarifa.modalidad_nombre} (${tarifa.cantidad_clases}cl)` : 'Sin tarifa';

                const asig = {
                    key: `${p.id}_${horario.id}`,
                    persona_id: p.id,
                    persona_nombre: p.nombre_completo,
                    categoria: cat,
                    beneficio_aplicado: 'NORMAL',
                    tipo_beneficio: cat === 'SOCIO' ? 'SOCIO_TITULAR' : (cat === 'BENEFICIARIO' ? 'BENEFICIARIO_FAMILIAR' : 'PARTICULAR'),
                    horario_curso_id: horario.id,
                    disciplina_id: horario.disciplina_id,
                    disciplina_nombre: horario.disciplina_nombre,
                    es_fin_de_semana: horario.es_fin_de_semana,
                    es_acceso_libre: Boolean(horario.es_acceso_libre),
                    rango_horario: horario.rango_horario,
                    dias: horario.dias,
                    instructor: horario.instructor,
                    tarifa_id: tarifa ? tarifa.id : '',
                    modalidad_id: tarifa ? tarifa.modalidad_id : '',
                    cantidad_clases: cantClases,
                    tarifa_nombre: nombreTarifa,
                    importe_base: tarifa ? parseFloat(tarifa.costo) : 0,
                    fecha_inicio: this.fechaInicio,
                    fecha_fin: calcularFechaFinItem(this.fechaInicio, horario.disciplina_nombre, nombreTarifa, cantClases),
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
            asig.cantidad_clases = Number(tarifa.cantidad_clases || 12);
            asig.tarifa_nombre = `${tarifa.modalidad_nombre} (${tarifa.cantidad_clases}cl)`;
            asig.importe_base = parseFloat(tarifa.costo || 0);
            asig.fecha_fin = calcularFechaFinItem(
                asig.fecha_inicio || this.fechaInicio,
                asig.disciplina_nombre,
                asig.tarifa_nombre,
                asig.cantidad_clases
            );
            this.recalcularAsignacion(asig);
            this.sincronizarFacturaSegunTotal();
        },

        cambiarBeneficioAsignacion(idx, beneficio) {
            const asig = this.asignaciones[idx];
            if (!asig) return;
            asig.beneficio_aplicado = beneficio || 'NORMAL';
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

        // === EDICIÓN RÁPIDA DE CLIENTE EN VENTANILLA ===
        abrirEdicionCliente(idx) {
            const p = this.personasSeleccionadas[idx];
            if (!p) return;
            this.editandoClienteIdx = idx;
            const partes = (p.nombre_completo || '').trim().split(/\s+/);
            this.editandoCliente = {
                id: p.id,
                nombres: p.nombres || partes[0] || '',
                paterno: p.paterno || partes[1] || '',
                materno: p.materno || partes.slice(2).join(' ') || '',
                ci: p.ci_raw || (p.ci && p.ci !== 'S/CI' ? p.ci : ''),
                telf_cel: p.telefono || '',
                es_particular: (p.tipo_persona || 'PARTICULAR') === 'PARTICULAR',
            };
            this.abrirModalEditarCliente = true;
            this.$nextTick(() => {
                if (this.$refs.inputEditarNombre) this.$refs.inputEditarNombre.focus();
            });
        },

        async guardarEdicionCliente() {
            if (this.editandoCliente.es_particular && !this.editandoCliente.nombres.trim()) {
                this.mostrarToast('El nombre del cliente es obligatorio.', 'warning');
                return;
            }
            this.guardandoEdicionCliente = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const payload = { telf_cel: this.editandoCliente.telf_cel || null };
                if (this.editandoCliente.es_particular) {
                    payload.nombres = this.editandoCliente.nombres.trim().toUpperCase();
                    payload.paterno = this.editandoCliente.paterno ? this.editandoCliente.paterno.trim().toUpperCase() : null;
                    payload.materno = this.editandoCliente.materno ? this.editandoCliente.materno.trim().toUpperCase() : null;
                    payload.ci = this.editandoCliente.ci ? this.editandoCliente.ci.trim().toUpperCase() : null;
                }

                const res = await fetch(`${cfg.routes.actualizarClienteBase}/${this.editandoCliente.id}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok && data.success && data.persona) {
                    const updated = data.persona;
                    if (this.editandoClienteIdx !== null && this.personasSeleccionadas[this.editandoClienteIdx]) {
                        this.personasSeleccionadas[this.editandoClienteIdx] = updated;
                    }
                    this.asignaciones.forEach(a => {
                        if (a.persona_id === updated.id) {
                            a.persona_nombre = updated.nombre_completo;
                        }
                    });
                    this.abrirModalEditarCliente = false;
                    this.mostrarToast(`Datos de ${updated.nombre_completo} actualizados.`, 'success');
                } else {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.mostrarToast(firstErr || data.message || 'No se pudo actualizar los datos del cliente.', 'error');
                }
            } catch (e) {
                this.mostrarToast('Error de conexión con el servidor.', 'error');
            } finally {
                this.guardandoEdicionCliente = false;
            }
        },

        // === PASO 3: COBRO ATÓMICO + ACTUALIZACIÓN DE CUPOS EN VIVO ===
        async procesarCobro(event) {
            event.preventDefault();
            if (!this.puedeCobrar) return;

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
                    fecha_inicio: a.fecha_inicio || this.fechaInicio,
                    fecha_fin: a.fecha_fin,
                    importe_base: a.importe_base,
                    descuento_porcentaje: a.descuento_porcentaje,
                    monto_descuento: a.monto_descuento,
                    importe_final: a.importe_final,
                    beneficio_aplicado: a.beneficio_aplicado || 'NORMAL',
                    exonerado_vigente: Boolean(a.exonerado_vigente),
                    tipo_beneficio: a.tipo_beneficio,
                    motivo_descuento: a.motivo_descuento,
                    autorizacion_descuento: a.autorizacion_descuento,
                }));

                const res = await fetch(cfg.routes.storeLote, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        numero_factura: this.numeroFactura.trim().toUpperCase(),
                        items: itemsPayload,
                    }),
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    // Descontar cupos vendidos EN VIVO en horariosTodos (sin necesidad de F5)
                    const vendidosPorHorario = {};
                    for (const a of this.asignaciones) {
                        if (!a.es_acceso_libre) {
                            vendidosPorHorario[a.horario_curso_id] = (vendidosPorHorario[a.horario_curso_id] || 0) + 1;
                        }
                    }
                    this.horariosTodos = this.horariosTodos.map(h => {
                        const restar = vendidosPorHorario[h.id] || 0;
                        if (restar === 0 || h.es_acceso_libre) return h;
                        return {
                            ...h,
                            cupos_disponibles: Math.max(0, (h.cupos_disponibles || 0) - restar),
                        };
                    });

                    if (data.data?.siguiente_factura_sugerida) {
                        this.numeroFacturaSugerido = data.data.siguiente_factura_sugerida;
                    }

                    this.loteResultado = data.data;
                    this.tarjetasImpresas = [];
                    this.modalLoteExitoso = true;
                    this.personasSeleccionadas = [];
                    this.asignaciones = [];
                    this.destinoPersonaId = 'TODOS';
                    this.respaldoDescuento = '';
                    this.numeroFactura = '';
                    this.facturaAutoCompletada = false;
                } else {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.mostrarToast(firstErr || data.message || 'No se pudo procesar el cobro.', 'error');
                }
            } catch (e) {
                this.mostrarToast('Error de conexión con el servidor.', 'error');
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
                email: '',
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
                this.mostrarToast('Complete Nombres y Apellidos del alumno.', 'warning');
                return;
            }
            this.guardandoParticular = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const payload = {
                    nombres: this.nuevoParticular.nombres.trim().toUpperCase(),
                    apellidos: this.nuevoParticular.apellidos.trim().toUpperCase(),
                    ci: this.nuevoParticular.ci ? this.nuevoParticular.ci.trim().toUpperCase() : '',
                    expedido: this.nuevoParticular.expedido,
                    telefono: this.nuevoParticular.telefono,
                    email: this.nuevoParticular.email,
                };
                const res = await fetch(cfg.routes.registrarParticular, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.abrirModalParticular = false;
                    this.agregarPersonaSeleccionada(data.persona);
                    this.mostrarToast(`${data.persona.nombre_completo} registrado y agregado.`, 'success');
                } else {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.mostrarToast(firstErr || data.message || 'No se pudo registrar al alumno.', 'error');
                }
            } catch (e) {
                this.mostrarToast('Error de conexión con el servidor.', 'error');
            } finally {
                this.guardandoParticular = false;
            }
        },
    };
};
