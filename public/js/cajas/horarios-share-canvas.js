/**
 * Motor puro de renderizado PNG (HD 2x) para Afiche de Horarios, Cupos y Tarifas COE.
 * Sin dependencias externas, funciona 100% offline/local y genera imágenes nítidas para WhatsApp.
 */
(function () {
    let logoCache = null;
    let logoCargando = null;

    function cargarLogo(url) {
        if (!url) return Promise.resolve(null);
        if (logoCache && logoCache._srcUrl === url) return Promise.resolve(logoCache);
        if (logoCargando) return logoCargando;

        logoCargando = new Promise((resolve) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                img._srcUrl = url;
                logoCache = img;
                resolve(img);
            };
            img.onerror = () => resolve(null);
            img.src = url;
        });

        return logoCargando;
    }

    function roundRect(ctx, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function truncar(ctx, texto, maxW) {
        const str = String(texto ?? '');
        if (ctx.measureText(str).width <= maxW) return str;
        let out = str;
        while (out.length > 1 && ctx.measureText(out + '…').width > maxW) {
            out = out.slice(0, -1);
        }
        return out + '…';
    }

    function formatearPrecio(val, esPiscinaOGimnasio) {
        if (val === null || val === undefined) return null;
        if (Number(val) === 0 && esPiscinaOGimnasio) return 'Credencial COE';
        return 'Bs ' + (Number.isInteger(Number(val)) ? Number(val) : Number(val).toFixed(2));
    }

    function nombreCorto(nombre) {
        if (!nombre) return 'Por asignar';
        const partes = String(nombre).trim().split(/\s+/);
        return partes.slice(0, 2).join(' ');
    }

    window.renderHorarioPngCanvas = async function (canvas, opts) {
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const W = 920;
        const DPR = 2;
        const PAD = 32;

        const titulo = (opts.titulo || 'HORARIO OFICIAL').toUpperCase();
        const subtitulo = (opts.subtitulo || 'DISCIPLINAS DEPORTIVAS').toUpperCase();
        const turnos = Array.isArray(opts.turnos) ? opts.turnos : [];
        const mostrarCupos = Boolean(opts.mostrarCupos);
        const mostrarProfesor = Boolean(opts.mostrarProfesor);
        const mostrarTarifas = Boolean(opts.mostrarTarifas);
        const esModoAgrupado = Boolean(opts.esModoAgrupado);
        const cicloTexto = opts.cicloTexto || '';
        const tarifasGrupos = Array.isArray(opts.tarifasGrupos) ? opts.tarifasGrupos : [];

        // Calcular altura dinámica exacta
        const headerH = 132;
        const tableHeaderH = 38;
        const rowH = 54;
        const filasTablaH = turnos.length > 0 ? (turnos.length * rowH) : 96;

        let tarifasH = 0;
        if (mostrarTarifas && tarifasGrupos.length > 0) {
            tarifasH += 24; // margen superior
            tarifasH += 42; // título bloque tarifas
            for (const g of tarifasGrupos) {
                if (tarifasGrupos.length > 1) tarifasH += 24;
                tarifasH += (g.items.length * 26) + 10;
            }
            tarifasH += 14;
        }

        const footerH = 56;
        const H = headerH + 22 + tableHeaderH + filasTablaH + tarifasH + 22 + footerH;

        canvas.width = W * DPR;
        canvas.height = H * DPR;
        canvas.style.width = '100%';
        canvas.style.height = 'auto';

        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);

        // Fondo general blanco/slate muy limpio
        ctx.fillStyle = '#F8FAFC';
        ctx.fillRect(0, 0, W, H);

        // ================= CABECERA INSTITUCIONAL COE =================
        const grad = ctx.createLinearGradient(0, 0, W, headerH);
        grad.addColorStop(0, '#0F172A');
        grad.addColorStop(1, '#1E293B');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, headerH);

        // Franja superior magenta COE
        ctx.fillStyle = '#FF0066';
        ctx.fillRect(0, 0, W, 6);

        // Logo COE
        const logoImg = await cargarLogo(opts.logoUrl);
        const logoX = PAD;
        const logoY = 26;
        const logoSize = 78;
        if (logoImg) {
            ctx.save();
            roundRect(ctx, logoX, logoY, logoSize, logoSize, 14);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.clip();
            ctx.drawImage(logoImg, logoX, logoY, logoSize, logoSize);
            ctx.restore();
            ctx.strokeStyle = 'rgba(255, 0, 102, 0.75)';
            ctx.lineWidth = 2;
            roundRect(ctx, logoX, logoY, logoSize, logoSize, 14);
            ctx.stroke();
        } else {
            roundRect(ctx, logoX, logoY, logoSize, logoSize, 14);
            ctx.fillStyle = '#FF0066';
            ctx.fill();
            ctx.fillStyle = '#FFFFFF';
            ctx.font = '900 22px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('COE', logoX + logoSize / 2, logoY + 47);
            ctx.textAlign = 'left';
        }

        // Títulos de cabecera
        const textX = logoX + logoSize + 20;
        ctx.fillStyle = '#EDD00A';
        ctx.font = '800 12px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText('CÍRCULO DE OFICIALES DEL EJÉRCITO', textX, 42);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = '900 29px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText(truncar(ctx, titulo, 520), textX, 76);

        // Subtítulo disciplina (badge pill)
        ctx.font = '800 14px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        const subText = truncar(ctx, subtitulo, 460);
        const subW = ctx.measureText(subText).width + 22;
        roundRect(ctx, textX, 88, subW, 26, 6);
        ctx.fillStyle = '#FF0066';
        ctx.fill();
        ctx.fillStyle = '#FFFFFF';
        ctx.fillText(subText, textX + 11, 106);

        // Info derecha (fecha actualización + ciclo piscina si aplica)
        const fechaHoy = new Date().toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric' });
        ctx.textAlign = 'right';
        ctx.fillStyle = '#94A3B8';
        ctx.font = '600 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText('Actualizado: ' + fechaHoy, W - PAD, 42);

        if (cicloTexto) {
            ctx.font = '700 11.5px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
            const cW = ctx.measureText(cicloTexto).width + 20;
            roundRect(ctx, W - PAD - cW, 86, cW, 28, 7);
            ctx.fillStyle = 'rgba(6, 182, 212, 0.22)';
            ctx.fill();
            ctx.strokeStyle = 'rgba(34, 211, 238, 0.55)';
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = '#A5F3FC';
            ctx.fillText(cicloTexto, W - PAD - 10, 104);
        }
        ctx.textAlign = 'left';

        // ================= CONTENEDOR DE TABLA =================
        const tableX = PAD;
        const tableY = headerH + 22;
        const tableW = W - (PAD * 2);
        const tableTotalH = tableHeaderH + filasTablaH;

        ctx.save();
        roundRect(ctx, tableX, tableY, tableW, tableTotalH, 12);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
        ctx.strokeStyle = '#E2E8F0';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.clip();

        // Encabezado de tabla
        ctx.fillStyle = '#F1F5F9';
        ctx.fillRect(tableX, tableY, tableW, tableHeaderH);
        ctx.strokeStyle = '#E2E8F0';
        ctx.beginPath();
        ctx.moveTo(tableX, tableY + tableHeaderH);
        ctx.lineTo(tableX + tableW, tableY + tableHeaderH);
        ctx.stroke();

        // Posiciones de columnas dinámicas
        const colHoraX = tableX + 18;
        const colDiasX = tableX + 178;
        const colDocX = tableX + 410;
        const colCupoRightX = tableX + tableW - 18;

        ctx.fillStyle = '#475569';
        ctx.font = '800 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText('HORARIO', colHoraX, tableY + 23);
        ctx.fillText(esModoAgrupado ? 'DISCIPLINA / DÍAS' : 'DÍAS / NIVEL', colDiasX, tableY + 23);
        ctx.fillText(mostrarProfesor ? 'DOCENTE / AMBIENTE' : 'AMBIENTE', colDocX, tableY + 23);
        if (mostrarCupos) {
            ctx.textAlign = 'right';
            ctx.fillText('DISPONIBILIDAD', colCupoRightX, tableY + 23);
            ctx.textAlign = 'left';
        }

        // Filas
        if (turnos.length === 0) {
            ctx.fillStyle = '#64748B';
            ctx.font = '600 14px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('No hay turnos disponibles con los filtros seleccionados.', tableX + tableW / 2, tableY + tableHeaderH + 54);
            ctx.textAlign = 'left';
        } else {
            turnos.forEach((t, idx) => {
                const ry = tableY + tableHeaderH + (idx * rowH);
                if (idx % 2 === 1) {
                    ctx.fillStyle = '#F8FAFC';
                    ctx.fillRect(tableX, ry, tableW, rowH);
                }

                // Línea divisoria sutil
                if (idx > 0) {
                    ctx.strokeStyle = '#E2E8F0';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(tableX, ry);
                    ctx.lineTo(tableX + tableW, ry);
                    ctx.stroke();
                }

                // 1. Horario
                ctx.fillStyle = '#0F172A';
                ctx.font = '800 14.5px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
                ctx.fillText(t.horario_str || '', colHoraX, ry + 32);

                // 2. Días / Disciplina / Nivel
                if (esModoAgrupado) {
                    ctx.fillStyle = '#0F172A';
                    ctx.font = '800 12.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText(truncar(ctx, t.disciplina_nombre || '', 215), colDiasX, ry + 23);

                    ctx.fillStyle = '#64748B';
                    ctx.font = '600 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    const subDias = t.dias + (t.nivel && t.nivel !== 'GENERAL' ? ' · ' + t.nivel : '');
                    ctx.fillText(truncar(ctx, subDias, 215), colDiasX, ry + 40);
                } else {
                    ctx.fillStyle = '#1E293B';
                    ctx.font = '700 12.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText(truncar(ctx, t.dias || '', 215), colDiasX, ry + (t.nivel && t.nivel !== 'GENERAL' ? 23 : 32));

                    if (t.nivel && t.nivel !== 'GENERAL') {
                        ctx.fillStyle = '#64748B';
                        ctx.font = '700 10.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                        ctx.fillText(truncar(ctx, t.nivel, 215), colDiasX, ry + 40);
                    }
                }

                // 3. Docente / Ambiente
                const maxDocW = mostrarCupos ? 250 : 410;
                if (mostrarProfesor) {
                    ctx.fillStyle = '#0F172A';
                    ctx.font = '700 12.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    const docTxt = t.es_acceso_libre ? 'ACCESO LIBRE' : nombreCorto(t.instructor_nombre);
                    ctx.fillText(truncar(ctx, docTxt, maxDocW), colDocX, ry + (t.ambiente ? 23 : 32));

                    if (t.ambiente) {
                        ctx.fillStyle = '#64748B';
                        ctx.font = '600 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                        ctx.fillText(truncar(ctx, t.ambiente, maxDocW), colDocX, ry + 40);
                    }
                } else {
                    ctx.fillStyle = '#334155';
                    ctx.font = '700 12.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText(truncar(ctx, t.ambiente || 'Instalación COE', maxDocW), colDocX, ry + 32);
                }

                // 4. Disponibilidad (Badge)
                if (mostrarCupos) {
                    let label = '';
                    let bg = '#DCFCE7';
                    let fg = '#166534';
                    let border = '#86EFAC';
                    let subCupo = '';

                    if (t.es_acceso_libre) {
                        label = 'ACCESO LIBRE';
                        bg = '#E0F2FE';
                        fg = '#075985';
                        border = '#7DD3FC';
                    } else if (t.estado === 'LLENO' || Number(t.cupos_libres) <= 0) {
                        label = 'AGOTADO';
                        bg = '#FFE4E6';
                        fg = '#BE123C';
                        border = '#FDA4AF';
                        subCupo = `${t.cupo_actual}/${t.cupo_max}`;
                    } else if (t.estado === 'CRITICO') {
                        label = Number(t.cupos_libres) === 1 ? 'ÚLTIMO 1 CUPO' : `ÚLTIMOS ${t.cupos_libres}`;
                        bg = '#FEF3C7';
                        fg = '#B45309';
                        border = '#FCD34D';
                        subCupo = `${t.cupo_actual}/${t.cupo_max}`;
                    } else {
                        label = `${t.cupos_libres} DISPONIBLES`;
                        bg = '#DCFCE7';
                        fg = '#15803D';
                        border = '#86EFAC';
                        subCupo = `${t.cupo_actual}/${t.cupo_max}`;
                    }

                    ctx.font = '800 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    const pillW = Math.max(106, ctx.measureText(label).width + 20);
                    const pillH = 24;
                    const pillX = colCupoRightX - pillW;
                    const pillY = subCupo ? (ry + 9) : (ry + 15);

                    roundRect(ctx, pillX, pillY, pillW, pillH, 12);
                    ctx.fillStyle = bg;
                    ctx.fill();
                    ctx.strokeStyle = border;
                    ctx.lineWidth = 1;
                    ctx.stroke();

                    ctx.fillStyle = fg;
                    ctx.textAlign = 'center';
                    ctx.fillText(label, pillX + pillW / 2, pillY + 16);

                    if (subCupo) {
                        ctx.fillStyle = '#94A3B8';
                        ctx.font = '700 10px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
                        ctx.fillText(subCupo, pillX + pillW / 2, pillY + 37);
                    }
                    ctx.textAlign = 'left';
                }
            });
        }
        ctx.restore();

        // ================= BLOQUE DE TARIFAS OFICIALES =================
        let curY = tableY + tableTotalH;
        if (mostrarTarifas && tarifasGrupos.length > 0) {
            curY += 24;
            const boxY = curY;
            const boxH = tarifasH - 24;

            roundRect(ctx, tableX, boxY, tableW, boxH, 12);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.strokeStyle = '#E2E8F0';
            ctx.lineWidth = 1.2;
            ctx.stroke();

            // Cabecera tarifas
            ctx.fillStyle = '#0F172A';
            ctx.font = '900 12px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
            ctx.fillText('TARIFAS OFICIALES (BOLIVIANOS)', tableX + 18, boxY + 26);

            ctx.strokeStyle = '#F1F5F9';
            ctx.beginPath();
            ctx.moveTo(tableX + 16, boxY + 36);
            ctx.lineTo(tableX + tableW - 16, boxY + 36);
            ctx.stroke();

            let ty = boxY + 56;
            for (const grupo of tarifasGrupos) {
                const esPiscinaOGim = /PISCINA|GIMNASIO/.test(grupo.disciplina);
                if (tarifasGrupos.length > 1) {
                    ctx.fillStyle = '#FF0066';
                    ctx.font = '800 11px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText(grupo.disciplina, tableX + 18, ty);
                    ty += 22;
                }

                for (const item of grupo.items) {
                    ctx.fillStyle = '#0F172A';
                    ctx.font = '800 12px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText('• ' + item.modalidad, tableX + 18, ty);

                    const partes = [];
                    const pSocio = formatearPrecio(item.socio_benef, esPiscinaOGim);
                    const pPart = formatearPrecio(item.particular, false);
                    const pUee = formatearPrecio(item.uee, false);
                    if (pSocio) partes.push(`Socios/Benef.: ${pSocio}`);
                    if (pPart) partes.push(`Particulares: ${pPart}`);
                    if (pUee) partes.push(`U.E.E.: ${pUee}`);

                    ctx.fillStyle = '#475569';
                    ctx.font = '600 12px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
                    ctx.fillText(truncar(ctx, partes.join('   |   '), tableW - 220), tableX + 205, ty);
                    ty += 26;
                }
                ty += 8;
            }
        }

        // ================= PIE INSTITUCIONAL COE =================
        const footerY = H - footerH;
        ctx.fillStyle = '#0F172A';
        ctx.fillRect(0, footerY, W, footerH);

        ctx.fillStyle = '#E2E8F0';
        ctx.font = '700 12px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText('CÍRCULO DE OFICIALES DEL EJÉRCITO — VENTANILLA CAJAS', PAD, footerY + 32);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#EDD00A';
        ctx.font = '800 12.5px system-ui, -apple-system, Segoe UI, Arial, sans-serif';
        ctx.fillText('Informes WhatsApp: 62375732 · 2794913', W - PAD, footerY + 32);
        ctx.textAlign = 'left';
    };
})();
