<!-- Organismo Multipantalla: Comprobantes (1:N) — Tabla Desktop + Tarjetas Táctiles Móvil -->
@php $hoyStr = now()->toDateString(); @endphp

<div class="space-y-3">
    <!-- VISTA MÓVIL / TABLET PEQUEÑA (< md): Tarjetas Táctiles sin Scroll Horizontal -->
    <div class="md:hidden space-y-2.5">
        @forelse($comprobantes as $comp)
            @php
                $detalles = $comp->detalles;
                $cantTurnos = $detalles->count();
                $esAnulado = $comp->estaAnulado();
                $esReposicion = $cantTurnos > 0 && $detalles->every(fn($d) => strtoupper((string) $d->tipo_beneficio) === 'REPOSICION_TARJETA');
                $primerDetalle = $detalles->first();
                $alumnosUnicos = $detalles->map(fn($d) => $d->inscripcion?->persona?->nombre_completo)->filter()->unique()->values();
                $disciplinasUnicas = $detalles->map(fn($d) => $d->inscripcion?->horarioCurso?->disciplina?->nombre)->filter()->unique()->values();
                $tipoLabel = $esReposicion ? 'REPOSICIÓN Bs.20' : match($comp->tipo_comprobante) {
                    'EXONERADO' => 'BECADO / EXON.',
                    'RECIBO_INTERNO' => 'RECIBO',
                    default => 'FACTURA',
                };
            @endphp
            <div class="rounded-xl border {{ $esAnulado ? 'border-rose-200 dark:border-rose-900 bg-rose-50/40 dark:bg-rose-950/10 opacity-80' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }} p-3.5 shadow-xs space-y-2.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-black {{ $esAnulado ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                {{ $comp->numero_factura }}
                            </span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase {{ $esAnulado ? 'bg-rose-100 text-rose-800' : ($esReposicion ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ $esAnulado ? 'ANULADO' : $tipoLabel }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-800 dark:text-white mt-1 truncate">
                            {{ $alumnosUnicos->first() ?? ($esAnulado ? 'Factura Anulada / Refacturada' : 'Sin alumno') }}
                            @if($alumnosUnicos->count() > 1)
                                <span class="text-[10px] text-slate-500">+{{ $alumnosUnicos->count() - 1 }}</span>
                            @endif
                        </p>
                        <p class="text-[11px] text-slate-500 truncate">
                            {{ $disciplinasUnicas->join(', ') ?: 'Curso COE' }} · {{ $comp->fecha_pago?->format('d/m/Y H:i') ?? '-' }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-mono font-black text-sm {{ $esAnulado ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                            Bs. {{ number_format((float) $comp->total_cobrado, 2) }}
                        </span>
                        <span class="block text-[10px] text-slate-400">{{ $cantTurnos }} {{ $cantTurnos === 1 ? 'ítem' : 'ítems' }}</span>
                    </div>
                </div>

                <!-- Detalle expandible móvil -->
                <div x-show="estaExpandido({{ $comp->id }})" x-cloak class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    @foreach($detalles as $det)
                        @php $ins = $det->inscripcion; @endphp
                        <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between gap-2 text-[11px]">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-white truncate">{{ $ins?->persona?->nombre_completo ?? 'N/A' }}</p>
                                <p class="text-[10px] text-slate-500 truncate">
                                    {{ $ins?->horarioCurso?->disciplina?->nombre ?? 'Curso' }} ·
                                    {{ $ins?->fecha_inicio?->format('d/m') ?? '-' }} → {{ $ins?->fecha_fin?->format('d/m/Y') ?? '-' }}
                                </p>
                            </div>
                            @if($ins?->tarjeta && !$esAnulado)
                                <a href="{{ route('cajas.tarjeta', $ins->tarjeta->id) }}" target="_blank" class="px-2 py-1 rounded bg-[#FF0066] text-white text-[10px] font-bold shrink-0">
                                    Tarjeta
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="toggleExpand({{ $comp->id }})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 font-bold text-[11px] text-slate-700 dark:text-slate-200">
                        <span x-text="estaExpandido({{ $comp->id }}) ? 'Ocultar' : 'Detalle ({{ $cantTurnos }})'"></span>
                    </button>
                    @if($cantTurnos === 1 && $primerDetalle?->inscripcion?->tarjeta && !$esAnulado)
                        <a href="{{ route('cajas.tarjeta', $primerDetalle->inscripcion->tarjeta->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold text-[11px]">
                            Tarjeta
                        </a>
                    @endif
                    @if(!$esAnulado)
                        <button type="button"
                                @click="abrirModalCorregir({ id: {{ $comp->id }}, numero_factura: @js($comp->numero_factura), total_cobrado: {{ (float) $comp->total_cobrado }}, url: @js(route('cajas.comprobantes.corregir', $comp->id)) })"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 font-bold text-[11px] text-slate-600 dark:text-slate-300">
                            Corregir
                        </button>
                        <button type="button"
                                @click="abrirModalAnular({ id: {{ $comp->id }}, numero_factura: @js($comp->numero_factura), total_cobrado: {{ (float) $comp->total_cobrado }}, cantidad_turnos: {{ $cantTurnos }}, es_reposicion: {{ $esReposicion ? 'true' : 'false' }}, url: @js(route('cajas.comprobantes.anular', $comp->id)) })"
                                class="ml-auto px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 font-bold text-[11px]">
                            Anular
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-xs text-slate-400">
                No se encontraron comprobantes con los filtros seleccionados.
            </div>
        @endforelse
    </div>

    <!-- VISTA ESCRITORIO (md+): Tabla Completa Expandible -->
    <div class="hidden md:block rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Factura / Fecha</th>
                        <th class="px-4 py-3">Alumno(s) y Cursos</th>
                        <th class="px-4 py-3">Cajero</th>
                        <th class="px-4 py-3">Tipo</th>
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
                            $esReposicion = $cantTurnos > 0 && $detalles->every(fn($d) => strtoupper((string) $d->tipo_beneficio) === 'REPOSICION_TARJETA');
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
                                @if($esAnulado && $cantTurnos === 0)
                                    <div class="font-bold text-rose-700 dark:text-rose-300">
                                        Factura Anulada / Refacturada
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate max-w-md" title="{{ $comp->motivo_anulacion ?: $comp->observacion }}">
                                        {{ $comp->motivo_anulacion ?: 'Turnos trasladados a nueva factura' }}
                                    </div>
                                @else
                                    <div class="font-bold text-slate-800 dark:text-slate-100">
                                        @if($primerDetalle?->inscripcion?->persona)
                                            <a href="{{ route('cajas.alumnos.detalle', $primerDetalle->inscripcion->persona->id) }}"
                                               class="hover:text-[#FF0066] hover:underline transition-colors"
                                               title="Ver expediente del alumno">
                                                {{ $alumnosUnicos->first() ?? 'Sin alumno' }}
                                            </a>
                                        @else
                                            {{ $alumnosUnicos->first() ?? 'Sin alumno' }}
                                        @endif
                                        @if($alumnosUnicos->count() > 1)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                                +{{ $alumnosUnicos->count() - 1 }} persona(s)
                                            </span>
                                        @endif
                                        @if($esReposicion)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[10px] font-black uppercase">
                                                Reposición Bs. 20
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
                                                Auditado
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                {{ $comp->cajero?->name ?? 'Sistema' }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                @php
                                    $tipoLabel = match($comp->tipo_comprobante) {
                                        'EXONERADO' => 'BECADO / EXON.',
                                        'RECIBO_INTERNO' => 'RECIBO',
                                        default => 'FACTURA',
                                    };
                                    $mClass = match($comp->tipo_comprobante) {
                                        'RECIBO_INTERNO' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
                                        'EXONERADO' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
                                        default => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase {{ $mClass }}">
                                    {{ $tipoLabel }}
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
                                                    total_cobrado: {{ (float) $comp->total_cobrado }},
                                                    url: @js(route('cajas.comprobantes.corregir', $comp->id))
                                                })"
                                                class="px-2 py-1 rounded-md text-[11px] font-bold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                                                title="Corregir N° Factura / Recibo">
                                            Corregir
                                        </button>
                                        <button type="button"
                                                @click="abrirModalAnular({
                                                    id: {{ $comp->id }},
                                                    numero_factura: @js($comp->numero_factura),
                                                    total_cobrado: {{ (float) $comp->total_cobrado }},
                                                    cantidad_turnos: {{ $cantTurnos }},
                                                    es_reposicion: {{ $esReposicion ? 'true' : 'false' }},
                                                    url: @js(route('cajas.comprobantes.anular', $comp->id))
                                                })"
                                                class="px-2 py-1 rounded-md text-[11px] font-bold border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50"
                                                title="Anular comprobante">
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
                                            @php
                                                $ins = $det->inscripcion;
                                                $detEsRepo = strtoupper((string) $det->tipo_beneficio) === 'REPOSICION_TARJETA';
                                                $insVencida = $ins && $ins->estado === 'ACTIVA' && $ins->fecha_fin && $ins->fecha_fin->toDateString() < $hoyStr;
                                                $estadoReal = $insVencida ? 'VENCIDA' : ($ins?->estado ?? '-');
                                            @endphp
                                            <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="font-mono font-bold text-slate-500">{{ $ins?->codigo_inscripcion ?? '-' }}</span>
                                                        @if($ins?->persona)
                                                            <a href="{{ route('cajas.alumnos.detalle', $ins->persona->id) }}" class="font-bold text-slate-900 dark:text-white hover:text-[#FF0066] hover:underline">
                                                                {{ $ins->persona->nombre_completo }}
                                                            </a>
                                                        @else
                                                            <span class="font-bold text-slate-900 dark:text-white">N/A</span>
                                                        @endif
                                                        <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                            {{ $ins?->persona?->tipo_persona ?? 'PARTICULAR' }}
                                                        </span>
                                                        @if($detEsRepo)
                                                            <span class="text-[10px] uppercase font-black px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">
                                                                Reposición Tarjeta
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                                        <strong>{{ $ins?->horarioCurso?->disciplina?->nombre ?? 'Curso' }}</strong> ·
                                                        {{ substr($ins?->horarioCurso?->hora_inicio ?? '', 0, 5) }} - {{ substr($ins?->horarioCurso?->hora_fin ?? '', 0, 5) }}
                                                        ({{ $ins?->horarioCurso?->dias_resumen ?? '' }}) ·
                                                        Prof. {{ $ins?->horarioCurso?->nombre_instructores ?: 'Sin asignar' }} ·
                                                        <span class="font-mono text-slate-700 dark:text-slate-300">
                                                            {{ $ins?->fecha_inicio?->format('d/m/Y') ?? '-' }} → {{ $ins?->fecha_fin?->format('d/m/Y') ?? '-' }}
                                                        </span>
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

                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $estadoReal === 'ACTIVA' ? 'bg-emerald-100 text-emerald-800' : ($estadoReal === 'VENCIDA' ? 'bg-amber-100 text-amber-800' : ($estadoReal === 'ANULADA' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')) }}">
                                                        {{ $estadoReal }}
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
    </div>

    @if($comprobantes->hasPages())
        <div class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            {{ $comprobantes->links() }}
        </div>
    @endif
</div>
