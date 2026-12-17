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

        // Modal Nómina (Solo lectura + Imprimir, carga bajo demanda AJAX)
        modalAlumnos: false,
        cargandoNomina: false,
        nominaCache: {},
        turnoSeleccionado: null,
        subfiltroModal: 'ACTIVOS',
        busquedaAlumnoModal: '',

        // Modal Compartir PNG por WhatsApp
        modalCompartir: false,
        shareFeedback: '',
        shareFeedbackTipo: 'ok',
        shareCfg: {
            disciplina: 'PISCINA_COMPLETA',
            titulo: (cfg.temporadaActiva === 'VACACIONES') ? 'HORARIO VACACIONAL' : 'HORARIO NORMAL',
            mostrarCupos: true,
            mostrarProfesor: true,
            mostrarTarifas: true,
            ocultarAgotados: false,
            telefono: '',
        },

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
            const url = new URL(window.location);
            if (url.searchParams.has('buscar')) {
                url.searchParams.delete('buscar');
                window.history.replaceState({}, '', url);
            }
        },

        get disciplinasParaCompartir() {
            const set = new Set();
            for (const t of this.todos) {
                if (t.disciplina_nombre) set.add(t.disciplina_nombre);
            }
            return Array.from(set).sort();
        },

        abrirModalCompartir() {
            this.shareFeedback = '';
            this.shareCfg.titulo = (cfg.temporadaActiva === 'VACACIONES') ? 'HORARIO VACACIONAL' : 'HORARIO NORMAL';
            if (this.filtroDisciplina && this.filtroDisciplina !== 'TODAS') {
                this.shareCfg.disciplina = this.filtroDisciplina;
            } else {
                const hayPiscina = this.todos.some(t => /NATACION|PISCINA/i.test(t.disciplina_nombre || ''));
                this.shareCfg.disciplina = hayPiscina ? 'PISCINA_COMPLETA' : (this.disciplinasParaCompartir[0] || '');
            }
            this.modalCompartir = true;
            this.$nextTick(() => this.actualizarPreviewShare());
        },

        obtenerDatosShareActual() {
            const disc = this.shareCfg.disciplina;
            const esPiscinaCompleta = disc === 'PISCINA_COMPLETA';
            const disciplinasObjetivo = esPiscinaCompleta
                ? ['NATACION', 'NATACION NIÑOS', 'PISCINA LIBRE']
                : [disc];

            let turnos = this.todos.filter(t => {
                const nombre = (t.disciplina_nombre || '').toUpperCase();
                if (esPiscinaCompleta) {
                    return nombre.includes('NATACION') || nombre.includes('PISCINA');
                }
                return nombre === (disc || '').toUpperCase();
            });

            if (this.shareCfg.ocultarAgotados) {
                turnos = turnos.filter(t => t.es_acceso_libre || (t.estado !== 'LLENO' && Number(t.cupos_libres) > 0));
            }

            const tarifasMapa = cfg.tarifasPorDisciplina || {};
            const tarifasGrupos = [];
            for (const d of disciplinasObjetivo) {
                const key = (d || '').toUpperCase();
                if (tarifasMapa[key] && tarifasMapa[key].length > 0) {
                    tarifasGrupos.push({ disciplina: key, items: tarifasMapa[key] });
                }
            }

            const esDisciplinaPiscina = esPiscinaCompleta || /NATACION|PISCINA/i.test(disc || '');
            const cicloTexto = (esDisciplinaPiscina && cfg.cicloPiscinaActivo)
                ? `Ciclo 4 sem.: ${cfg.cicloPiscinaActivo.inicio_fmt} → ${cfg.cicloPiscinaActivo.fin_fmt}`
                : '';

            return {
                titulo: this.shareCfg.titulo || 'HORARIO OFICIAL',
                subtitulo: esPiscinaCompleta ? 'PISCINA COE · NATACIÓN Y PISCINA LIBRE' : (disc || 'DISCIPLINAS COE'),
                turnos,
                tarifasGrupos,
                cicloTexto,
                esModoAgrupado: esPiscinaCompleta,
                mostrarCupos: this.shareCfg.mostrarCupos,
                mostrarProfesor: this.shareCfg.mostrarProfesor,
                mostrarTarifas: this.shareCfg.mostrarTarifas,
                logoUrl: cfg.logoUrl || '',
            };
        },

        actualizarPreviewShare() {
            if (!window.renderHorarioPngCanvas || !this.$refs.canvasHorarioShare) return;
            window.renderHorarioPngCanvas(this.$refs.canvasHorarioShare, this.obtenerDatosShareActual());
        },

        obtenerBlobPng() {
            return new Promise((resolve) => {
                const canvas = this.$refs.canvasHorarioShare;
                if (!canvas) return resolve(null);
                canvas.toBlob((blob) => resolve(blob), 'image/png', 1.0);
            });
        },

        nombreArchivoPng() {
            const tit = (this.shareCfg.titulo || 'HORARIO').replace(/[^A-Z0-9]+/gi, '_').replace(/^_|_$/g, '');
            const disc = (this.shareCfg.disciplina || 'COE').replace(/[^A-Z0-9]+/gi, '_').replace(/^_|_$/g, '');
            const fecha = new Date().toISOString().slice(0, 10);
            return `${tit}_${disc}_${fecha}.png`;
        },

        mostrarMensajeShare(msg, tipo = 'ok') {
            this.shareFeedback = msg;
            this.shareFeedbackTipo = tipo;
        },

        async copiarImagenPng() {
            const blob = await this.obtenerBlobPng();
            if (!blob) return;
            try {
                if (navigator.clipboard && window.ClipboardItem) {
                    await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                    this.mostrarMensajeShare('Imagen PNG copiada. Presiona Ctrl + V en WhatsApp para enviarla.', 'ok');
                    return true;
                }
            } catch (e) {
                // Fallback a descarga directa si el navegador restringe ClipboardItem
            }
            this.descargarImagenPng();
            this.mostrarMensajeShare('Tu navegador no permitió copiar directo; se descargó el PNG listo para adjuntar.', 'ok');
            return false;
        },

        async descargarImagenPng() {
            const blob = await this.obtenerBlobPng();
            if (!blob) return;
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = this.nombreArchivoPng();
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1500);
            this.mostrarMensajeShare('Imagen PNG descargada correctamente.', 'ok');
        },

        async enviarPorWhatsapp() {
            const datos = this.obtenerDatosShareActual();
            const blob = await this.obtenerBlobPng();
            const texto = `*CÍRCULO DE OFICIALES DEL EJÉRCITO (COE)*\n📅 *${datos.titulo}*\n🏅 *${datos.subtitulo}*${datos.cicloTexto ? `\n🗓️ ${datos.cicloTexto}` : ''}\n\nTe enviamos la imagen actualizada con horarios y cupos disponibles.`;

            // En celulares/tablets con Web Share API para archivos: adjunta el PNG directamente
            if (blob && navigator.canShare) {
                try {
                    const archivo = new File([blob], this.nombreArchivoPng(), { type: 'image/png' });
                    if (navigator.canShare({ files: [archivo] })) {
                        await navigator.share({ files: [archivo], title: datos.titulo, text: texto });
                        this.mostrarMensajeShare('Imagen compartida desde el dispositivo.', 'ok');
                        return;
                    }
                } catch (e) {
                    // Usuario canceló share nativo o navegador no lo permitió; continúa a WhatsApp Web
                }
            }

            // En PC: copia la imagen al portapapeles y abre WhatsApp con el mensaje listo
            const copiado = await this.copiarImagenPng();
            const telLimpio = (this.shareCfg.telefono || '').replace(/\D+/g, '');
            const numeroConCodigo = telLimpio
                ? (telLimpio.startsWith('591') ? telLimpio : '591' + telLimpio)
                : '';
            const urlWa = numeroConCodigo
                ? `https://wa.me/${numeroConCodigo}?text=${encodeURIComponent(texto)}`
                : `https://api.whatsapp.com/send?text=${encodeURIComponent(texto)}`;

            window.open(urlWa, '_blank', 'noopener');
            if (copiado) {
                this.mostrarMensajeShare('WhatsApp abierto + imagen copiada. Solo presiona Ctrl + V y Enter.', 'ok');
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
                const resp = await fetch(`${cfg.nominaBase}/${turno.id}/nomina`, {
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
    };
};
