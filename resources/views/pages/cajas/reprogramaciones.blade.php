@extends('templates.erp-layout', ['title' => 'Reprogramaciones'])

@section('content')
<div class="max-w-7xl mx-auto space-y-4" x-data="reprogramacionesApp(window.__REPROGRAMACIONES_CFG__)">
    <!-- Cabecera Compacta -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
        <div>
            <h2 class="text-lg font-black text-slate-900 dark:text-white tracking-tight">Reprogramaciones de Tarjetas</h2>
            <p class="text-[11px] text-slate-500">Extensión de vigencia (con Hoja de Ruta y evidencia de Gerencia) o cambio directo de titular/horario en Cajas (0 asistencias).</p>
        </div>
        <a href="{{ route('cajas.ventanilla') }}" class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            Ir a Ventanilla
        </a>
    </div>

    <!-- Organismo: Formulario de Reprogramación -->
    @include('organisms.cajas.reprogramacion-form')

    <!-- Historial de Reprogramaciones Autorizadas -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                Historial de Reprogramaciones Autorizadas
            </h3>
            <span class="text-[11px] text-slate-400 font-bold">{{ $reprogramaciones->total() }} registro(s)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-2.5">Fecha / Hoja Ruta</th>
                        <th class="px-4 py-2.5">Tipo / Cambio Realizado</th>
                        <th class="px-4 py-2.5">Vigencia</th>
                        <th class="px-4 py-2.5">Motivo & Autorización</th>
                        <th class="px-4 py-2.5 text-right">Respaldo / Tarjeta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($reprogramaciones as $rep)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 whitespace-nowrap font-mono">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ $rep->hoja_ruta ?? 'S/HR' }}</span>
                                <span class="text-[10px] text-slate-400">{{ $rep->created_at?->format('d/m/Y H:i') }}</span>
                            </td>

                            <td class="px-4 py-3">
                                @if($rep->tipo_reprogramacion === 'CAMBIO_TITULAR_HORARIO')
                                    <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[9px] font-black uppercase">Cambio Titular/Horario</span>
                                    <p class="font-bold text-slate-800 dark:text-white mt-0.5">
                                        {{ $rep->personaAnterior?->nombre_completo ?? '-' }} → {{ $rep->personaNueva?->nombre_completo ?? $rep->inscripcion?->persona?->nombre_completo }}
                                    </p>
                                    <p class="text-[10px] text-slate-500">
                                        {{ $rep->horarioNuevo?->disciplina?->nombre ?? $rep->inscripcion?->horarioCurso?->disciplina?->nombre }}
                                        ({{ substr($rep->horarioNuevo?->hora_inicio ?? '', 0, 5) }} - {{ substr($rep->horarioNuevo?->hora_fin ?? '', 0, 5) }})
                                    </p>
                                @elseif($rep->tipo_reprogramacion === 'CAMBIO_HORARIO_DOCENTE')
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-black uppercase">Cambio Docente/Hora (Único)</span>
                                    <p class="font-bold text-slate-800 dark:text-white mt-0.5">
                                        {{ $rep->inscripcion?->persona?->nombre_completo ?? 'N/A' }}
                                    </p>
                                    <p class="text-[10px] text-slate-500">
                                        {{ substr($rep->horarioAnterior?->hora_inicio ?? '', 0, 5) }} ({{ $rep->horarioAnterior?->nombre_instructores ?: '-' }})
                                        → {{ substr($rep->horarioNuevo?->hora_inicio ?? '', 0, 5) }} ({{ $rep->horarioNuevo?->nombre_instructores ?: '-' }})
                                    </p>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Extensión Fecha</span>
                                    <p class="font-bold text-slate-800 dark:text-white mt-0.5">
                                        {{ $rep->inscripcion?->persona?->nombre_completo ?? 'N/A' }}
                                    </p>
                                    <p class="text-[10px] text-slate-500">{{ $rep->inscripcion?->horarioCurso?->disciplina?->nombre ?? 'Curso' }}</p>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap font-mono">
                                <span class="text-rose-600 line-through block text-[11px]">{{ $rep->fecha_anterior_vencimiento?->format('d/m/Y') ?? '-' }}</span>
                                <span class="text-emerald-600 font-black">{{ $rep->nueva_fecha_vencimiento?->format('d/m/Y') ?? '-' }}</span>
                            </td>

                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800 dark:text-slate-200">{{ $rep->motivo }}</p>
                                <span class="text-[10px] text-slate-400">
                                    Autorizó: <strong>{{ $rep->autorizado_por }}</strong> · Reg: {{ $rep->usuario?->name ?? 'Sistema' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($rep->evidencia_archivo)
                                        <a href="{{ asset('storage/' . $rep->evidencia_archivo) }}" target="_blank"
                                           class="px-2.5 py-1 rounded-md border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 text-[11px] font-bold">
                                            Evidencia
                                        </a>
                                    @endif
                                    @if($rep->inscripcion?->tarjeta)
                                        <a href="{{ route('cajas.tarjeta', $rep->inscripcion->tarjeta->id) }}" target="_blank"
                                           class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold">
                                            Tarjeta
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                No se registran reprogramaciones hasta el momento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reprogramaciones->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $reprogramaciones->links() }}
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    window.__REPROGRAMACIONES_CFG__ = {
        buscarTarjetasUrl: @js(route('cajas.api.reprogramaciones.tarjetas')),
        buscarPersonaUrl: @js(route('cajas.api.buscarPersona')),
        hoy: @js(date('Y-m-d')),
    };
</script>
<script src="{{ asset('js/cajas/reprogramaciones.js') }}"></script>
@endpush
@endsection
