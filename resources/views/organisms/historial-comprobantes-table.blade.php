<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-3">Factura / Fecha</th>
                    <th class="px-4 py-3">Alumno(s) y Cursos</th>
                    <th class="px-4 py-3">Cajero</th>
                    <th class="px-4 py-3">Método</th>
                    <th class="px-4 py-3 text-right">Total Cobrado</th>
                    <th class="px-4 py-3 text-center">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($comprobantes as $comp)
                    @php
                        $detalles = $comp->detalles;
                        $cantTurnos = $detalles->count();
                        $esAnulado = $comp->estaAnulado();
                        $primerDetalle = $detalles->first();
                        $alumnosUnicos = $detalles->map(fn($d) => $d->inscripcion?->persona?->nombre_completo)->filter()->unique()->values();
                        $disciplinasUnicas = $detalles->map(fn($d) => $d->inscripcion?->horarioCurso?->disciplina?->nombre)->filter()->unique()->values();
                    @endphp

                    <!-- Fila Principal del Comprobante (1:N) -->
                    <tr class="transition-colors {{ $esAnulado ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-75' : 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40' }}">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="toggleExpand({{ $comp->id }})"
                                    class="h-5 w-5 rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 text-[10px] font-black flex items-center justify-center hover:bg-slate-100"
                                    :title="estaExpandido({{ $comp->id }}) ? 'Ocultar detalle' : 'Ver detalle de turnos'"
                                    x-text="estaExpandido({{ $comp->id }}) ? '−' : '+'"
                                ></button>
                                <div>
                                    <span class="font-mono font-black text-slate-900 dark:text-white {{ $esAnulado ? 'line-through text-rose-700 dark:text-rose-400' : '' }}">
                                        {{ $comp->numero_factura }}
                                    </span>
                                    <span class="block text-[10px] text-slate-400">
                                        {{ $comp->fecha_pago ? $comp->fecha_pago->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-800 dark:text-slate-100">
                                {{ $alumnosUnicos->first() ?? 'Sin alumno' }}
                                @if($alumnosUnicos->count() > 1)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                        +{{ $alumnosUnicos->count() - 1 }} persona(s)
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span>{{ $disciplinasUnicas->join(', ') ?: 'Curso COE' }}</span>
                                <span class="text-slate-300">·</span>
                                <button type="button" @click="toggleExpand({{ $comp->id }})" class="font-bold text-slate-700 dark:text-slate-300 hover:text-[#FF0066] underline decoration-dotted">
                                    {{ $cantTurnos }} {{ $cantTurnos === 1 ? 'turno' : 'turnos' }}
                                </button>
                                @if($comp->observacion)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[10px] font-bold" title="{{ $comp->observacion }}">
                                        Corregido
                                    </span>
                                @endif
                            </div>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                            {{ $comp->cajero?->name ?? 'Sistema' }}
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap">
                            @php
                                $mClass = match($comp->metodo_pago) {
                                    'QR' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
                                    'EXONERADO' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase {{ $mClass }}">
                                {{ $comp->metodo_pago ?? 'EFECTIVO' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <span class="font-mono font-black text-sm {{ $esAnulado ? 'line-through text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                                Bs. {{ number_format((float) $comp->total_cobrado, 2) }}
                            </span>
                            @if((float) $comp->total_descuento > 0)
                                <span class="block text-[10px] text-emerald-600 dark:text-emerald-400 font-mono">
                                    Desc. -Bs. {{ number_format((float) $comp->total_descuento, 2) }}
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $esAnulado ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' }}">
                                {{ $comp->estado ?? 'EMITIDO' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($cantTurnos === 1 && $primerDetalle?->inscripcion?->tarjeta && !$esAnulado)
                                    <a href="{{ route('cajas.tarjeta', $primerDetalle->inscripcion->tarjeta->id) }}"
                                       target="_blank"
                                       class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white transition-colors">
                                        Tarjeta
                                    </a>
                                @else
                                    <button type="button"
                                            @click="toggleExpand({{ $comp->id }})"
                                            class="px-2.5 py-1 rounded-md text-[11px] font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                                        Detalle
                                    </button>
                                @endif

                                @if(!$esAnulado)
                                    <button type="button"
                                            @click="abrirModalCorregir({
                                                id: {{ $comp->id }},
                                                numero_factura: @js($comp->numero_factura),
                                                metodo_pago: @js($comp->metodo_pago ?? 'EFECTIVO'),
                                                total_cobrado: {{ (float) $comp->total_cobrado }},
                                                url: @js(route('cajas.comprobantes.corregir', $comp->id))
                                            })"
                                            class="px-2 py-1 rounded-md text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                                            title="Corregir N° Factura o Método de Pago">
                                        Corregir
                                    </button>
                                    <button type="button"
                                            @click="abrirModalAnular({
                                                id: {{ $comp->id }},
                                                numero_factura: @js($comp->numero_factura),
                                                total_cobrado: {{ (float) $comp->total_cobrado }},
                                                cantidad_turnos: {{ $cantTurnos }},
                                                url: @js(route('cajas.comprobantes.anular', $comp->id))
                                            })"
                                            class="px-2 py-1 rounded-md text-[11px] font-bold border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50"
                                            title="Anular comprobante y liberar cupos">
                                        Anular
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <!-- Fila Expandible: Detalle 1..N de Inscripciones y Auditoría -->
                    <tr x-show="estaExpandido({{ $comp->id }})" x-cloak class="bg-slate-50/70 dark:bg-slate-950/40">
                        <td colspan="7" class="px-6 py-3">
                            <div class="space-y-2">
                                <div class="divide-y divide-slate-200/70 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                                    @foreach($detalles as $det)
                                        @php $ins = $det->inscripcion; @endphp
                                        <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-mono font-bold text-slate-500">{{ $ins?->codigo_inscripcion ?? '-' }}</span>
                                                    <span class="font-bold text-slate-900 dark:text-white">{{ $ins?->persona?->nombre_completo ?? 'N/A' }}</span>
                                                    <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                        {{ $ins?->persona?->tipo_persona ?? 'PARTICULAR' }}
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-slate-500 mt-0.5">
                                                    <strong>{{ $ins?->horarioCurso?->disciplina?->nombre ?? 'Curso' }}</strong> ·
                                                    {{ substr($ins?->horarioCurso?->hora_inicio ?? '', 0, 5) }} - {{ substr($ins?->horarioCurso?->hora_fin ?? '', 0, 5) }}
                                                    ({{ $ins?->horarioCurso?->dias_resumen ?? '' }}) ·
                                                    Prof. {{ $ins?->horarioCurso?->nombre_instructores ?: 'Sin asignar' }} ·
                                                    {{ $ins?->tarifa?->modalidad?->nombre ?? 'Regular' }}
                                                </p>
                                            </div>

                                            <div class="flex items-center gap-3 shrink-0">
                                                <div class="text-right">
                                                    <span class="font-mono font-bold text-slate-900 dark:text-white block">
                                                        Bs. {{ number_format((float) $det->importe_final, 2) }}
                                                    </span>
                                                    @if($det->motivo_descuento)
                                                        <span class="text-[10px] text-emerald-600 dark:text-emerald-400 block">
                                                            {{ $det->motivo_descuento }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $ins?->estado === 'ACTIVA' ? 'bg-emerald-100 text-emerald-800' : ($ins?->estado === 'ANULADA' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600') }}">
                                                    {{ $ins?->estado ?? '-' }}
                                                </span>

                                                @if($ins?->tarjeta && !$esAnulado)
                                                    <a href="{{ route('cajas.tarjeta', $ins->tarjeta->id) }}"
                                                       target="_blank"
                                                       class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#FF0066] hover:bg-[#E6005C] text-white">
                                                        Ver / Imprimir Tarjeta
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @if($esAnulado)
                                    <div class="px-3 py-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-[11px] text-rose-800 dark:text-rose-200">
                                        <strong>Anulado:</strong> {{ $comp->motivo_anulacion ?? 'Sin motivo registrado' }}
                                        @if($comp->anuladoPor || $comp->anulado_en)
                                            <span class="text-rose-600 dark:text-rose-400">
                                                ({{ $comp->anuladoPor?->name ?? 'Sistema' }} · {{ $comp->anulado_en?->format('d/m/Y H:i') }})
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if($comp->observacion)
                                    <div class="px-3 py-2 rounded-lg bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-[11px] text-amber-900 dark:text-amber-200 whitespace-pre-line">
                                        <strong>Auditoría de correcciones:</strong>
                                        {{ "\n" . $comp->observacion }}
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                            No se encontraron comprobantes con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($comprobantes->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
            {{ $comprobantes->links() }}
        </div>
    @endif
</div>
