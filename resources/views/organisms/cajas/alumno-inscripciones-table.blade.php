<!-- Organismo Multipantalla: Historial de Inscripciones del Alumno (Desktop Tabla + Móvil Tarjetas) -->
@php $hoyCarbon = now()->startOfDay(); $hoyStr = $hoyCarbon->toDateString(); @endphp

<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-visible">
    <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
            Historial de Inscripciones y Tarjetas
        </h3>
        <span class="text-[11px] font-bold text-slate-400">{{ $inscripciones->count() }} registro(s)</span>
    </div>

    <!-- VISTA MÓVIL (< md): Tarjetas Táctiles sin menú recortado -->
    <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($inscripciones as $ins)
            @php
                $comp = $ins->pago?->comprobante;
                $esAnulada = $ins->estado === 'ANULADA' || ($comp?->estaAnulado() ?? false);
                $esVencida = !$esAnulada && $ins->estado === 'ACTIVA' && $ins->fecha_fin && $ins->fecha_fin->toDateString() < $hoyStr;
                $estadoReal = $esAnulada ? 'ANULADA' : ($esVencida ? 'VENCIDA' : $ins->estado);
                $esVigente = !$esAnulada && !$esVencida && $ins->estado === 'ACTIVA';
                $diasRestantes = $ins->fecha_fin ? (int) $hoyCarbon->diffInDays($ins->fecha_fin->copy()->startOfDay(), false) : null;
                $reimpresiones = (int) ($ins->tarjeta?->reimpresiones_count ?? 0);
                $yaCambioHorario = $ins->reprogramaciones->contains(fn($r) => $r->tipo_reprogramacion === 'CAMBIO_HORARIO_DOCENTE');

                $otrosActivos = $comp && !$comp->estaAnulado()
                    ? $comp->detalles
                        ->filter(fn($d) => $d->inscripcion_id !== $ins->id && $d->inscripcion && $d->inscripcion->estado !== 'ANULADA')
                        ->map(fn($d) => [
                            'id'         => $d->inscripcion_id,
                            'alumno'     => $d->inscripcion?->persona?->nombre_completo ?? 'ALUMNO',
                            'disciplina' => $d->inscripcion?->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                            'importe'    => (float) $d->importe_final,
                        ])->values()->all()
                    : [];

                $payloadCambio = [
                    'tarjetaId'      => $ins->tarjeta?->id,
                    'horarioActualId'=> $ins->horario_curso_id,
                    'disciplinaId'   => $ins->horarioCurso?->disciplina_id,
                    'disciplina'     => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                    'horarioActual'  => substr($ins->horarioCurso?->hora_inicio ?? '00:00', 0, 5) . ' - ' . substr($ins->horarioCurso?->hora_fin ?? '00:00', 0, 5),
                    'diasActual'     => $ins->horarioCurso?->dias_resumen ?? '',
                    'profesorActual' => $ins->horarioCurso?->nombre_instructores ?: 'Sin asignar',
                ];
                $payloadRetiro = [
                    'url'             => route('cajas.inscripciones.anular', $ins->id),
                    'disciplina'      => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                    'modalidad'       => $ins->tarifa?->modalidad?->nombre ?? 'Regular',
                    'facturaOriginal' => $comp?->numero_factura ?? 'S/N',
                    'importePagado'   => (float) ($ins->pago?->importe_final ?? 0),
                    'clasesTotales'   => max(1, (int) ($ins->tarjeta?->asistencias_permitidas ?? $ins->tarifa?->modalidad?->cantidad_clases ?? 12)),
                    'clasesAsistidas' => (int) ($ins->tarjeta?->asistencias_utilizadas ?? 0),
                    'otrosActivos'    => $otrosActivos,
                ];
                $payloadRepo = $ins->tarjeta ? [
                    'url'           => route('cajas.tarjetas.reponer', $ins->tarjeta->id),
                    'disciplina'    => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                    'codigoTarjeta' => $ins->tarjeta->codigo_tarjeta,
                ] : null;
            @endphp
            <div class="p-3.5 space-y-2 text-xs {{ $esAnulada ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-75' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-black text-slate-900 dark:text-white">{{ $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO COE' }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $estadoReal === 'ACTIVA' ? 'bg-emerald-100 text-emerald-800' : ($estadoReal === 'VENCIDA' ? 'bg-amber-100 text-amber-800' : ($estadoReal === 'ANULADA' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800')) }}">
                                {{ $estadoReal }}
                            </span>
                            @if($reimpresiones > 0)
                                <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[9px] font-bold">Reimp. ×{{ $reimpresiones }}</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                            {{ substr($ins->horarioCurso?->hora_inicio ?? '00:00', 0, 5) }} - {{ substr($ins->horarioCurso?->hora_fin ?? '00:00', 0, 5) }}
                            ({{ $ins->horarioCurso?->dias_resumen }}) · {{ $ins->horarioCurso?->nombre_instructores ?: 'Sin asignar' }}
                        </p>
                        <p class="text-[10px] font-mono text-slate-500 mt-0.5">
                            {{ $ins->fecha_inicio?->format('d/m/Y') ?? '-' }} → {{ $ins->fecha_fin?->format('d/m/Y') ?? '-' }}
                            @if($esVigente && $diasRestantes !== null)
                                · <strong class="{{ $diasRestantes <= 3 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $diasRestantes === 0 ? 'Vence hoy' : 'Quedan ' . $diasRestantes . 'd' }}</strong>
                            @endif
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-mono font-black {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                            Bs. {{ number_format((float) ($ins->pago?->importe_final ?? 0), 2) }}
                        </span>
                        <span class="block font-mono text-[10px] text-slate-400">{{ $comp?->numero_factura ?? '-' }}</span>
                    </div>
                </div>

                @if(!$esAnulada)
                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        @if($ins->tarjeta)
                            <a href="{{ route('cajas.tarjeta', $ins->tarjeta->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-bold">
                                Tarjeta
                            </a>
                        @endif

                        @if($esVencida)
                            <a href="{{ route('cajas.ventanilla', ['persona_id' => $alumno->id, 'disciplina_id' => $ins->horarioCurso?->disciplina_id]) }}"
                               class="px-2.5 py-1.5 rounded-lg bg-[#FF0066] text-white text-[11px] font-black">
                                Renovar →
                            </a>
                        @elseif($esVigente)
                            @if($ins->tarjeta && !$yaCambioHorario)
                                <button type="button" @click="abrirModalCambioHorario(@js($payloadCambio))" class="px-2.5 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 text-[11px] font-bold">
                                    Cambiar Hora
                                </button>
                            @endif
                            @if($payloadRepo)
                                <button type="button" @click="abrirModalReposicion(@js($payloadRepo))" class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold">
                                    Repos. Bs.20
                                </button>
                            @endif
                            <button type="button" @click="abrirModalRetiro(@js($payloadRetiro))" class="ml-auto px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 text-[11px] font-bold">
                                Retirar
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-xs text-slate-400">Este cliente todavía no registra inscripciones.</div>
        @endforelse
    </div>

    <!-- VISTA ESCRITORIO (md+): Tabla Completa -->
    <div class="hidden md:block overflow-x-auto lg:overflow-visible">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-2.5">Comprobante / Fecha</th>
                    <th class="px-4 py-2.5">Disciplina & Paquete</th>
                    <th class="px-4 py-2.5">Horario & Docente</th>
                    <th class="px-4 py-2.5">Vigencia</th>
                    <th class="px-4 py-2.5 text-right">Importe</th>
                    <th class="px-4 py-2.5 text-center">Estado</th>
                    <th class="px-4 py-2.5 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($inscripciones as $ins)
                    @php
                        $comp = $ins->pago?->comprobante;
                        $esAnulada = $ins->estado === 'ANULADA' || ($comp?->estaAnulado() ?? false);
                        $esVencida = !$esAnulada && $ins->estado === 'ACTIVA' && $ins->fecha_fin && $ins->fecha_fin->toDateString() < $hoyStr;
                        $estadoReal = $esAnulada ? 'ANULADA' : ($esVencida ? 'VENCIDA' : $ins->estado);
                        $esVigente = !$esAnulada && !$esVencida && $ins->estado === 'ACTIVA';
                        $diasRestantes = $ins->fecha_fin ? (int) $hoyCarbon->diffInDays($ins->fecha_fin->copy()->startOfDay(), false) : null;
                        $reimpresiones = (int) ($ins->tarjeta?->reimpresiones_count ?? 0);

                        $otrosActivos = $comp && !$comp->estaAnulado()
                            ? $comp->detalles
                                ->filter(fn($d) => $d->inscripcion_id !== $ins->id && $d->inscripcion && $d->inscripcion->estado !== 'ANULADA')
                                ->map(fn($d) => [
                                    'id'         => $d->inscripcion_id,
                                    'alumno'     => $d->inscripcion?->persona?->nombre_completo ?? 'ALUMNO',
                                    'disciplina' => $d->inscripcion?->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                                    'importe'    => (float) $d->importe_final,
                                ])->values()->all()
                            : [];

                        $yaCambioHorario = $ins->reprogramaciones->contains(fn($r) => $r->tipo_reprogramacion === 'CAMBIO_HORARIO_DOCENTE');

                        $payloadCambio = [
                            'tarjetaId'      => $ins->tarjeta?->id,
                            'horarioActualId'=> $ins->horario_curso_id,
                            'disciplinaId'   => $ins->horarioCurso?->disciplina_id,
                            'disciplina'     => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                            'horarioActual'  => substr($ins->horarioCurso?->hora_inicio ?? '00:00', 0, 5) . ' - ' . substr($ins->horarioCurso?->hora_fin ?? '00:00', 0, 5),
                            'diasActual'     => $ins->horarioCurso?->dias_resumen ?? '',
                            'profesorActual' => $ins->horarioCurso?->nombre_instructores ?: 'Sin asignar',
                        ];

                        $payloadRetiro = [
                            'url'             => route('cajas.inscripciones.anular', $ins->id),
                            'disciplina'      => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                            'modalidad'       => $ins->tarifa?->modalidad?->nombre ?? 'Regular',
                            'facturaOriginal' => $comp?->numero_factura ?? 'S/N',
                            'importePagado'   => (float) ($ins->pago?->importe_final ?? 0),
                            'clasesTotales'   => max(1, (int) ($ins->tarjeta?->asistencias_permitidas ?? $ins->tarifa?->modalidad?->cantidad_clases ?? 12)),
                            'clasesAsistidas' => (int) ($ins->tarjeta?->asistencias_utilizadas ?? 0),
                            'otrosActivos'    => $otrosActivos,
                        ];
                    @endphp
                    <tr class="{{ $esAnulada ? 'bg-rose-50/40 dark:bg-rose-950/10 opacity-70' : 'hover:bg-slate-50/80 dark:hover:bg-slate-800/40' }}">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="font-mono font-bold {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                {{ $comp?->numero_factura ?? $ins->codigo_inscripcion }}
                            </span>
                            <span class="block text-[10px] text-slate-400">
                                {{ $ins->fecha_inscripcion ? $ins->fecha_inscripcion->format('d/m/Y') : ($ins->created_at?->format('d/m/Y') ?? '-') }}
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-slate-900 dark:text-white">
                                    {{ $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO COE' }}
                                </span>
                                @if($reimpresiones > 0)
                                    <span class="px-1.5 py-0.2 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[9px] font-black" title="Reposiciones de tarjeta cobradas">
                                        Reimp. ×{{ $reimpresiones }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-[10px] text-slate-500">
                                {{ $ins->tarifa?->modalidad?->nombre ?? $ins->horarioCurso?->nivel?->nombre ?? 'Regular' }}
                            </span>
                        </td>

                        <td class="px-4 py-3">
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-200 block">
                                {{ substr($ins->horarioCurso?->hora_inicio ?? '00:00', 0, 5) }} - {{ substr($ins->horarioCurso?->hora_fin ?? '00:00', 0, 5) }}
                                <span class="font-sans font-normal text-[10px] text-slate-400">({{ $ins->horarioCurso?->dias_resumen }})</span>
                            </span>
                            <span class="text-[10px] text-slate-500">
                                {{ $ins->horarioCurso?->nombre_instructores ?: 'Sin asignar' }}
                            </span>
                        </td>

                        <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
                            <span>{{ $ins->fecha_inicio?->format('d/m/Y') ?? '-' }} → {{ $ins->fecha_fin?->format('d/m/Y') ?? '-' }}</span>
                            @if($esVigente && $diasRestantes !== null)
                                <span class="block font-sans text-[10px] font-bold {{ $diasRestantes <= 3 ? 'text-amber-600' : 'text-emerald-600' }}">
                                    {{ $diasRestantes === 0 ? 'Vence hoy' : "Quedan {$diasRestantes} día(s)" }}
                                </span>
                            @elseif($esVencida && $diasRestantes !== null)
                                <span class="block font-sans text-[10px] font-bold text-amber-700">
                                    Venció hace {{ abs($diasRestantes) }} día(s)
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <span class="font-mono font-black {{ $esAnulada ? 'line-through text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                Bs. {{ number_format((float) ($ins->pago?->importe_final ?? 0), 2) }}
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
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $eClass }}">
                                {{ $estadoReal }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if(!$esAnulada)
                                <div class="inline-flex items-center justify-end gap-1.5" x-data="{ menuAbierto: false }">
                                    @if($ins->tarjeta)
                                        <a href="{{ route('cajas.tarjeta', $ins->tarjeta->id) }}"
                                           target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white transition-colors">
                                            Tarjeta
                                        </a>
                                    @endif

                                    @if($esVencida)
                                        <a href="{{ route('cajas.ventanilla', ['persona_id' => $alumno->id, 'disciplina_id' => $ins->horarioCurso?->disciplina_id]) }}"
                                           class="px-2.5 py-1.5 rounded-lg text-[11px] font-black bg-[#FF0066] hover:bg-[#E6005C] text-white transition-colors">
                                            Renovar →
                                        </a>
                                    @elseif($esVigente)
                                        @if($ins->tarjeta && !$yaCambioHorario)
                                            <button
                                                type="button"
                                                @click="abrirModalCambioHorario(@js($payloadCambio))"
                                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800 transition-colors"
                                                title="Cambio rápido de horario y docente (máximo 1 vez, sujeto a cupo)"
                                            >
                                                Cambiar Hora
                                            </button>
                                        @elseif($ins->tarjeta)
                                            <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700" title="Esta tarjeta ya utilizó su único cambio de horario y docente">
                                                Hora cambiada
                                            </span>
                                        @endif

                                        <!-- Menú compacto para acciones secundarias (Reposición Bs. 20 / Retiro) -->
                                        <div class="relative">
                                            <button
                                                type="button"
                                                @click="menuAbierto = !menuAbierto"
                                                class="px-2 py-1.5 rounded-lg text-[11px] font-black border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                                title="Más acciones (Reposición Bs. 20 / Retiro)"
                                            >
                                                ⋯
                                            </button>

                                            <div
                                                x-show="menuAbierto"
                                                x-cloak
                                                @click.away="menuAbierto = false"
                                                class="absolute right-0 mt-1 w-48 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1 z-30 text-left"
                                            >
                                                @if($ins->tarjeta)
                                                    @php
                                                        $payloadRepo = [
                                                            'url'           => route('cajas.tarjetas.reponer', $ins->tarjeta->id),
                                                            'disciplina'    => $ins->horarioCurso?->disciplina?->nombre ?? 'CURSO',
                                                            'codigoTarjeta' => $ins->tarjeta->codigo_tarjeta,
                                                        ];
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="menuAbierto = false; abrirModalReposicion(@js($payloadRepo))"
                                                        class="w-full px-3 py-2 text-[11px] font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 flex items-center justify-between"
                                                    >
                                                        <span>Reposición Tarjeta</span>
                                                        <span class="font-mono text-[10px]">Bs. 20</span>
                                                    </button>
                                                @endif

                                                <button
                                                    type="button"
                                                    @click="menuAbierto = false; abrirModalRetiro(@js($payloadRetiro))"
                                                    class="w-full px-3 py-2 text-[11px] font-bold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 border-t border-slate-100 dark:border-slate-800"
                                                >
                                                    Retirar / Baja (Devolución)
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-[10px] text-slate-400">Anulada</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                            Este cliente todavía no registra inscripciones.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
