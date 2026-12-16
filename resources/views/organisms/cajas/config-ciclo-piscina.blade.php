<!-- Organismo: Submódulo 3 - Configuración Dedicada del Ciclo de 4 Semanas de Piscina -->
<div
    x-show="tab === 'ciclo'"
    x-cloak
    class="space-y-4"
    x-data="{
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
            this.cicloId = '';
            this.nombre = '';
            this.observacion = '';
        },
        cargarCicloParaEditar(c) {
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
    <!-- Banner Destacado del Ciclo Vigente -->
    <div class="rounded-xl border border-cyan-200 dark:border-cyan-900 bg-cyan-50/70 dark:bg-cyan-950/30 p-4 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-block px-2 py-0.5 rounded bg-cyan-600 text-white text-[10px] font-black uppercase">
                Regla Oficial COE · 4 Semanas de Piscina
            </span>
            @if(!empty($cicloPiscinaActivo))
                <h3 class="text-base font-black text-slate-900 dark:text-white">
                    {{ $cicloPiscinaActivo['nombre'] }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Vigencia activa en Ventanilla:
                    <strong class="font-mono text-slate-900 dark:text-white">{{ $cicloPiscinaActivo['inicio_fmt'] }} → {{ $cicloPiscinaActivo['fin_fmt'] }}</strong>
                    ({{ $cicloPiscinaActivo['dias_duracion'] }} días). Todos los paquetes de 4, 8, 12 y 16 clases vencen en esa fecha de cierre.
                </p>
            @else
                <h3 class="text-base font-black text-slate-900 dark:text-white">Sin ciclo configurado</h3>
                <p class="text-xs text-slate-500">Registre el ciclo de 4 semanas en el formulario inferior para activar vencimientos automáticos en Ventanilla.</p>
            @endif
        </div>

        <form action="{{ route('cajas.ciclo-piscina.siguiente') }}" method="POST" class="shrink-0">
            @csrf
            <button
                type="submit"
                class="px-4 py-2.5 rounded-xl text-xs font-black bg-cyan-700 hover:bg-cyan-800 text-white shadow-sm transition-colors"
                title="Crea y activa automáticamente el siguiente ciclo (+28 días)"
            >
                Avanzar al Siguiente Ciclo (+4 Semanas) →
            </button>
        </form>
    </div>

    <!-- Grilla 2 columnas: Formulario + Historial -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
        <!-- Columna 1: Crear / Editar Ciclo -->
        <form action="{{ route('cajas.ciclo-piscina.store') }}" method="POST" class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 space-y-4">
            @csrf
            <input type="hidden" name="ciclo_id" :value="cicloId">
            <input type="hidden" name="activar" value="1">

            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <div>
                    <h4 class="text-sm font-black text-slate-900 dark:text-white" x-text="cicloId ? 'Ajustar Ciclo Seleccionado' : 'Registrar Nuevo Ciclo'"></h4>
                    <p class="text-[11px] text-slate-400">Al guardar se activa automáticamente en Ventanilla.</p>
                </div>
                <button
                    type="button"
                    x-show="cicloId"
                    @click="prepararNuevoCiclo()"
                    class="text-xs font-bold text-[#FF0066] hover:underline"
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
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Fecha de Inicio *</label>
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
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Fecha de Cierre *</label>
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

            <!-- Presets rápidos -->
            <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                <span class="font-bold text-slate-400">Presets 4 semanas:</span>
                <button type="button" @click="aplicarDuracion(25)" class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200">
                    Mar → Sáb (+25d)
                </button>
                <button type="button" @click="aplicarDuracion(24)" class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200">
                    Mar → Vie (+24d)
                </button>
                <button type="button" @click="aplicarDuracion(27)" class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 font-bold text-slate-700 dark:text-slate-200">
                    28 días exactos (+27d)
                </button>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Observación (opcional)</label>
                <input
                    type="text"
                    name="observacion"
                    x-model="observacion"
                    placeholder="Ej. Feriado de fin de año contemplado"
                    class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                >
            </div>

            <div class="pt-2 flex justify-end border-t border-slate-100 dark:border-slate-800">
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-black bg-[#FF0066] hover:bg-[#E6005C] text-white shadow-sm">
                    Guardar y Activar Ciclo
                </button>
            </div>
        </form>

        <!-- Columna 2: Historial de Ciclos Guardados -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 flex items-center justify-between">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">Historial de Ciclos</h4>
                <span class="text-[11px] font-bold text-slate-400">{{ count($ciclosPiscina ?? []) }} registrado(s)</span>
            </div>

            @if(empty($ciclosPiscina))
                <div class="p-8 text-center text-xs text-slate-400">
                    Aún no hay ciclos registrados en el historial.
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($ciclosPiscina as $c)
                        <div class="px-4 py-3 flex items-center justify-between gap-3 {{ $c['activo'] ? 'bg-cyan-50/50 dark:bg-cyan-950/20' : '' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-black text-slate-900 dark:text-white">{{ $c['nombre'] }}</span>
                                    @if($c['activo'])
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Activo</span>
                                    @endif
                                </div>
                                <span class="block font-mono text-[11px] text-slate-500 mt-0.5">
                                    {{ $c['inicio_fmt'] }} → {{ $c['fin_fmt'] }} ({{ $c['dias_duracion'] }} días)
                                </span>
                                @if(!empty($c['observacion']))
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $c['observacion'] }}</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="cargarCicloParaEditar(@js($c))"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100"
                                >
                                    Editar
                                </button>
                                @if(!$c['activo'])
                                    <form action="{{ route('cajas.ciclo-piscina.activar', $c['id']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold">
                                            Activar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
