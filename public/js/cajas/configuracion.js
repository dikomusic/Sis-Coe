/**
 * Módulo Configuración de Oferta — 4 Submódulos CRUD (SISCOE)
 * 1. Turnos y Horarios (+ Temporada)
 * 2. Profesores (Lista + Acordeón + Anti-duplicados)
 * 3. Ciclo Piscina (4 Semanas)
 * 4. Disciplinas y Tarifas
 */
window.configuracionOfertaApp = function (cfg) {
    const normalizar = (str) => (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const escaparHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const paramTab = new URLSearchParams(window.location.search).get('tab');
    const tabInicial = ['horarios', 'profesores', 'ciclo', 'disciplinas'].includes(paramTab) ? paramTab : 'horarios';

    return {
        tab: tabInicial,

        // Datos Turnos
        todos: cfg.todos || [],
        busquedaTurno: '',
        filtroDisciplinaTurno: 'TODAS',
        filtroEstadoTurno: 'ACTIVOS',

        // Datos Profesores y Disciplinas
        profesores: cfg.profesores || [],
        disciplinas: cfg.disciplinas || [],
        areasDisponibles: cfg.areasDisponibles || [],
        busquedaProfesor: '',
        filtroArea: 'TODAS',
        filtroRapidoProf: 'ACTIVO',
        ordenProf: 'nombre',
        busquedaDisciplina: '',
        profExpandido: {},
        discExpandida: {},

        // Modal Nómina (carga bajo demanda AJAX)
        modalAlumnos: false,
        cargandoNomina: false,
        nominaCache: {},
        turnoSeleccionado: null,
        subfiltroModal: 'ACTIVOS',
        busquedaAlumnoModal: '',

        // Modal CRUD Turno
        modalAdmin: false,
        modoAdmin: 'crear',
        confirmandoEliminarTurno: false,
        formAdmin: {
            url: cfg.routes.horariosStore,
            disciplina_id: cfg.defaultDisciplinaId || '',
            instructor_id: '',
            ambiente_id: '',
            nivel_id: '',
            dias_resumen: 'MARTES A VIERNES',
            hora_inicio: '08:00',
            hora_fin: '09:00',
            capacidad_maxima: 18,
            temporada: cfg.temporadaActiva || 'REGULAR',
            activo: true,
        },

        // Modal CRUD Profesor
        modalProfesor: false,
        formProfesor: {
            id: null,
            action: cfg.routes.profesoresStore,
            nombres: '',
            paterno: '',
            materno: '',
            ci: '',
            telf_cel: '',
            especialidad: '',
            estado: 'ACTIVO',
            total_horarios: 0,
        },

        // Modal CRUD Disciplina (Admin)
        modalDisciplina: false,
        formDisciplina: {
            id: null,
            action: cfg.routes.disciplinasStore,
            nombre: '',
            descripcion: '',
            activo: true,
        },

        cambiarTab(nuevaTab) {
            this.tab = nuevaTab;
            const url = new URL(window.location);
            url.searchParams.set('tab', nuevaTab);
            window.history.replaceState({}, '', url);
        },

        // ========== SUBMÓDULO 1: TURNOS Y HORARIOS ==========
        get conteoTurnos() {
            let activos = 0, pausados = 0, alertas = 0;
            for (const t of this.todos) {
                if (t.activo) {
                    activos++;
                    if (t.tiene_error) alertas++;
                } else {
                    pausados++;
                }
            }
            return { activos, pausados, alertas, todos: this.todos.length };
        },

        get turnosAdminFiltrados() {
            const palabras = this.busquedaTurno.trim()
                ? normalizar(this.busquedaTurno.trim()).split(/\s+/).filter(Boolean)
                : [];

            return this.todos.filter(t => {
                if (this.filtroEstadoTurno === 'ACTIVOS' && !t.activo) return false;
                if (this.filtroEstadoTurno === 'PAUSADOS' && t.activo) return false;
                if (this.filtroEstadoTurno === 'ALERTAS' && (!t.activo || !t.tiene_error)) return false;
                if (this.filtroDisciplinaTurno !== 'TODAS' && t.disciplina_nombre !== this.filtroDisciplinaTurno) return false;

                if (palabras.length > 0) {
                    const txt = normalizar(`${t.disciplina_nombre} ${t.instructor_nombre} ${t.dias} ${t.horario_str} ${t.ambiente} ${t.nivel}`);
                    return palabras.every(p => txt.includes(p));
                }
                return true;
            });
        },

        // ========== SUBMÓDULO 2: PROFESORES ==========
        get conteoProfesores() {
            let activos = 0, conTurnos = 0, sinTurnos = 0, inactivos = 0;
            for (const p of this.profesores) {
                if (p.estado === 'ACTIVO') {
                    activos++;
                    if ((p.total_horarios || 0) > 0) conTurnos++;
                    else sinTurnos++;
                } else {
                    inactivos++;
                }
            }
            return { activos, conTurnos, sinTurnos, inactivos, todos: this.profesores.length };
        },

        contarChoquesProfesor(profId) {
            return this.todos.filter(t =>
                t.activo
                && String(t.instructor_id) === String(profId)
                && (t.alertas || []).some(a => a.tipo === 'CHOQUE_DOCENTE')
            ).length;
        },

        tieneAlertaTurno(horarioId) {
            const turno = this.todos.find(t => String(t.id) === String(horarioId));
            return Boolean(turno && turno.tiene_error);
        },

        limpiarFiltrosProfesores() {
            this.busquedaProfesor = '';
            this.filtroArea = 'TODAS';
            this.filtroRapidoProf = 'ACTIVO';
            this.ordenProf = 'nombre';
        },

        urlMapaProfesor(nombreProfesor) {
            return `${cfg.routes.mapaHorarios}?buscar=${encodeURIComponent(nombreProfesor || '')}`;
        },

        get profesoresFiltrados() {
            const palabras = this.busquedaProfesor.trim()
                ? normalizar(this.busquedaProfesor.trim()).split(/\s+/).filter(Boolean)
                : [];

            const lista = this.profesores.filter(p => {
                if (this.filtroRapidoProf === 'ACTIVO' && p.estado !== 'ACTIVO') return false;
                if (this.filtroRapidoProf === 'INACTIVO' && p.estado !== 'INACTIVO') return false;
                if (this.filtroRapidoProf === 'CON_TURNOS' && (p.estado !== 'ACTIVO' || (p.total_horarios || 0) === 0)) return false;
                if (this.filtroRapidoProf === 'SIN_TURNOS' && (p.estado !== 'ACTIVO' || (p.total_horarios || 0) > 0)) return false;

                if (this.filtroArea !== 'TODAS') {
                    const coincideEsp = p.especialidad === this.filtroArea;
                    const coincideDisc = (p.disciplinas_asignadas || []).includes(this.filtroArea);
                    if (!coincideEsp && !coincideDisc) return false;
                }

                if (palabras.length > 0) {
                    const texto = normalizar(`${p.nombre_completo} ${p.ci_completo} ${p.telf_cel} ${p.especialidad} ${(p.disciplinas_asignadas || []).join(' ')}`);
                    if (!palabras.every(pal => texto.includes(pal))) return false;
                }
                return true;
            });

            return [...lista].sort((a, b) => {
                if (this.ordenProf === 'turnos') {
                    return (b.total_horarios - a.total_horarios) || a.nombre_completo.localeCompare(b.nombre_completo);
                }
                if (this.ordenProf === 'alumnos') {
                    return (b.total_alumnos_activos - a.total_alumnos_activos) || a.nombre_completo.localeCompare(b.nombre_completo);
                }
                return a.nombre_completo.localeCompare(b.nombre_completo);
            });
        },

        // ========== SUBMÓDULO 4: DISCIPLINAS ==========
        get disciplinasFiltradas() {
            const q = normalizar(this.busquedaDisciplina.trim());
            if (q === '') return this.disciplinas;
            return this.disciplinas.filter(d => normalizar(`${d.nombre} ${d.descripcion}`).includes(q));
        },

        // ========== MODALES Y ACCIONES ==========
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

        abrirTurnoPorId(horarioId, modo = 'nomina') {
            const turno = this.todos.find(t => String(t.id) === String(horarioId));
            if (!turno) return;
            if (modo === 'editar') {
                this.abrirModalEditar(turno);
            } else {
                this.abrirListaAlumnos(turno);
            }
        },

        async abrirListaAlumnos(turno) {
            this.turnoSeleccionado = turno;
            this.subfiltroModal = turno.total_activos > 0 ? 'ACTIVOS' : 'TODOS';
            this.busquedaAlumnoModal = '';
            this.modalAlumnos = true;

            if (Array.isArray(turno.alumnos)) {
                this.cargandoNomina = false;
                return;
            }
            if (this.nominaCache[turno.id]) {
                turno.alumnos = this.nominaCache[turno.id];
                this.cargandoNomina = false;
                return;
            }

            this.cargandoNomina = true;
            try {
                const resp = await fetch(`${cfg.routes.nominaBase}/${turno.id}/nomina`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (resp.ok) {
                    const data = await resp.json();
                    const lista = Array.isArray(data.alumnos) ? data.alumnos : [];
                    this.nominaCache[turno.id] = lista;
                    turno.alumnos = lista;
                    turno.total_activos = data.total_activos ?? turno.total_activos;
                    turno.total_ex_alumnos = data.total_ex_alumnos ?? turno.total_ex_alumnos;
                    turno.total_historico_personas = data.total_historico_personas ?? turno.total_historico_personas;
                } else {
                    turno.alumnos = [];
                }
            } catch (e) {
                turno.alumnos = [];
            } finally {
                this.cargandoNomina = false;
            }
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

        abrirModalCrear() {
            this.modoAdmin = 'crear';
            this.confirmandoEliminarTurno = false;
            this.formAdmin = {
                url: cfg.routes.horariosStore,
                disciplina_id: cfg.defaultDisciplinaId || '',
                instructor_id: '',
                ambiente_id: '',
                nivel_id: '',
                dias_resumen: 'MARTES A VIERNES',
                hora_inicio: '08:00',
                hora_fin: '09:00',
                capacidad_maxima: 18,
                temporada: cfg.temporadaActiva || 'REGULAR',
                activo: true,
            };
            this.modalAdmin = true;
        },

        abrirModalCrearConProfesor(prof) {
            this.modoAdmin = 'crear';
            this.confirmandoEliminarTurno = false;
            const discMatch = this.disciplinas.find(d => normalizar(d.nombre) === normalizar(prof.especialidad));
            this.formAdmin = {
                url: cfg.routes.horariosStore,
                disciplina_id: discMatch ? String(discMatch.id) : (cfg.defaultDisciplinaId || ''),
                instructor_id: String(prof.id),
                ambiente_id: '',
                nivel_id: '',
                dias_resumen: 'MARTES A VIERNES',
                hora_inicio: '08:00',
                hora_fin: '09:00',
                capacidad_maxima: 18,
                temporada: cfg.temporadaActiva || 'REGULAR',
                activo: true,
            };
            this.modalAdmin = true;
        },

        abrirModalEditar(turno) {
            this.modoAdmin = 'editar';
            this.confirmandoEliminarTurno = false;
            this.formAdmin = {
                url: `${cfg.routes.horariosBase}/${turno.id}`,
                disciplina_id: String(turno.disciplina_id || ''),
                instructor_id: turno.instructor_id ? String(turno.instructor_id) : '',
                ambiente_id: turno.ambiente_id ? String(turno.ambiente_id) : '',
                nivel_id: turno.nivel_id ? String(turno.nivel_id) : '',
                dias_resumen: turno.dias || '',
                hora_inicio: turno.hora_inicio || '08:00',
                hora_fin: turno.hora_fin || '09:00',
                capacidad_maxima: turno.cupo_max || 18,
                temporada: turno.temporada || cfg.temporadaActiva || 'REGULAR',
                activo: Boolean(turno.activo),
            };
            this.modalAdmin = true;
        },

        ajustarHoraFinAutomatica() {
            if (!this.formAdmin.hora_inicio) return;
            // Al editar un turno existente (ej. 1h30 o 2h), solo reajustar si hora_fin quedó inválida
            if (this.modoAdmin === 'editar' && this.formAdmin.hora_fin && this.formAdmin.hora_fin > this.formAdmin.hora_inicio) {
                return;
            }
            const [h, m] = this.formAdmin.hora_inicio.split(':').map(Number);
            if (isNaN(h) || isNaN(m)) return;
            const hFin = Math.min(23, h + 1);
            this.formAdmin.hora_fin = String(hFin).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        },

        abrirModalCrearProfesor() {
            this.formProfesor = {
                id: null,
                action: cfg.routes.profesoresStore,
                nombres: '',
                paterno: '',
                materno: '',
                ci: '',
                telf_cel: '',
                especialidad: '',
                estado: 'ACTIVO',
                total_horarios: 0,
            };
            this.modalProfesor = true;
        },

        abrirModalEditarProfesor(prof) {
            const ciRaw = (prof.ci || '').toString().trim();
            const ciLimpio = ciRaw.toUpperCase().startsWith('INST-') ? '' : ciRaw;
            this.formProfesor = {
                id: prof.id,
                action: `${cfg.routes.profesoresBase}/${prof.id}`,
                nombres: prof.nombres || '',
                paterno: prof.paterno || '',
                materno: prof.materno || '',
                ci: ciLimpio,
                telf_cel: prof.telf_cel || '',
                especialidad: prof.especialidad || '',
                estado: prof.estado || 'ACTIVO',
                total_horarios: prof.total_horarios || 0,
            };
            this.modalProfesor = true;
        },

        abrirModalCrearDisciplina() {
            this.formDisciplina = {
                id: null,
                action: cfg.routes.disciplinasStore,
                nombre: '',
                descripcion: '',
                activo: true,
            };
            this.modalDisciplina = true;
        },

        abrirModalEditarDisciplina(disc) {
            this.formDisciplina = {
                id: disc.id,
                action: `${cfg.routes.disciplinasBase}/${disc.id}`,
                nombre: disc.nombre || '',
                descripcion: disc.descripcion || '',
                activo: Boolean(disc.activo),
            };
            this.modalDisciplina = true;
        },
    };
};
