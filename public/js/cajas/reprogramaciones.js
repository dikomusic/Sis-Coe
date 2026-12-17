/**
 * Módulo Reprogramaciones de Tarjetas (SISCOE)
 */
window.reprogramacionesApp = function (cfg) {
    return {
        busquedaTarjeta: '',
        buscandoTarjetas: false,
        tarjetasEncontradas: [],
        tarjetaSeleccionada: null,

        tipoReprogramacion: 'EXTENSION_FECHA',
        nuevaFecha: '',

        busquedaNuevoTitular: '',
        resultadosNuevoTitular: [],
        nuevoTitular: null,
        nuevoHorarioId: '',

        async buscarTarjetas() {
            const q = this.busquedaTarjeta.trim();
            if (q.length < 2) {
                this.tarjetasEncontradas = [];
                return;
            }
            this.buscandoTarjetas = true;
            try {
                const res = await fetch(`${cfg.buscarTarjetasUrl}?q=${encodeURIComponent(q)}`);
                if (res.ok) this.tarjetasEncontradas = await res.json();
            } finally {
                this.buscandoTarjetas = false;
            }
        },

        seleccionarTarjeta(t) {
            this.tarjetaSeleccionada = t;
            this.tipoReprogramacion = 'EXTENSION_FECHA';
            this.nuevaFecha = t.fecha_vencimiento || '';
            this.nuevoHorarioId = String(t.horario_curso_id || '');
            this.nuevoTitular = null;
            this.busquedaNuevoTitular = '';
            this.resultadosNuevoTitular = [];
        },

        limpiarSeleccion() {
            this.tarjetaSeleccionada = null;
            this.busquedaTarjeta = '';
            this.tarjetasEncontradas = [];
        },

        sumarDiasVencimiento(dias) {
            const baseStr = this.tarjetaSeleccionada?.fecha_vencimiento || cfg.hoy;
            const partes = baseStr.split('-');
            if (partes.length !== 3) return;
            const d = new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10));
            d.setDate(d.getDate() + dias);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            this.nuevaFecha = `${y}-${m}-${day}`;
        },

        async buscarNuevoTitular() {
            const q = this.busquedaNuevoTitular.trim();
            if (q.length < 2) {
                this.resultadosNuevoTitular = [];
                return;
            }
            const res = await fetch(`${cfg.buscarPersonaUrl}?q=${encodeURIComponent(q)}`);
            if (res.ok) this.resultadosNuevoTitular = await res.json();
        },
    };
};
