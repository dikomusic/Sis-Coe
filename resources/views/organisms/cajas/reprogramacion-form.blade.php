<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
        <div>
            <h3 class="text-sm font-black text-slate-900 dark:text-white">Registrar Reprogramación sobre Tarjeta</h3>
            <p class="text-[11px] text-slate-500">
                Extensión de fecha requiere Hoja de Ruta + evidencia de Gerencia; cambio de titular/horario (0 asistencias) puede ejecutarse directo en Cajas.
            </p>
        </div>
        <template x-if="tarjetaSeleccionada">
            <button type="button" @click="limpiarSeleccion()" class="text-xs font-bold text-rose-600 hover:underline">
                Cambiar tarjeta
            </button>
        </template>
    </div>

    <!-- Paso 1: Buscar Tarjeta / Alumno / Factura -->
    <div x-show="!tarjetaSeleccionada" class="space-y-2.5">
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
            1. Buscar Alumno, CI, N° Factura o Código de Tarjeta
        </label>
        <div class="relative">
            <input 
                type="text"
                x-model="busquedaTarjeta"
                @input.debounce.250ms="buscarTarjetas()"
                placeholder="Ej. Valeria Lagos, 1050 o COE-2026..."
                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs sm:text-sm py-2 px-3"
            >
            <template x-if="buscandoTarjetas">
                <span class="absolute right-3 top-2.5">@include('atoms.spinner', ['size' => 'sm', 'color' => 'slate'])</span>
            </template>
        </div>

        <template x-if="tarjetasEncontradas.length > 0">
            <div class="divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800 max-h-60 overflow-y-auto">
                <template x-for="t in tarjetasEncontradas" :key="t.tarjeta_id">
                    <button
                        type="button"
                        @click="seleccionarTarjeta(t)"
                        class="w-full text-left px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 flex flex-wrap items-center justify-between gap-2 text-xs transition-colors"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 dark:text-white">
                                <span x-text="t.alumno"></span>
                                <span class="font-mono text-[10px] text-slate-400 ml-1" x-text="'(' + t.ci + ')'"></span>
                            </p>
                            <p class="text-[11px] text-slate-500">
                                <strong x-text="t.disciplina"></strong> · <span x-text="t.horario_str"></span> · Prof. <span x-text="t.profesor"></span>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-200 block" x-text="'Fact. ' + t.factura"></span>
                            <span class="text-[10px] text-slate-500" x-text="'Vence ' + t.fecha_vencimiento_fmt + ' · ' + t.asistencias_utilizadas + '/' + t.asistencias_permitidas + ' asist.'"></span>
                        </div>
                    </button>
                </template>
            </div>
        </template>
    </div>

    <!-- Paso 2: Formulario de Reprogramación (cuando ya eligió tarjeta) -->
    <template x-if="tarjetaSeleccionada">
        <form method="POST" action="{{ route('cajas.reprogramaciones.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="tarjeta_inscripcion_id" :value="tarjetaSeleccionada.tarjeta_id">

            <!-- Resumen de tarjeta elegida -->
            <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div>
                    <p class="font-black text-slate-900 dark:text-white" x-text="tarjetaSeleccionada.alumno"></p>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300">
                        <strong x-text="tarjetaSeleccionada.disciplina"></strong> ·
                        <span x-text="tarjetaSeleccionada.horario_str"></span> ·
                        Prof. <span x-text="tarjetaSeleccionada.profesor"></span>
                    </p>
                </div>
                <div class="text-right font-mono text-[11px]">
                    <span class="block font-bold text-slate-900 dark:text-white" x-text="tarjetaSeleccionada.codigo_tarjeta"></span>
                    <span class="text-slate-500" x-text="'Vence actual: ' + tarjetaSeleccionada.fecha_vencimiento_fmt"></span>
                </div>
            </div>

            <!-- Selector de Tipo de Reprogramación -->
            <div class="space-y-1.5">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Tipo de Reprogramación *
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <button
                        type="button"
                        @click="tipoReprogramacion = 'EXTENSION_FECHA'"
                        class="p-3 rounded-lg border text-left transition-colors"
                        :class="tipoReprogramacion === 'EXTENSION_FECHA'
                            ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                            : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200'"
                    >
                        <span class="block text-xs font-black">1. Extensión de Vigencia</span>
                        <span class="block text-[10px] opacity-80">Requiere Hoja de Ruta + evidencia de Gerencia</span>
                    </button>

                    <button
                        type="button"
                        @click="tarjetaSeleccionada.puede_cambiar_horario && (tipoReprogramacion = 'CAMBIO_HORARIO_DOCENTE')"
                        :disabled="!tarjetaSeleccionada.puede_cambiar_horario"
                        class="p-3 rounded-lg border text-left transition-colors"
                        :class="!tarjetaSeleccionada.puede_cambiar_horario
                            ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed dark:bg-slate-800/50 dark:border-slate-800'
                            : (tipoReprogramacion === 'CAMBIO_HORARIO_DOCENTE'
                                ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                                : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200')"
                    >
                        <span class="block text-xs font-black">2. Cambio de Docente y Hora</span>
                        <span class="block text-[10px] opacity-80" x-text="tarjetaSeleccionada.puede_cambiar_horario ? 'Habilitado (máx. 1 sola vez · sujeto a cupo)' : 'Bloqueado: ya usó su único cambio permitido'"></span>
                    </button>

                    <button
                        type="button"
                        @click="tarjetaSeleccionada.puede_cambiar_titular && (tipoReprogramacion = 'CAMBIO_TITULAR_HORARIO')"
                        :disabled="!tarjetaSeleccionada.puede_cambiar_titular"
                        class="p-3 rounded-lg border text-left transition-colors"
                        :class="!tarjetaSeleccionada.puede_cambiar_titular
                            ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed dark:bg-slate-800/50 dark:border-slate-800'
                            : (tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO'
                                ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                                : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200')"
                    >
                        <span class="block text-xs font-black">3. Cambio de Titular / Horario</span>
                        <span class="block text-[10px] opacity-80" x-text="tarjetaSeleccionada.puede_cambiar_titular ? 'Habilitado en Cajas (0 asistencias)' : 'Bloqueado: ya tiene ' + tarjetaSeleccionada.asistencias_utilizadas + ' asistencia(s)'"></span>
                    </button>
                </div>
                <input type="hidden" name="tipo_reprogramacion" :value="tipoReprogramacion">
            </div>

            <!-- Campos específicos: Cambio de Titular y/o Horario-Docente -->
            <template x-if="tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO' || tipoReprogramacion === 'CAMBIO_HORARIO_DOCENTE'">
                <div class="p-3.5 rounded-lg border border-blue-200 dark:border-blue-900 bg-blue-50/40 dark:bg-blue-950/20 space-y-3">
                    <div class="grid grid-cols-1 gap-3" :class="tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO' ? 'md:grid-cols-2' : ''">
                        <!-- Buscar Nuevo Titular (solo cuando cambia de titular) -->
                        <template x-if="tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO'">
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                Nuevo Titular de la Tarjeta *
                            </label>
                            <input
                                type="text"
                                x-model="busquedaNuevoTitular"
                                @input.debounce.250ms="buscarNuevoTitular()"
                                placeholder="Buscar nombre o CI del nuevo titular..."
                                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                            >
                            <input type="hidden" name="nuevo_titular_id" :value="nuevoTitular ? nuevoTitular.id : ''">

                            <template x-if="nuevoTitular">
                                <div class="px-2.5 py-1.5 rounded bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold text-emerald-800 dark:text-emerald-200 flex items-center justify-between">
                                    <span x-text="'✓ ' + nuevoTitular.nombre_completo + ' (' + (nuevoTitular.ci || 'S/CI') + ')'"></span>
                                    <button type="button" @click="nuevoTitular = null" class="text-rose-600 ml-2">✕</button>
                                </div>
                            </template>

                            <template x-if="!nuevoTitular && resultadosNuevoTitular.length > 0">
                                <div class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white dark:bg-slate-900 max-h-36 overflow-y-auto">
                                    <template x-for="p in resultadosNuevoTitular" :key="p.id">
                                        <button type="button" @click="nuevoTitular = p; resultadosNuevoTitular = []; busquedaNuevoTitular = p.nombre_completo"
                                                class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-slate-50 dark:hover:bg-slate-800">
                                            <span class="font-bold text-slate-900 dark:text-white" x-text="p.nombre_completo"></span>
                                            <span class="text-[10px] text-slate-400 ml-1" x-text="p.ci || 'S/CI'"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                        </template>

                        <!-- Seleccionar Nuevo Horario y Profesor -->
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                Nuevo Horario y Profesor *
                            </label>
                            <select name="nuevo_horario_id" x-model="nuevoHorarioId" required class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-2.5 font-semibold">
                                <option value="">Seleccione nuevo turno...</option>
                                @foreach($horariosActivos as $h)
                                    <option value="{{ $h['id'] }}">
                                        {{ $h['disciplina_nombre'] }} · {{ $h['rango_horario'] }} ({{ $h['dias'] }}) · {{ $h['instructor'] }} [{{ $h['cupos_disponibles'] }} libres]
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </template>

            <!-- BLOQUE 1: Solo para EXTENSIÓN DE VIGENCIA (requiere Gerencia: Fecha + Hoja de Ruta + Evidencia + Motivo) -->
            <template x-if="tipoReprogramacion === 'EXTENSION_FECHA'">
                <div class="space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                    Nueva Fecha Vencimiento *
                                </label>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="sumarDiasVencimiento(7)" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold hover:bg-slate-200">+7d</button>
                                    <button type="button" @click="sumarDiasVencimiento(15)" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold hover:bg-slate-200">+15d</button>
                                    <button type="button" @click="sumarDiasVencimiento(30)" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold hover:bg-slate-200">+30d</button>
                                </div>
                            </div>
                            <input 
                                type="date" 
                                name="nueva_fecha_vencimiento" 
                                x-model="nuevaFecha"
                                :min="tarjetaSeleccionada.fecha_vencimiento"
                                required
                                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold py-2 px-3"
                            >
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                N° Hoja de Ruta (Gerencia) *
                            </label>
                            <input 
                                type="text" 
                                name="hoja_ruta" 
                                required
                                placeholder="Ej. HR-2026-0145"
                                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono font-bold uppercase py-2 px-3"
                            >
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Autorizado por *
                            </label>
                            <input 
                                type="text" 
                                name="autorizado_por" 
                                value="GERENCIA COE"
                                required
                                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-bold uppercase py-2 px-3"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Evidencia / Justificante (Foto o PDF) *
                            </label>
                            <input 
                                type="file" 
                                name="evidencia" 
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                required
                                class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg p-1"
                            >
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Motivo detallado *
                            </label>
                            <input 
                                type="text" 
                                name="motivo" 
                                required
                                minlength="4"
                                placeholder="Ej. Certificado médico aprobado por Gerencia..."
                                class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                            >
                        </div>
                    </div>
                </div>
            </template>

            <!-- BLOQUE 2: Cambio de Titular / Horario -> solo pide Motivo breve (sin Hoja de Ruta ni Evidencia) -->
            <template x-if="tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO'">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Motivo del cambio de titular *
                    </label>
                    <input 
                        type="text" 
                        name="motivo" 
                        required
                        minlength="4"
                        placeholder="Ej. Niño tuvo miedo en la piscina, la madre toma las clases..."
                        class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs py-2 px-3"
                    >
                </div>
            </template>

            <!-- BLOQUE 3: Cambio de Docente y Hora (1 sola vez) -> SIN burocracia, sin evidencia ni motivo -->
            <template x-if="tipoReprogramacion === 'CAMBIO_HORARIO_DOCENTE'">
                <p class="px-3 py-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold text-emerald-800 dark:text-emerald-200">
                    Cambio directo en Cajas (única vez permitida por tarjeta): solo elija el nuevo turno con cupo arriba y confirme. No requiere evidencia ni motivo.
                </p>
            </template>

            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#FF0066] hover:bg-[#E6005C] text-white font-black text-xs shadow-sm transition-colors">
                    <span x-text="tipoReprogramacion === 'CAMBIO_HORARIO_DOCENTE' ? 'Confirmar Cambio Rápido' : (tipoReprogramacion === 'CAMBIO_TITULAR_HORARIO' ? 'Confirmar Cambio de Titular' : 'Guardar Extensión Autorizada')"></span>
                </button>
            </div>
        </form>
    </template>
</div>
