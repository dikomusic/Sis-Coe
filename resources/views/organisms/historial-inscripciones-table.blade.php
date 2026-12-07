<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-3">Código / Vigencia</th>
                    <th class="px-4 py-3">Alumno</th>
                    <th class="px-4 py-3">Disciplina & Horario</th>
                    <th class="px-4 py-3">Factura & Método</th>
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
                    @endphp
                    <tr class="transition-colors {{ $esAnulada ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-75' : 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40' }}">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $inscripcion->codigo_inscripcion }}</span>
                            <span class="block text-[10px] text-slate-400">
                                {{ $inscripcion->fecha_inicio?->format('d/m/Y') ?? '-' }} al {{ $inscripcion->fecha_fin?->format('d/m/Y') ?? '-' }}
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <span class="font-bold text-slate-800 dark:text-white block">{{ $inscripcion->persona?->nombre_completo ?? 'N/A' }}</span>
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
                            </span>
                            <span class="text-[10px] font-bold uppercase text-slate-400">
                                {{ $comp?->metodo_pago ?? 'EFECTIVO' }} · {{ $comp?->fecha_pago?->format('d/m/Y H:i') ?? '' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <span class="font-mono font-black {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                Bs. {{ number_format((float) ($inscripcion->pago?->importe_final ?? 0), 2) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @php
                                $eClass = match($inscripcion->estado) {
                                    'ACTIVA' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
                                    'ANULADA' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
                                    'REPROGRAMADA' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                };
                            @endphp
                            <span class="px-2 py-0.5 text-[10px] font-black rounded-full uppercase {{ $eClass }}">
                                {{ $inscripcion->estado }}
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
                                @if($comp && !$esAnulada)
                                    <button type="button"
                                            @click="abrirModalCorregir({
                                                id: {{ $comp->id }},
                                                numero_factura: @js($comp->numero_factura),
                                                metodo_pago: @js($comp->metodo_pago ?? 'EFECTIVO'),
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
                                                url: @js(route('cajas.comprobantes.anular', $comp->id))
                                            })"
                                            class="px-2 py-1 rounded-md text-[11px] font-bold border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50">
                                        Anular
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

    @if($inscripciones->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
            {{ $inscripciones->links() }}
        </div>
    @endif
</div>
