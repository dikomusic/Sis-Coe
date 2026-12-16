<!-- Organismo: Mapa Visual de Horarios (SOLO VISUALIZACIÓN · Grilla Semanal + Vista Móvil) -->
<div x-show="vistaTurnos === 'mapa'" x-cloak class="space-y-3">

    <!-- Panel Superior: Estado General de Conflictos en el Mapa -->
    <div
        class="rounded-xl border px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 transition-colors"
        :class="resumenAlertasMapa.total > 0
            ? 'border-rose-200 dark:border-rose-900/70 bg-rose-50/70 dark:bg-rose-950/30'
            : 'border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/60 dark:bg-emerald-950/20'"
    >
        <div class="flex flex-wrap items-center gap-2">
            <template x-if="resumenAlertasMapa.total === 0">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-black">✓</span>
                    <div>
                        <p class="text-xs font-black text-emerald-900 dark:text-emerald-200">
                            Mapa horario sin conflictos
                        </p>
                        <p class="text-[11px] text-emerald-700/80 dark:text-emerald-300/80">
                            Vista de consulta rápida de horarios y cupos. Haga clic en cualquier clase para ver o imprimir su nómina.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="resumenAlertasMapa.total > 0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-100 dark:bg-rose-900/70 text-rose-700 dark:text-rose-300 text-xs font-black">!</span>
                    <span class="text-xs font-black text-rose-900 dark:text-rose-200">
                        <span x-text="resumenAlertasMapa.total"></span> turno(s) con alertas:
                    </span>

                    <span x-show="resumenAlertasMapa.choqueDocente > 0" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white">
                        Choque docente: <span x-text="resumenAlertasMapa.choqueDocente"></span>
                    </span>
                    <span x-show="resumenAlertasMapa.sinDocente > 0" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-white">
                        Sin docente: <span x-text="resumenAlertasMapa.sinDocente"></span>
                    </span>
                    <span x-show="resumenAlertasMapa.choqueAmbiente > 0" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-orange-500 text-white">
                        Cruce ambiente: <span x-text="resumenAlertasMapa.choqueAmbiente"></span>
                    </span>
                    <span x-show="resumenAlertasMapa.cupoPiscina > 0" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-600 text-white">
                        Piscina &gt;18: <span x-text="resumenAlertasMapa.cupoPiscina"></span>
                    </span>
                    <span x-show="resumenAlertasMapa.horaInvalida > 0" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-800 text-white">
                        Hora inválida: <span x-text="resumenAlertasMapa.horaInvalida"></span>
                    </span>
                </div>
            </template>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                x-show="resumenAlertasMapa.total > 0"
                @click="soloErroresMapa = !soloErroresMapa"
                class="px-3 py-1.5 rounded-lg text-[11px] font-black transition-colors border"
                :class="soloErroresMapa
                    ? 'bg-rose-600 text-white border-rose-600 shadow-xs'
                    : 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-800 hover:bg-rose-100'"
            >
                <span x-text="soloErroresMapa ? 'Mostrar todos los turnos' : 'Ver solo alertas (' + resumenAlertasMapa.total + ')'"></span>
            </button>
            <a
                x-show="resumenAlertasMapa.total > 0"
                href="{{ route('cajas.configuracion', ['tab' => 'horarios']) }}"
                class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-slate-900 text-white hover:bg-slate-800 transition-colors"
            >
                Corregir en Configuración →
            </a>
        </div>
    </div>

    <!-- Leyenda Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-[11px] text-slate-500 dark:text-slate-400">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Disponible
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-sm bg-amber-400"></span> Pocos cupos / Advertencia
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span> Lleno o conflicto
            </span>
        </div>
        <span class="hidden sm:inline">Clic en cualquier tarjeta para ver la <strong>nómina de alumnos</strong> e imprimirla</span>
    </div>

    <!-- ================================================================== -->
    <!-- ESCRITORIO (lg+): Grilla Semanal Limpia (Solo Visualización)       -->
    <!-- ================================================================== -->
    <div class="hidden lg:block rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <template x-if="filasMapaHorario.length === 0">
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">No hay turnos para graficar con los filtros actuales.</p>
                <p class="text-xs text-slate-400 mt-1">Limpia los filtros para volver a ver toda la programación semanal.</p>
            </div>
        </template>

        <div x-show="filasMapaHorario.length > 0" class="overflow-x-auto max-h-[75vh] overflow-y-auto">
            <table class="w-full border-collapse table-fixed min-w-[960px]">
                <thead class="sticky top-0 z-20 bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="sticky left-0 z-30 w-20 bg-slate-100 dark:bg-slate-950 border-r border-slate-200 dark:border-slate-800 px-2 py-2.5 text-center text-[10px] font-black text-slate-500 uppercase tracking-wider">
                            Hora
                        </th>
                        <template x-for="dia in diasMapaVisible" :key="'hd-' + dia.codigo">
                            <th class="px-2.5 py-2.5 border-r last:border-r-0 border-slate-200 dark:border-slate-800 text-left">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-black text-slate-800 dark:text-white tracking-tight" x-text="dia.nombre"></span>
                                    <div class="flex items-center gap-1">
                                        <span
                                            x-show="contarAlertasDia(dia.codigo) > 0"
                                            class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-rose-600 text-white"
                                            x-text="'!' + contarAlertasDia(dia.codigo)"
                                            title="Turnos con alerta en este día"
                                        ></span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300" x-text="contarTurnosDia(dia.codigo)"></span>
                                    </div>
                                </div>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    <template x-for="fila in filasMapaHorario" :key="'row-' + fila.hora">
                        <tr class="align-top">
                            <!-- Columna fija de Hora -->
                            <td class="sticky left-0 z-10 bg-slate-50/95 dark:bg-slate-950/95 border-r border-slate-200 dark:border-slate-800 px-2 py-2.5 text-center align-top">
                                <span class="font-mono text-xs font-black text-slate-800 dark:text-slate-200" x-text="fila.horaStr"></span>
                                <span class="block text-[9px] font-semibold text-slate-400 mt-0.5" x-text="fila.totalFila + ' clase' + (fila.totalFila === 1 ? '' : 's')"></span>
                            </td>

                            <!-- Celdas por Día -->
                            <template x-for="dia in diasMapaVisible" :key="'cell-' + fila.hora + '-' + dia.codigo">
                                <td class="p-1.5 border-r last:border-r-0 border-slate-100 dark:border-slate-800/80 align-top">
                                    <div class="space-y-1.5 min-h-[52px]">
                                        <template x-for="t in obtenerTurnosCelda(fila.hora, dia.codigo)" :key="'card-' + fila.hora + '-' + dia.codigo + '-' + t.id">
                                            <div
                                                @click="abrirListaAlumnos(t)"
                                                :title="obtenerAlertasTurnoDia(t, dia.codigo).length > 0 ? obtenerAlertasTurnoDia(t, dia.codigo).map(a => a.etiqueta + ': ' + a.detalle).join(' | ') : (t.disciplina_nombre + ' · ' + t.horario_str + ' · ' + t.instructor_nombre + ' (clic para ver nómina)')"
                                                class="relative rounded-lg border-l-[3.5px] px-2.5 py-2 cursor-pointer transition-all hover:shadow-md text-left"
                                                :class="[
                                                    t._esContinuacion
                                                        ? 'bg-slate-50/90 dark:bg-slate-800/50 border-l-slate-400 border border-dashed border-slate-300 dark:border-slate-700'
                                                        : (nivelAlertaTurnoDia(t, dia.codigo) === 'error'
                                                            ? 'bg-rose-50 dark:bg-rose-950/40 border-l-rose-600 ring-2 ring-rose-500/80 border border-rose-200 dark:border-rose-800'
                                                            : (nivelAlertaTurnoDia(t, dia.codigo) === 'warning'
                                                                ? 'bg-amber-50/90 dark:bg-amber-950/30 border-l-amber-500 ring-1 ring-amber-400 border border-amber-200 dark:border-amber-800'
                                                                : estiloDisciplinaMapa(t.disciplina_nombre)))
                                                ]"
                                            >
                                                <!-- Bloque continuación de clase de 2+ horas -->
                                                <template x-if="t._esContinuacion">
                                                    <div>
                                                        <p class="text-[9px] font-black uppercase text-slate-500 dark:text-slate-400 tracking-tight">
                                                            ↳ Continúa (<span class="font-mono" x-text="t.hora_inicio + '-' + t.hora_fin"></span>)
                                                        </p>
                                                        <p class="text-[10px] font-black text-slate-800 dark:text-slate-200 truncate" x-text="t.disciplina_nombre"></p>
                                                        <p class="text-[9px] text-slate-500 dark:text-slate-400 truncate" x-text="(t.ambiente || '') + ' · ' + nombreCortoProfesor(t.instructor_nombre)"></p>
                                                    </div>
                                                </template>

                                                <!-- Tarjeta Visual Limpia (Solo Información Esencial) -->
                                                <template x-if="!t._esContinuacion">
                                                    <div>
                                                        <!-- Línea 1: Disciplina + Cupo -->
                                                        <div class="flex items-start justify-between gap-1">
                                                            <span class="text-[10.5px] font-black text-slate-900 dark:text-white leading-tight uppercase truncate" x-text="t.disciplina_nombre"></span>
                                                            <span
                                                                class="shrink-0 font-mono text-[9.5px] font-black px-1.5 py-0.5 rounded"
                                                                :class="{
                                                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300': t.estado === 'DISPONIBLE',
                                                                    'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300': t.estado === 'CRITICO',
                                                                    'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300': t.estado === 'LLENO'
                                                                }"
                                                                x-text="t.cupo_actual + '/' + t.cupo_max"
                                                            ></span>
                                                        </div>

                                                        <!-- Línea 2: Docente (+ hora exacta SOLO si difiere de la hora exacta de la fila) -->
                                                        <p class="text-[10px] font-semibold text-slate-700 dark:text-slate-200 truncate mt-0.5">
                                                            <span
                                                                x-show="t.hora_minutos !== (fila.hora * 60) || t.hora_fin_minutos !== ((fila.hora + 1) * 60)"
                                                                class="font-mono text-[9.5px] text-slate-500 dark:text-slate-400 mr-1"
                                                                x-text="t.hora_inicio + '-' + t.hora_fin + ' ·'"
                                                            ></span>
                                                            <span :class="!t.instructor_id ? 'text-rose-600 font-black' : ''" x-text="t.instructor_id ? nombreCortoProfesor(t.instructor_nombre) : 'SIN DOCENTE'"></span>
                                                        </p>

                                                        <!-- Línea 3: Ambiente + Nivel -->
                                                        <p x-show="t.ambiente" class="text-[9.5px] text-slate-500 dark:text-slate-400 truncate mt-0.5" x-text="t.ambiente + (t.nivel && t.nivel !== 'GENERAL' ? ' · ' + t.nivel : '')"></p>

                                                        <!-- Alertas SOLO si aplican a ESTE día -->
                                                        <template x-if="obtenerAlertasTurnoDia(t, dia.codigo).length > 0">
                                                            <div class="space-y-1 mt-1.5">
                                                                <template x-for="al in obtenerAlertasTurnoDia(t, dia.codigo)" :key="'al-' + dia.codigo + '-' + al.tipo">
                                                                    <div
                                                                        class="rounded px-1.5 py-1 text-[9px] leading-snug"
                                                                        :class="al.nivel === 'error'
                                                                            ? 'bg-rose-600/10 text-rose-800 dark:text-rose-200 border border-rose-300/70 dark:border-rose-800'
                                                                            : 'bg-amber-500/15 text-amber-900 dark:text-amber-200 border border-amber-300/80 dark:border-amber-800'"
                                                                    >
                                                                        <span
                                                                            class="inline-block px-1 py-0.2 rounded text-[8px] font-black uppercase mr-1"
                                                                            :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'"
                                                                            x-text="'⚠ ' + al.etiqueta"
                                                                        ></span>
                                                                        <span class="font-semibold" x-text="al.detalle"></span>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- MÓVIL / TABLET (< lg): Selector de Día + Tarjetas Visuales Limpias -->
    <!-- ================================================================== -->
    <div class="lg:hidden space-y-3">
        <!-- Pestañas de Días -->
        <div class="flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            <template x-for="dia in diasMapaVisible" :key="'mob-tab-' + dia.codigo">
                <button
                    type="button"
                    @click="diaMapaMovil = dia.codigo"
                    class="relative flex-1 py-2 px-1 rounded-lg text-center transition-colors"
                    :class="diaMapaMovil === dia.codigo
                        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 shadow-xs'
                        : 'text-slate-600 dark:text-slate-300'"
                >
                    <span class="block text-[11px] font-black" x-text="dia.corto"></span>
                    <span class="block text-[9px] opacity-75" x-text="contarTurnosDia(dia.codigo)"></span>
                    <span
                        x-show="contarAlertasDia(dia.codigo) > 0"
                        class="absolute top-1 right-1 w-2 h-2 rounded-full bg-rose-500"
                    ></span>
                </button>
            </template>
        </div>

        <!-- Bloques del Día Seleccionado (Solo Visualización + clic a Nómina) -->
        <div class="space-y-2.5">
            <template x-if="obtenerTurnosDiaCompleto(diaMapaMovil).length === 0">
                <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 text-center">
                    <p class="text-xs font-bold text-slate-500">Sin turnos registrados para este día con los filtros actuales.</p>
                </div>
            </template>

            <template x-for="t in obtenerTurnosDiaCompleto(diaMapaMovil)" :key="'mob-card-' + diaMapaMovil + '-' + t.id">
                <div
                    @click="abrirListaAlumnos(t)"
                    class="rounded-xl border-l-4 p-3 shadow-xs space-y-1.5 cursor-pointer transition-colors hover:shadow-md"
                    :class="[
                        nivelAlertaTurnoDia(t, diaMapaMovil) === 'error'
                            ? 'bg-rose-50 dark:bg-rose-950/40 border-l-rose-600 ring-2 ring-rose-500/80 border border-rose-200 dark:border-rose-800'
                            : (nivelAlertaTurnoDia(t, diaMapaMovil) === 'warning'
                                ? 'bg-amber-50 dark:bg-amber-950/30 border-l-amber-500 ring-1 ring-amber-400 border border-amber-200 dark:border-amber-800'
                                : estiloDisciplinaMapa(t.disciplina_nombre))
                    ]"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs font-black text-slate-900 dark:text-white" x-text="t.horario_str"></span>
                            <p class="text-xs font-black text-slate-900 dark:text-white uppercase mt-0.5" x-text="t.disciplina_nombre"></p>
                            <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                Prof. <span :class="!t.instructor_id ? 'text-rose-600 font-black' : ''" x-text="t.instructor_id ? t.instructor_nombre : 'SIN DOCENTE'"></span>
                            </p>
                            <p x-show="t.ambiente" class="text-[10px] text-slate-500" x-text="t.ambiente + ' · ' + t.dias"></p>
                        </div>

                        <div class="text-right shrink-0">
                            <span
                                class="font-mono text-xs font-black px-2 py-0.5 rounded-md block"
                                :class="{
                                    'bg-emerald-100 text-emerald-800': t.estado === 'DISPONIBLE',
                                    'bg-amber-100 text-amber-800': t.estado === 'CRITICO',
                                    'bg-rose-100 text-rose-800': t.estado === 'LLENO'
                                }"
                                x-text="t.cupo_actual + '/' + t.cupo_max"
                            ></span>
                            <span class="text-[9.5px] font-bold text-slate-400 mt-1 block">Ver nómina →</span>
                        </div>
                    </div>

                    <!-- Alertas en móvil (solo alertas de ESTE día) -->
                    <template x-if="obtenerAlertasTurnoDia(t, diaMapaMovil).length > 0">
                        <div class="space-y-1 pt-1">
                            <template x-for="al in obtenerAlertasTurnoDia(t, diaMapaMovil)" :key="'mob-al-' + diaMapaMovil + '-' + al.tipo">
                                <div
                                    class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold"
                                    :class="al.nivel === 'error' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white'"
                                >
                                    <span class="uppercase font-black" x-text="'⚠ ' + al.etiqueta + ': '"></span>
                                    <span x-text="al.detalle"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Acceso Libre (Franja Informativa Limpia) -->
    <template x-if="turnosAccesoLibre.length > 0 && !soloErroresMapa">
        <div class="rounded-xl border border-indigo-200 dark:border-indigo-900/60 bg-indigo-50/40 dark:bg-indigo-950/20 p-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-800 dark:text-indigo-200 text-[10px] font-black uppercase">Acceso Libre</span>
                <span class="text-[11px] text-slate-500">Horarios continuos sin cupo fijo por carril</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <template x-for="t in turnosAccesoLibre" :key="'mapa-libre-' + t.id">
                    <button
                        type="button"
                        @click="abrirListaAlumnos(t)"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-800/60 hover:border-indigo-400 text-[11px] transition-colors"
                    >
                        <span class="font-black text-slate-900 dark:text-white" x-text="t.disciplina_nombre"></span>
                        <span class="font-mono text-[10px] text-slate-500" x-text="t.horario_str"></span>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-bold text-[10px]" x-text="t.total_activos + ' activos'"></span>
                    </button>
                </template>
            </div>
        </div>
    </template>
</div>
