/**
 * Módulo Alumnos y Expediente (SISCOE)
 * Controladores Alpine separados de Blade para mantener Atomic Design puro.
 */
window.alumnosDirectorioApp = function () {
    return {
        modalEditar: false,
        form: {
            id: null,
            nombres: '',
            paterno: '',
            materno: '',
            ci: '',
            telf_cel: '',
            direccion: '',
            esParticular: true,
            url: '',
        },
        abrirModalEditar(datos) {
            this.form = { ...datos };
            this.modalEditar = true;
        },
    };
};

window.expedienteAlumnoApp = function (cfg) {
    const norm = (s) => (s || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    return {
        horariosActivos: cfg.horariosActivos || [],
        modalEditar: Boolean(cfg.abrirEditarInicial),
        form: cfg.form || {
            id: null,
            nombres: '',
            paterno: '',
            materno: '',
            ci: '',
            telf_cel: '',
            direccion: '',
            esParticular: true,
            url: '',
        },
        modalCambioHorario: false,
        cambioHorario: {
            tarjetaId: null,
            horarioActualId: null,
            disciplinaId: null,
            disciplina: '',
            horarioActual: '',
            diasActual: '',
            profesorActual: '',
            nuevoHorarioId: '',
            busqueda: '',
            soloMismaDisciplina: true,
        },
        modalRetiro: false,
        modalReposicion: false,
        reposicion: {
            url: '',
            disciplina: '',
            codigoTarjeta: '',
            numeroFactura: '',
            motivo: 'Reposición por pérdida de tarjeta física',
        },
        retiro: {
            url: '',
            disciplina: '',
            modalidad: '',
            facturaOriginal: '',
            importePagado: 0,
            clasesTotales: 1,
            clasesAsistidas: 0,
            montoRetenido: 0,
            otrosActivos: [],
            nuevaFactura: '',
            motivo: '',
        },

        abrirModalCambioHorario(datos) {
            this.cambioHorario = {
                ...datos,
                nuevoHorarioId: '',
                busqueda: '',
                soloMismaDisciplina: true,
            };
            this.modalCambioHorario = true;
        },

        get horariosParaCambio() {
            const q = norm(this.cambioHorario.busqueda.trim());
            return this.horariosActivos.filter(h => {
                if (String(h.id) === String(this.cambioHorario.horarioActualId)) return false;
                if (this.cambioHorario.soloMismaDisciplina && this.cambioHorario.disciplinaId) {
                    if (String(h.disciplina_id) !== String(this.cambioHorario.disciplinaId)) return false;
                }
                if (q !== '') {
                    const txt = norm(`${h.rango_horario} ${h.dias} ${h.instructor} ${h.disciplina_nombre}`);
                    if (!txt.includes(q)) return false;
                }
                return true;
            });
        },

        get horarioElegidoCambio() {
            if (!this.cambioHorario.nuevoHorarioId) return null;
            return this.horariosActivos.find(h => String(h.id) === String(this.cambioHorario.nuevoHorarioId)) || null;
        },

        abrirModalReposicion(datos) {
            this.reposicion = {
                ...datos,
                numeroFactura: '',
                motivo: 'Reposición por pérdida de tarjeta física',
            };
            this.modalReposicion = true;
        },

        abrirModalRetiro(datos) {
            this.retiro = {
                ...datos,
                montoRetenido: 0,
                nuevaFactura: '',
                motivo: '',
            };
            this.recalcularRetiro();
            this.modalRetiro = true;
        },

        recalcularRetiro() {
            const tot = Math.max(1, Number(this.retiro.clasesTotales || 1));
            const usadas = Math.max(0, Math.min(tot, Number(this.retiro.clasesAsistidas || 0)));
            const pagado = Number(this.retiro.importePagado || 0);
            this.retiro.clasesAsistidas = usadas;
            this.retiro.montoRetenido = usadas > 0 ? Number(((pagado / tot) * usadas).toFixed(2)) : 0;
        },

        get montoDevolverRetiro() {
            const pagado = Number(this.retiro.importePagado || 0);
            const retenido = Math.min(pagado, Math.max(0, Number(this.retiro.montoRetenido || 0)));
            return Math.max(0, Number((pagado - retenido).toFixed(2)));
        },

        get totalNuevaFacturaRetiro() {
            const sumaOtros = (this.retiro.otrosActivos || []).reduce((acc, o) => acc + Number(o.importe || 0), 0);
            const pagado = Number(this.retiro.importePagado || 0);
            const retenido = Math.min(pagado, Math.max(0, Number(this.retiro.montoRetenido || 0)));
            return Number((sumaOtros + retenido).toFixed(2));
        },
    };
};
