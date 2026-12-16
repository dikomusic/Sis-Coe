<!-- Organismo Multipantalla: Inscripciones (Detalle) — Tabla Desktop + Tarjetas Táctiles Móvil -->
@php $hoyStr = now()->toDateString(); @endphp

<div class="space-y-3">
    <!-- VISTA MÓVIL (< md): Tarjetas Táctiles sin Scroll Horizontal -->
    <div class="md:hidden space-y-2.5">
        @forelse($inscripciones as $inscripcion)
            @php
                $comp = $inscripcion->pago?->comprobante;
                $esAnulada = $inscripcion->estado === 'ANULADA' || ($comp?->estaAnulado() ?? false);
                $esVencida = !$esAnulada && $inscripcion->estado === 'ACTIVA' && $inscripcion->fecha_fin && $inscripcion->fecha_fin->toDateString() < $hoyStr;
                $estadoReal = $esAnulada ? 'ANULADA' : ($esVencida ? 'VENCIDA' : $inscripcion->estado);
                $esFacturaGrupal = ($comp?->detalles_count ?? 1) > 1;
            @endphp
            <div class="rounded-xl border {{ $esAnulada ? 'border-rose-200 dark:border-rose-900 bg-rose-50/40 opacity-80' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }} p-3.5 shadow-xs space-y-2 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-bold text-slate-600 dark:text-slate-300">{{ $inscripcion->codigo_inscripcion }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $estadoReal === 'ACTIVA' ? 'bg-emerald-100 text-emerald-800' : ($estadoReal === 'VENCIDA' ? 'bg-amber-100 text-amber-800' : ($estadoReal === 'ANULADA' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')) }}">
                                {{ $estadoReal }}
                            </span>
                        </div>
                        @if($inscripcion->persona)
                            <a href="{{ route('cajas.alumnos.detalle', $inscripcion->persona->id) }}" class="font-black text-slate-900 dark:text-white hover:text-[#FF0066] block truncate mt-0.5">
                                {{ $inscripcion->persona->nombre_completo }}
                            </a>
                        @endif
                        <p class="text-[11px] text-slate-600 dark:text-slate-300">
                            <strong>{{ $inscripcion->horarioCurso?->disciplina?->nombre ?? 'N/A' }}</strong> ·
                            {{ substr($inscripcion->horarioCurso?->hora_inicio ?? '', 0, 5) }}-{{ substr($inscripcion->horarioCurso?->hora_fin ?? '', 0, 5) }}
                        </p>
                        <p class="text-[10px] text-slate-400 font-mono">
                            {{ $inscripcion->fecha_inicio?->format('d/m/Y') ?? '-' }} → {{ $inscripcion->fecha_fin?->format('d/m/Y') ?? '-' }} · Fac. {{ $comp?->numero_factura ?? '-' }}
                        </p>
                    </div>
                    <span class="font-mono font-black text-sm shrink-0 {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                        Bs. {{ number_format((float) ($inscripcion->pago?->importe_final ?? 0), 2) }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    @if($inscripcion->tarjeta && !$esAnulada)
                        <a href="{{ route('cajas.tarjeta', $inscripcion->tarjeta->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold text-[11px]">
                            Tarjeta
                        </a>
                    @endif
                    @if($esFacturaGrupal && !$esAnulada && $inscripcion->persona)
                        <a href="{{ route('cajas.alumnos.detalle', $inscripcion->persona->id) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 font-bold text-[11px]">
                            Retiro 1 alumno
                        </a>
                    @endif
                    @if($comp && !$esAnulada)
                        <button type="button"
                                @click="abrirModalCorregir({ id: {{ $comp->id }}, numero_factura: @js($comp->numero_factura), total_cobrado: {{ (float) $comp->total_cobrado }}, url: @js(route('cajas.comprobantes.corregir', $comp->id)) })"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 font-bold text-[11px] text-slate-600 dark:text-slate-300">
                            Corregir
                        </button>
                        <button type="button"
                                @click="abrirModalAnular({ id: {{ $comp->id }}, numero_factura: @js($comp->numero_factura), total_cobrado: {{ (float) $comp->total_cobrado }}, cantidad_turnos: {{ $comp->detalles_count ?? 1 }}, es_reposicion: false, url: @js(route('cajas.comprobantes.anular', $comp->id)) })"
                                class="ml-auto px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 font-bold text-[11px]">
                            {{ $esFacturaGrupal ? 'Anular Factura (' . $comp->detalles_count . ')' : 'Anular' }}
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-xs text-slate-400">
                No se encontraron inscripciones con los filtros especificados.
            </div>
        @endforelse
    </div>

    <!-- VISTA ESCRITORIO (md+): Tabla de Alta Densidad -->
    <div class="hidden md:block rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Código / Vigencia</th>
                        <th class="px-4 py-3">Alumno</th>
                        <th class="px-4 py-3">Disciplina & Horario</th>
                        <th class="px-4 py-3">Factura & Fecha</th>
                        <th class="px-4 py-3 text-right">Importe</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($inscripciones as $inscripcion)
                        @php
                            $comp = $inscripcion->pago?->comprobante;
                            $esAnulada = $inscripcion->estado === 'ANULADA' || ($comp?->estaAnulado() ?? false);
                            $esVencida = !$esAnulada && $inscripcion->estado === 'ACTIVA' && $inscripcion->fecha_fin && $inscripcion->fecha_fin->toDateString() < $hoyStr;
                            $estadoReal = $esAnulada ? 'ANULADA' : ($esVencida ? 'VENCIDA' : $inscripcion->estado);
                            $esFacturaGrupal = ($comp?->detalles_count ?? 1) > 1;
                        @endphp
                        <tr class="transition-colors {{ $esAnulada ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-75' : 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40' }}">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $inscripcion->codigo_inscripcion }}</span>
                                <span class="block text-[10px] text-slate-400">
                                    {{ $inscripcion->fecha_inicio?->format('d/m/Y') ?? '-' }} al {{ $inscripcion->fecha_fin?->format('d/m/Y') ?? '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                @if($inscripcion->persona)
                                    <a href="{{ route('cajas.alumnos.detalle', $inscripcion->persona->id) }}" class="font-bold text-slate-800 dark:text-white hover:text-[#FF0066] hover:underline block">
                                        {{ $inscripcion->persona->nombre_completo }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-800 dark:text-white block">N/A</span>
                                @endif
                                <span class="text-[11px] text-slate-500">
                                    CI: {{ $inscripcion->persona?->ci_completo ?? 'S/CI' }} ·
                                    <span class="uppercase text-[10px] font-bold text-blue-600 dark:text-blue-400">{{ $inscripcion->persona?->tipo_persona }}</span>
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <span class="font-bold text-slate-700 dark:text-slate-200 block">
                                    {{ $inscripcion->horarioCurso?->disciplina?->nombre ?? 'N/A' }}
                                    <span class="font-normal text-slate-400">· {{ $inscripcion->tarifa?->modalidad?->nombre ?? 'Regular' }}</span>
                                </span>
                                <span class="text-[11px] text-slate-500">
                                    {{ substr($inscripcion->horarioCurso?->hora_inicio ?? '', 0, 5) }}-{{ substr($inscripcion->horarioCurso?->hora_fin ?? '', 0, 5) }}
                                    ({{ $inscripcion->horarioCurso?->dias_resumen }}) · {{ $inscripcion->horarioCurso?->nombre_instructores ?: 'Sin docente' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-200 block {{ $esAnulada ? 'line-through text-rose-600' : '' }}">
                                    {{ $comp?->numero_factura ?? '-' }}
                                    @if($esFacturaGrupal)
                                        <span class="ml-1 px-1 py-0.2 rounded bg-slate-100 dark:bg-slate-800 text-[9px] font-sans font-bold text-slate-500">
                                            {{ $comp->detalles_count }} ítems
                                        </span>
                                    @endif
                                </span>
                                <span class="text-[10px] font-bold uppercase text-slate-400">
                                    {{ $comp?->fecha_pago?->format('d/m/Y H:i') ?? '' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <span class="font-mono font-black {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                    Bs. {{ number_format((float) ($inscripcion->pago?->importe_final ?? 0), 2) }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @php
                                    $eClass = match($estadoReal) {
                                        'ACTIVA' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
                                        'VENCIDA' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                                        'ANULADA' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
                                        'REPROGRAMADA' => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
                                        default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 text-[10px] font-black rounded-full uppercase {{ $eClass }}">
                                    {{ $estadoReal }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($inscripcion->tarjeta && !$esAnulada)
                                        <a href="{{ route('cajas.tarjeta', $inscripcion->tarjeta->id) }}"
                                           target="_blank"
                                           class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white transition-colors">
                                            Tarjeta
                                        </a>
                                    @endif
                                    @if($esFacturaGrupal && !$esAnulada && $inscripcion->persona)
                                        <a href="{{ route('cajas.alumnos.detalle', $inscripcion->persona->id) }}"
                                           class="px-2 py-1 rounded-md text-[11px] font-bold border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100"
                                           title="Retirar solo a este alumno y refacturar a los restantes">
                                            Retiro 1 alumno
                                        </a>
                                    @endif
                                    @if($comp && !$esAnulada)
                                        <button type="button"
                                                @click="abrirModalCorregir({
                                                    id: {{ $comp->id }},
                                                    numero_factura: @js($comp->numero_factura),
                                                    total_cobrado: {{ (float) $comp->total_cobrado }},
                                                    url: @js(route('cajas.comprobantes.corregir', $comp->id))
                                                })"
                                                class="px-2 py-1 rounded-md text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            Corregir
                                        </button>
                                        <button type="button"
                                                @click="abrirModalAnular({
                                                    id: {{ $comp->id }},
                                                    numero_factura: @js($comp->numero_factura),
                                                    total_cobrado: {{ (float) $comp->total_cobrado }},
                                                    cantidad_turnos: {{ $comp->detalles_count ?? 1 }},
                                                    es_reposicion: false,
                                                    url: @js(route('cajas.comprobantes.anular', $comp->id))
                                                })"
                                                class="px-2 py-1 rounded-md text-[11px] font-bold border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50"
                                                title="{{ $esFacturaGrupal ? 'Anula la factura completa de los ' . $comp->detalles_count . ' alumnos' : 'Anular comprobante' }}">
                                            {{ $esFacturaGrupal ? 'Anular (' . $comp->detalles_count . ')' : 'Anular' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                No se encontraron inscripciones con los filtros especificados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($inscripciones->hasPages())
        <div class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            {{ $inscripciones->links() }}
        </div>
    @endif
</div>
