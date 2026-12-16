<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
        <div>
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                Últimos Comprobantes de Hoy
            </h3>
            <p class="text-[10px] text-slate-400">Facturas y recibos emitidos en la jornada actual</p>
        </div>
        <a href="{{ route('cajas.historial', ['fecha_desde' => $arqueoHoy['fecha_hoy'], 'fecha_hasta' => $arqueoHoy['fecha_hoy']]) }}"
           class="text-xs font-bold text-[#FF0066] hover:underline">
            Ver todos →
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/50 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-2.5">Factura / Hora</th>
                    <th class="px-4 py-2.5">Alumno(s) y Curso</th>
                    <th class="px-4 py-2.5">Tipo / Estado</th>
                    <th class="px-4 py-2.5 text-right">Total</th>
                    <th class="px-4 py-2.5 text-right">Tarjeta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($ultimosComprobantesHoy as $comp)
                    @php
                        $esAnulado = $comp->estaAnulado();
                        $detalles = $comp->detalles;
                        $cant = $detalles->count();
                        $primero = $detalles->first();
                        $alumnos = $detalles->map(fn($d) => $d->inscripcion?->persona?->nombre_completo)->filter()->unique()->values();
                        $disciplinas = $detalles->map(fn($d) => $d->inscripcion?->horarioCurso?->disciplina?->nombre)->filter()->unique()->values();
                        $tipoEtiqueta = match($comp->tipo_comprobante) {
                            'EXONERADO' => 'BECADO / EXON.',
                            'RECIBO_INTERNO' => 'RECIBO',
                            default => 'FACTURA',
                        };
                    @endphp
                    <tr class="{{ $esAnulado ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-70' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40' }}">
                        <td class="px-4 py-2.5 whitespace-nowrap font-mono">
                            <span class="font-bold {{ $esAnulado ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                {{ $comp->numero_factura }}
                            </span>
                            <span class="block text-[10px] text-slate-400">
                                {{ $comp->fecha_pago?->format('H:i') ?? '-' }}
                            </span>
                        </td>

                        <td class="px-4 py-2.5 min-w-0">
                            <span class="font-bold text-slate-800 dark:text-white block truncate max-w-[200px]">
                                {{ $alumnos->first() ?? 'Sin alumno' }}
                                @if($alumnos->count() > 1)
                                    <span class="text-[10px] font-semibold text-slate-500">+{{ $alumnos->count() - 1 }}</span>
                                @endif
                            </span>
                            <span class="text-[10px] text-slate-500 block truncate max-w-[200px]">
                                {{ $disciplinas->join(', ') ?: 'Curso' }}
                                @if($cant > 1) · {{ $cant }} turnos @endif
                            </span>
                        </td>

                        <td class="px-4 py-2.5 whitespace-nowrap">
                            @if($esAnulado)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                                    ANULADO
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold uppercase {{ $comp->tipo_comprobante === 'RECIBO_INTERNO' ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300' : ($comp->tipo_comprobante === 'EXONERADO' ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300') }}">
                                    {{ $tipoEtiqueta }}
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-2.5 text-right whitespace-nowrap font-mono font-black {{ $esAnulado ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                            Bs. {{ number_format((float) $comp->total_cobrado, 2) }}
                        </td>

                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            @if(!$esAnulado && $cant === 1 && $primero?->inscripcion?->tarjeta)
                                <a href="{{ route('cajas.tarjeta', $primero->inscripcion->tarjeta->id) }}"
                                   target="_blank"
                                   class="px-2 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white font-bold text-[10px]">
                                    Imprimir
                                </a>
                            @else
                                <a href="{{ route('cajas.historial', ['buscar' => $comp->numero_factura]) }}"
                                   class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 font-bold text-[10px]">
                                    Ver ({{ $cant }})
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">
                            <p>Todavía no se registraron cobros hoy.</p>
                            <a href="{{ route('cajas.ventanilla') }}" class="inline-block mt-2 px-3 py-1.5 rounded-lg bg-[#FF0066] text-white font-bold text-[11px] hover:bg-[#E6005C]">
                                + Abrir Ventanilla de Cobro
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
