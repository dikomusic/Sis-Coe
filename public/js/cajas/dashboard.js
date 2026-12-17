/**
 * Módulo Panel de Caja — Buscador Rápido y Alta Exprés de Particular (SISCOE)
 */
window.dashboardCajaApp = function (cfg) {
    return {
        criterioBusqueda: '',
        buscando: false,
        resultados: [],
        sinResultados: false,

        abrirModalParticular: false,
        guardandoParticular: false,
        errorParticular: '',
        nuevoParticular: {
            nombres: '',
            apellidos: '',
            ci: '',
            expedido: 'LP',
            telefono: '',
            email: '',
        },

        enfocarBuscador() {
            this.$nextTick(() => {
                if (this.$refs.inputBuscador) this.$refs.inputBuscador.focus();
            });
        },

        limpiarBusqueda() {
            this.criterioBusqueda = '';
            this.resultados = [];
            this.sinResultados = false;
            this.enfocarBuscador();
        },

        async ejecutarBusqueda() {
            const q = this.criterioBusqueda.trim();
            this.sinResultados = false;
            if (q.length < 2) {
                this.resultados = [];
                return;
            }

            this.buscando = true;
            try {
                const res = await fetch(`${cfg.buscarPersonaUrl}?q=${encodeURIComponent(q)}`);
                if (res.ok) {
                    const data = await res.json();
                    this.resultados = Array.isArray(data) ? data : [];
                    this.sinResultados = this.resultados.length === 0;
                }
            } catch (e) {
                console.error('Error al buscar cliente:', e);
            } finally {
                this.buscando = false;
            }
        },

        abrirModalNuevoParticular() {
            const q = this.criterioBusqueda.trim();
            this.errorParticular = '';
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
            this.errorParticular = '';
            if (!this.nuevoParticular.nombres.trim() || !this.nuevoParticular.apellidos.trim()) {
                this.errorParticular = 'Complete Nombres y Apellidos.';
                return;
            }

            this.guardandoParticular = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const payload = {
                    ...this.nuevoParticular,
                    nombres: this.nuevoParticular.nombres.trim().toUpperCase(),
                    apellidos: this.nuevoParticular.apellidos.trim().toUpperCase(),
                    ci: this.nuevoParticular.ci ? this.nuevoParticular.ci.trim().toUpperCase() : null,
                };
                const res = await fetch(cfg.registrarParticularUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();
                if (res.ok && data.success && data.persona) {
                    window.location.href = `${cfg.ventanillaUrl}?persona_id=${data.persona.id}`;
                } else {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.errorParticular = firstErr || data.message || 'No se pudo registrar el particular.';
                }
            } catch (e) {
                this.errorParticular = 'Error de conexión con el servidor.';
            } finally {
                this.guardandoParticular = false;
            }
        },
    };
};
