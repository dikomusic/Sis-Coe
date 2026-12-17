<!-- Organismo: Modal de Configuración del Ciclo Oficial de 4 Semanas de Piscina -->
<div
    x-show="modalCicloPiscina"
    x-cloak
    @keydown.escape.window="modalCicloPiscina = false"
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
>
    <div
        @click.away="modalCicloPiscina = false"
        class="bg-white dark:bg-slate-900 rounded-xl max-w-lg w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4"
        x-data="{
            modoNuevo: false,
            cicloId: @js($cicloPiscinaActivo['id'] ?? ''),
            nombre: @js($cicloPiscinaActivo['nombre'] ?? 'CICLO PISCINA'),
            fechaInicio: @js($cicloPiscinaActivo['fecha_inicio'] ?? date('Y-m-d')),
            fechaFin: @js($cicloPiscinaActivo['fecha_fin'] ?? date('Y-m-d', strtotime('+25 days'))),
            observacion: @js($cicloPiscinaActivo['observacion'] ?? ''),
            aplicarDuracion(diasSumar) {
                if (!this.fechaInicio) return;
                const p = this.fechaInicio.split('-').map(Number);
                const d = new Date(p[0], p[1] - 1, p[2]);
                d.setDate(d.getDate() + diasSumar);
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                this.fechaFin = `${y}-${m}-${day}`;
            },
            prepararNuevoCiclo() {
                this.modoNuevo = true;
                this.cicloId = '';
                this.nombre = '';
                this.observacion = '';
            },
            cargarCicloParaEditar(c) {
                this.modoNuevo = false;
                this.cicloId = c.id;
                this.nombre = c.nombre;
                this.fechaInicio = c.fecha_inicio;
                this.fechaFin = c.fecha_fin;
                this.observacion = c.observacion || '';
            },
            get diasSeleccionados() {
                if (!this.fechaInicio || !this.fechaFin) return 0;
                const d1 = new Date(this.fechaInicio + 'T00:00:00');
                const d2 = new Date(this.fechaFin + 'T00:00:00');
                return Math.round((d2 - d1) / 86400000) + 1;
            }
        }"
    >
        <!-- Cabecera -->
        <div class="flex items-start justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300 text-[10px] font-black uppercase">
                        Regla Piscina COE · 4 Semanas
                    </span>
                </div>
                <h3 class="font-black text-sm text-slate-900 dark:text-white mt-1">
                    Configurar Ciclo de 4 Semanas (Piscina)
                </h3>
                <p class="text-[11px] text-slate-500">
                    Todos los paquetes de piscina (4, 8, 12 y 16 clases) vencen en la fecha de cierre del ciclo activo.
                </p>
            </div>
            <button type="button" @click="modalCicloPiscina = false" class="text-slate-400 hover:text-slate-700 p-1 font-bold">✕</button>
        </div>

        <!-- Acción rápida 1 clic: Avanzar al siguiente ciclo (+4 semanas) -->
        <div class="p-3 rounded-lg bg-cyan-50/70 dark:bg-cyan-950/30 border border-cyan-200 dark:border-cyan-900 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div>
                <span class="block text-[10px] font-bold uppercase text-cyan-700 dark:text-cyan-300">Ciclo Activo Actual</span>
                @if(!empty($cicloPiscinaActivo))
                    <strong class="text-slate-900 dark:text-white">{{ $cicloPiscinaActivo['nombre'] }}</strong>
                    <span class="font-mono text-[11px] text-slate-600 dark:text-slate-300 block">
                        {{ $cicloPiscinaActivo['inicio_fmt'] }} → {{ $cicloPiscinaActivo['fin_fmt'] }} ({{ $cicloPiscinaActivo['dias_duracion'] }} días)
                    </span>
                @else
                    <span class="text-slate-500">Sin ciclo configurado</span>
                @endif
            </div>
            <form action="{{ route('cajas.ciclo-piscina.siguiente') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-lg text-[11px] font-black bg-cyan-700 hover:bg-cyan-800 text-white shadow-xs transition-colors"
                    title="Crea y activa automáticamente el ciclo siguiente (+28 días)"
                >
                    Avanzar +4 Semanas →
                </button>
            </form>
        </div>

        <!-- Formulario Editar Actual o Crear Nuevo Ciclo -->
        <form action="{{ route('cajas.ciclo-piscina.store') }}" method="POST" class="space-y-3">
            @csrf
            <input type="hidden" name="ciclo_id" :value="cicloId">
            <input type="hidden" name="activar" value="1">

            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300" x-text="cicloId ? 'Editar Ciclo Seleccionado' : 'Nuevo Ciclo de Piscina'"></span>
                <button
                    type="button"
                    x-show="cicloId"
                    @click="prepararNuevoCiclo()"
                    class="text-[11px] font-bold text-[#FF0066] hover:underline"
                >
                    + Crear nuevo ciclo
                </button>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Nombre del Ciclo *</label>
                <input
                    type="text"
                    name="nombre"
                    x-model="nombre"
                    required
                    placeholder="Ej. CICLO DICIEMBRE 2026"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Inicio de las 4 Semanas *</label>
                    <input
                        type="date"
                        name="fecha_inicio"
                        x-model="fechaInicio"
                        @change="aplicarDuracion(25)"
                        required
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-3"
                    >
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Cierre / Vencimiento *</label>
                        <span x-show="diasSeleccionados > 0" class="text-[10px] font-bold text-cyan-700 dark:text-cyan-400" x-text="diasSeleccionados + ' días'"></span>
                    </div>
                    <input
                        type="date"
                        name="fecha_fin"
                        x-model="fechaFin"
                        :min="fechaInicio"
                        required
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-3"
                    >
                </div>
            </div>

            <!-- Presets 1 clic de 4 semanas -->
            <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                <span class="font-bold text-slate-400">Presets rápidos:</span>
                <button
                    type="button"
                    @click="aplicarDuracion(25)"
                    class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200"
                    title="Ej. Martes 1 Dic → Sábado 26 Dic (4 semanas de piscina)"
                >
                    4 sem. Mar→Sáb (+25d)
                </button>
                <button
                    type="button"
                    @click="aplicarDuracion(24)"
                    class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200"
                    title="Ej. Martes 1 Dic → Viernes 25 Dic"
                >
                    4 sem. Mar→Vie (+24d)
                </button>
                <button
                    type="button"
                    @click="aplicarDuracion(27)"
                    class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200"
                >
                    28 días exactos (+27d)
                </button>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Observación (opcional)</label>
                <input
                    type="text"
                    name="observacion"
                    x-model="observacion"
                    placeholder="Ej. Feriado de Navidad contemplado"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-1.5 px-3"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="modalCicloPiscina = false" class="px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 hover:bg-slate-100">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm">
                    Guardar y Activar Ciclo
                </button>
            </div>
        </form>

        <!-- Historial rápido de ciclos configurados -->
        @if(!empty($ciclosPiscina) && count($ciclosPiscina) > 1)
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Otros Ciclos Guardados</p>
                <div class="max-h-36 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800">
                    @foreach($ciclosPiscina as $c)
                        <div class="px-3 py-2 flex items-center justify-between gap-2 text-[11px] {{ $c['activo'] ? 'bg-cyan-50/50 dark:bg-cyan-950/20' : '' }}">
                            <div class="min-w-0">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $c['nombre'] }}</span>
                                @if($c['activo'])
                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Activo</span>
                                @endif
                                <span class="block font-mono text-[10px] text-slate-500">{{ $c['inicio_fmt'] }} → {{ $c['fin_fmt'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="cargarCicloParaEditar(@js($c))"
                                    class="px-2 py-1 rounded border border-slate-200 dark:border-slate-700 text-[10px] font-bold hover:bg-slate-100"
                                >
                                    Editar
                                </button>
                                @if(!$c['activo'])
                                    <form action="{{ route('cajas.ciclo-piscina.activar', $c['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded bg-slate-900 text-white text-[10px] font-bold hover:bg-slate-800">
                                            Activar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
