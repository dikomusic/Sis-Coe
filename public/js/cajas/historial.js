/**
 * Módulo Historial de Cobros y Facturación (SISCOE)
 * Extraído de Blade para mantener Atomic Design puro y código mantenible.
 */
window.historialApp = function () {
    return {
        expandidos: [],
        modalCorregir: false,
        modalAnular: false,
        formCorregir: {
            id: null,
            numero_factura: '',
            total_cobrado: 0,
            nota: '',
            url: '',
        },
        formAnular: {
            id: null,
            numero_factura: '',
            total_cobrado: 0,
            cantidad_turnos: 1,
            es_reposicion: false,
            motivo_anulacion: '',
            url: '',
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
                total_cobrado: Number(data.total_cobrado || 0),
                nota: '',
                url: data.url,
            };
            this.modalCorregir = true;
        },

        abrirModalAnular(data) {
            this.formAnular = {
                id: data.id,
                numero_factura: data.numero_factura || '',
                total_cobrado: Number(data.total_cobrado || 0),
                cantidad_turnos: Number(data.cantidad_turnos || 1),
                es_reposicion: Boolean(data.es_reposicion),
                motivo_anulacion: '',
                url: data.url,
            };
            this.modalAnular = true;
        },
    };
};
