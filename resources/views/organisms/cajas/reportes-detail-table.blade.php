<!-- Organismo: Tabla Detallada de Comprobantes Emitidos + Acta Imprimible -->
<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-black text-slate-900 dark:text-white text-xs uppercase tracking-wider">Comprobantes y Facturas Emitidas</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">
                @if($totalInscripciones > count($comprobantesPaginados))
                    Mostrando los {{ count($comprobantesPaginados) }} cobros más recientes de {{ number_format($totalInscripciones) }} totales.
                @else
                    Detalle para auditoría y balance de caja ({{ $totalInscripciones }} registros).
                @endif
            </p>
        </div>
        <span class="px-3 py-1 text-xs font-mono font-black rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
            Bs. {{ number_format($totalRecaudado, 2) }}
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/50 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-3">N° Factura</th>
                    <th class="px-4 py-3">Fecha / Tipo</th>
                    <th class="px-4 py-3">Alumno</th>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Disciplina & Horario</th>
                    <th class="px-4 py-3 text-right">Base</th>
                    <th class="px-4 py-3 text-right">Desc.</th>
                    <th class="px-4 py-3 text-right">Total Pagado</th>
                    <th class="px-4 py-3 text-right no-print">Tarjeta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($comprobantesPaginados as $pago)
                    @php
                        $tipo = $pago->inscripcion?->persona?->tipo_persona ?? 'PARTICULAR';
                        $tipoComp = match($pago->comprobante?->tipo_comprobante) {
                            'EXONERADO' => 'BECADO / EXON.',
                            'RECIBO_INTERNO' => 'RECIBO',
                            default => 'FACTURA',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900 dark:text-white whitespace-nowrap">
                            {{ $pago->numero_factura }}
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                            {{ $pago->created_at?->format('d/m/Y H:i') }}
                            <span class="block text-[10px] font-sans font-bold uppercase text-slate-400">{{ $tipoComp }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-bold text-slate-800 dark:text-white block">{{ $pago->inscripcion?->persona?->nombre_completo ?? 'N/A' }}</span>
                            <span class="text-[10px] font-mono text-slate-400">CI: {{ $pago->inscripcion?->persona?->ci_completo ?? 'S/CI' }}</span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded uppercase
                                {{ $tipo === 'SOCIO' ? 'bg-blue-100 text-blue-800' : ($tipo === 'BENEFICIARIO' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                                {{ $pago->tipo_beneficio === 'UEE' ? 'U.E.E.' : $tipo }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                            <strong>{{ $pago->inscripcion?->horarioCurso?->disciplina?->nombre ?? 'N/A' }}</strong>
                            <span class="block text-[10px] text-slate-400">
                                {{ $pago->inscripcion?->horarioCurso?->dias_resumen ?? '' }}
                                ({{ substr($pago->inscripcion?->horarioCurso?->hora_inicio ?? '', 0, 5) }}-{{ substr($pago->inscripcion?->horarioCurso?->hora_fin ?? '', 0, 5) }})
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-slate-500 whitespace-nowrap">
                            Bs. {{ number_format($pago->importe_base, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-600 font-semibold whitespace-nowrap">
                            {{ $pago->monto_descuento > 0 ? ('-Bs. ' . number_format($pago->monto_descuento, 2)) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-black text-[#FF0066] whitespace-nowrap">
                            Bs. {{ number_format($pago->importe_final, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right no-print whitespace-nowrap">
                            @if($pago->inscripcion?->tarjeta)
                                <a href="{{ route('cajas.tarjeta', $pago->inscripcion->tarjeta->id) }}" 
                                   target="_blank"
                                   class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white">
                                    Tarjeta
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-8 text-center text-slate-400">
                            No se encontraron registros para el filtro seleccionado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Acta Oficial Imprimible -->
<div class="hidden print:block pt-8 space-y-6">
    <div class="border-t-2 border-dashed border-slate-400 pt-6">
        <div class="text-center mb-4">
            <h3 class="text-base font-black uppercase tracking-wider">CÍRCULO DE OFICIALES DEL EJÉRCITO</h3>
            <p class="text-xs font-bold uppercase text-slate-600">Dirección de Deportes y Actividades Recreativas • Ventanilla de Caja</p>
            <h4 class="text-sm font-black uppercase text-slate-900 mt-2">Acta Oficial de Arqueo y Cierre Financiero</h4>
            <p class="text-xs text-slate-600 mt-0.5">Período: {{ $etiquetaPeriodo }}</p>
        </div>

        <div class="grid grid-cols-4 gap-4 border border-black p-4 text-xs my-4">
            <div><span class="block font-bold">TOTAL RECAUDADO:</span><span class="text-sm font-black">Bs. {{ number_format($totalRecaudado, 2) }}</span></div>
            <div><span class="block font-bold">FACTURADO:</span><span class="text-sm font-black">Bs. {{ number_format($totalFacturado ?? 0, 2) }}</span></div>
            <div><span class="block font-bold">RECIBOS INTERNOS:</span><span class="text-sm font-black">Bs. {{ number_format($totalRecibosInternos ?? 0, 2) }}</span></div>
            <div><span class="block font-bold">ANULADOS:</span><span class="text-sm font-black">{{ $totalAnuladosCount ?? 0 }} (Bs. {{ number_format($totalAnuladosMonto ?? 0, 2) }})</span></div>
        </div>

        <div class="my-4">
            <p class="text-xs font-bold uppercase border-b border-black pb-1 mb-2">Desglose de Ingresos por Disciplina:</p>
            <div class="grid grid-cols-2 gap-2 text-xs">
                @foreach($porDisciplina as $nombreDisc => $dataDisc)
                    <div class="flex justify-between border-b border-slate-300 py-0.5">
                        <span>{{ $nombreDisc }} ({{ $dataDisc['cantidad'] }}):</span>
                        <span class="font-bold">Bs. {{ number_format($dataDisc['total'], 2) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 gap-12 pt-16 text-center text-xs">
            <div class="border-t border-black pt-2">
                <p class="font-bold uppercase">{{ auth()->user()->name ?? 'Cajero de Turno' }}</p>
                <p class="text-slate-500">Cajero Responsable de Ventanilla COE</p>
            </div>
            <div class="border-t border-black pt-2">
                <p class="font-bold uppercase">Gerencia / Tesorería COE</p>
                <p class="text-slate-500">V° B° Recibido Conforme</p>
            </div>
        </div>
    </div>
</div>
