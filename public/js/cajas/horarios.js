/**
 * Módulo Horarios y Cupos — SOLO VISUALIZACIÓN (SISCOE)
 * Mapa semanal limpio, tabla de consulta de cupos y nómina imprimible.
 */
window.horariosVisualApp = function (cfg) {
    const normalizar = (str) => (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const escaparHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const params = new URLSearchParams(window.location.search);
    const paramVista = params.get('vista');
    const vistaInicial = ['mapa', 'lista'].includes(paramVista) ? paramVista : 'mapa';
    const buscarInicial = params.get('buscar') || '';
    const hoyDia = new Date().getDay();
    const diaMovilInicial = (hoyDia >= 1 && hoyDia <= 6) ? hoyDia : 2;

    return {
        vistaTurnos: vistaInicial,
        soloErroresMapa: false,
        diaMapaMovil: diaMovilInicial,

        todos: cfg.todos || [],
        criterio: buscarInicial,
        filtroFranja: 'TODAS',
        filtroAmbiente: '',
        filtroDisciplina: 'TODAS',
        filtroEstado: 'TODOS',

        // Modal Nómina (Solo lectura + Imprimir)
        modalAlumnos: false,
        turnoSeleccionado: null,
        subfiltroModal: 'ACTIVOS',
        busquedaAlumnoModal: '',

        cambiarVistaTurnos(nuevaVista) {
            this.vistaTurnos = nuevaVista;
            const url = new URL(window.location);
            url.searchParams.set('vista', nuevaVista);
            window.history.replaceState({}, '', url);
        },

        get tieneFiltrosActivos() {
            return this.criterio.trim() !== ''
                || this.filtroFranja !== 'TODAS'
                || this.filtroAmbiente !== ''
                || this.filtroDisciplina !== 'TODAS'
                || this.filtroEstado !== 'TODOS'
                || this.soloErroresMapa;
        },

        get turnosFiltrados() {
            const palabras = this.criterio.trim()
                ? normalizar(this.criterio.trim()).split(/\s+/).filter(Boolean)
                : [];

            return this.todos.filter(t => {
                if (this.filtroDisciplina !== 'TODAS' && t.disciplina_nombre !== this.filtroDisciplina) return false;
                if (this.filtroAmbiente !== '' && t.ambiente !== this.filtroAmbiente) return false;

                if (this.filtroFranja !== 'TODAS' && !t.es_acceso_libre) {
                    const diasNorm = normalizar(t.dias);
                    if (this.filtroFranja === 'SABADOS' && !diasNorm.includes('sab')) return false;
                    if (this.filtroFranja === 'MANANA' && t.hora_minutos >= 720) return false;
                    if (this.filtroFranja === 'TARDE' && (t.hora_minutos < 720 || t.hora_minutos >= 1080)) return false;
                    if (this.filtroFranja === 'NOCHE' && t.hora_minutos < 1080) return false;
                }

                if (this.filtroEstado === 'DISPONIBLE' && t.estado === 'LLENO') return false;
                if (this.filtroEstado === 'CRITICO' && t.estado !== 'CRITICO') return false;
                if (this.filtroEstado === 'LLENO' && t.estado !== 'LLENO') return false;
                if (this.filtroEstado === 'CON_ERROR' && !t.tiene_error) return false;

                if (palabras.length > 0) {
                    const txt = normalizar(`${t.disciplina_nombre} ${t.instructor_nombre} ${t.dias} ${t.horario_str} ${t.ambiente} ${t.nivel}`);
                    return palabras.every(p => txt.includes(p));
                }
                return true;
            });
        },

        get turnosAccesoLibre() {
            return this.turnosFiltrados.filter(t => t.es_acceso_libre);
        },

        get turnosConCupo() {
            return this.turnosFiltrados.filter(t => !t.es_acceso_libre);
        },

        get turnosMapaBase() {
            return this.soloErroresMapa
                ? this.turnosConCupo.filter(t => t.tiene_error)
                : this.turnosConCupo;
        },

        get resumenAlertasMapa() {
            const r = { total: 0, choqueDocente: 0, sinDocente: 0, choqueAmbiente: 0, cupoPiscina: 0, horaInvalida: 0 };
            for (const t of this.turnosConCupo) {
                if (!t.tiene_error) continue;
                r.total++;
                for (const al of (t.alertas || [])) {
                    if (al.tipo === 'CHOQUE_DOCENTE') r.choqueDocente++;
                    if (al.tipo === 'SIN_DOCENTE') r.sinDocente++;
                    if (al.tipo === 'CHOQUE_AMBIENTE') r.choqueAmbiente++;
                    if (al.tipo === 'CUPO_PISCINA_DOBLE') r.cupoPiscina++;
                    if (al.tipo === 'HORA_INVALIDA') r.horaInvalida++;
                }
            }
            return r;
        },

        get diasMapaVisible() {
            const base = [
                { codigo: 1, nombre: 'Lunes', corto: 'LUN' },
                { codigo: 2, nombre: 'Martes', corto: 'MAR' },
                { codigo: 3, nombre: 'Miércoles', corto: 'MIÉ' },
                { codigo: 4, nombre: 'Jueves', corto: 'JUE' },
                { codigo: 5, nombre: 'Viernes', corto: 'VIE' },
                { codigo: 6, nombre: 'Sábado', corto: 'SÁB' },
            ];
            if (this.turnosMapaBase.some(t => (t.dias_codigos || []).includes(7))) {
                base.push({ codigo: 7, nombre: 'Domingo', corto: 'DOM' });
            }
            return base;
        },

        get filasMapaHorario() {
            const mapaHoras = new Map();
            for (const t of this.turnosMapaBase) {
                const bloqueIni = Math.floor((t.hora_minutos || 0) / 60);
                const finMin = Math.max(t.hora_fin_minutos || 0, (t.hora_minutos || 0) + 1);
                const bloqueFin = Math.floor((finMin - 1) / 60);
                for (let b = bloqueIni; b <= bloqueFin; b++) {
                    if (!mapaHoras.has(b)) {
                        mapaHoras.set(b, {
                            hora: b,
                            horaStr: String(b).padStart(2, '0') + ':00',
                            totalFila: 0,
                        });
                    }
                    if (b === bloqueIni) {
                        mapaHoras.get(b).totalFila++;
                    }
                }
            }
            return Array.from(mapaHoras.values()).sort((a, b) => a.hora - b.hora);
        },

        obtenerAlertasTurnoDia(turno, diaCodigo) {
            if (!turno || !turno.alertas_por_dia) return [];
            return turno.alertas_por_dia[String(diaCodigo)] || [];
        },

        nivelAlertaTurnoDia(turno, diaCodigo) {
            const lista = this.obtenerAlertasTurnoDia(turno, diaCodigo);
            if (lista.length === 0) return null;
            return lista.some(a => a.nivel === 'error') ? 'error' : 'warning';
        },

        obtenerTurnosCelda(horaBloque, diaCodigo) {
            const winIni = horaBloque * 60;
            const winFin = (horaBloque + 1) * 60;
            return this.turnosMapaBase
                .filter(t => {
                    if (!(t.dias_codigos || []).includes(diaCodigo)) return false;
                    const ini = t.hora_minutos || 0;
                    const fin = Math.max(t.hora_fin_minutos || 0, ini + 1);
                    return ini < winFin && fin > winIni;
                })
                .map(t => ({
                    ...t,
                    _esContinuacion: Math.floor((t.hora_minutos || 0) / 60) < horaBloque,
                }));
        },

        obtenerTurnosDiaCompleto(diaCodigo) {
            return this.turnosMapaBase.filter(t => (t.dias_codigos || []).includes(diaCodigo));
        },

        contarTurnosDia(diaCodigo) {
            return this.turnosMapaBase.filter(t => (t.dias_codigos || []).includes(diaCodigo)).length;
        },

        contarAlertasDia(diaCodigo) {
            return this.turnosConCupo.filter(t => this.obtenerAlertasTurnoDia(t, diaCodigo).length > 0).length;
        },

        nombreCortoProfesor(nombre) {
            if (!nombre) return 'Sin asignar';
            return nombre.trim().split(/\s+/).slice(0, 2).join(' ');
        },

        estiloDisciplinaMapa(nombreDisciplina) {
            const n = normalizar(nombreDisciplina);
            if (n.includes('natacion ninos')) return 'bg-sky-50/90 dark:bg-sky-950/30 border-l-sky-500 border border-sky-200/80 dark:border-sky-800/60';
            if (n.includes('natacion')) return 'bg-cyan-50/90 dark:bg-cyan-950/30 border-l-cyan-600 border border-cyan-200/80 dark:border-cyan-800/60';
            if (n.includes('taekwondo') || n.includes('taekwon')) return 'bg-rose-50/70 dark:bg-rose-950/25 border-l-rose-500 border border-rose-200/70 dark:border-rose-800/50';
            if (n.includes('ballet')) return 'bg-pink-50/80 dark:bg-pink-950/25 border-l-pink-500 border border-pink-200/70 dark:border-pink-800/50';
            if (n.includes('baile')) return 'bg-fuchsia-50/80 dark:bg-fuchsia-950/25 border-l-fuchsia-500 border border-fuchsia-200/70 dark:border-fuchsia-800/50';
            if (n.includes('futsal')) return 'bg-emerald-50/80 dark:bg-emerald-950/25 border-l-emerald-600 border border-emerald-200/70 dark:border-emerald-800/50';
            if (n.includes('basquet')) return 'bg-orange-50/80 dark:bg-orange-950/25 border-l-orange-500 border border-orange-200/70 dark:border-orange-800/50';
            if (n.includes('voleib')) return 'bg-amber-50/70 dark:bg-amber-950/25 border-l-amber-500 border border-amber-200/70 dark:border-amber-800/50';
            if (n.includes('ajedrez')) return 'bg-indigo-50/80 dark:bg-indigo-950/25 border-l-indigo-500 border border-indigo-200/70 dark:border-indigo-800/50';
            if (n.includes('yoga')) return 'bg-teal-50/80 dark:bg-teal-950/25 border-l-teal-500 border border-teal-200/70 dark:border-teal-800/50';
            return 'bg-slate-50/90 dark:bg-slate-800/50 border-l-slate-500 border border-slate-200 dark:border-slate-700';
        },

        get alumnosFiltradosEnModal() {
            if (!this.turnoSeleccionado) return [];
            let lista = this.turnoSeleccionado.alumnos || [];

            if (this.subfiltroModal === 'ACTIVOS') {
                lista = lista.filter(a => a.es_activo);
            } else if (this.subfiltroModal === 'EX_ALUMNOS') {
                lista = lista.filter(a => !a.es_activo);
            }

            if (this.busquedaAlumnoModal.trim() !== '') {
                const q = normalizar(this.busquedaAlumnoModal.trim());
                lista = lista.filter(a => normalizar(`${a.nombre} ${a.ci} ${a.factura}`).includes(q));
            }
            return lista;
        },

        resetearFiltros() {
            this.criterio = '';
            this.filtroFranja = 'TODAS';
            this.filtroAmbiente = '';
            this.filtroDisciplina = 'TODAS';
            this.filtroEstado = 'TODOS';
            this.soloErroresMapa = false;
        },

        abrirListaAlumnos(turno) {
            this.turnoSeleccionado = turno;
            this.subfiltroModal = turno.total_activos > 0 ? 'ACTIVOS' : 'TODOS';
            this.busquedaAlumnoModal = '';
            this.modalAlumnos = true;
        },

        imprimirNominaProfesor() {
            const t = this.turnoSeleccionado;
            if (!t) return;
            const activos = (t.alumnos || []).filter(a => a.es_activo);
            const filas = activos.length > 0
                ? activos.map((a, idx) => `
                    <tr>
                        <td style="text-align:center;">${idx + 1}</td>
                        <td><strong>${escaparHtml(a.nombre)}</strong></td>
                        <td style="font-family:monospace;">${escaparHtml(a.ci || 'S/CI')}</td>
                        <td style="font-family:monospace;">${escaparHtml(a.telefono || '—')}</td>
                        <td style="text-align:center;font-family:monospace;">${escaparHtml(a.vence || '—')}</td>
                        <td></td>
                    </tr>`).join('')
                : '<tr><td colspan="6" style="text-align:center;padding:18px;color:#64748b;">Sin alumnos activos inscritos actualmente en este turno.</td></tr>';

            const w = window.open('', '_blank', 'width=850,height=700');
            if (!w) return;
            w.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Nómina ${escaparHtml(t.disciplina_nombre)} ${escaparHtml(t.horario_str)}</title>
                <style>
                    body { font-family: Arial, sans-serif; font-size: 12px; color: #0f172a; margin: 24px; }
                    h1 { font-size: 15px; margin: 0 0 4px; text-transform: uppercase; }
                    .meta { font-size: 11px; color: #334155; margin-bottom: 14px; border-bottom: 2px solid #0f172a; padding-bottom: 8px; }
                    table { width: 100%; border-collapse: collapse; }
                    th { background: #0f172a; color: #fff; font-size: 10px; text-transform: uppercase; padding: 6px 8px; text-align: left; }
                    td { border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 11px; }
                    .footer { margin-top: 28px; display: flex; justify-content: space-between; font-size: 10px; color: #475569; }
                </style></head><body>
                <h1>Círculo de Oficiales del Ejército — Nómina de Alumnos Activos</h1>
                <div class="meta">
                    <strong>Disciplina:</strong> ${escaparHtml(t.disciplina_nombre)} &nbsp;|&nbsp;
                    <strong>Horario:</strong> ${escaparHtml(t.horario_str)} (${escaparHtml(t.dias)}) &nbsp;|&nbsp;
                    <strong>Docente:</strong> ${escaparHtml(t.instructor_nombre)} &nbsp;|&nbsp;
                    <strong>Ambiente:</strong> ${escaparHtml(t.ambiente || 'COE')}<br>
                    <strong>Inscritos Activos:</strong> ${activos.length} / ${t.es_acceso_libre ? 'LIBRE' : t.cupo_max} &nbsp;|&nbsp;
                    <strong>Emitido:</strong> ${new Date().toLocaleDateString('es-BO')}
                </div>
                <table>
                    <thead><tr><th style="width:36px;text-align:center;">#</th><th>Alumno</th><th style="width:95px;">CI</th><th style="width:95px;">Teléfono</th><th style="width:85px;text-align:center;">Vence</th><th style="width:150px;">Observaciones / Firma</th></tr></thead>
                    <tbody>${filas}</tbody>
                </table>
                <div class="footer"><span>Documento operativo generado por SISCOE · Ventanilla Cajas</span><span>Firma Docente: __________________________</span></div>
                <script>window.onload = function(){ window.print(); };<\/script>
            </body></html>`);
            w.document.close();
        },
    };
};
