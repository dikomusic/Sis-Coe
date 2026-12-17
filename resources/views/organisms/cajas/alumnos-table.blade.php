<!-- Organismo Multipantalla: Directorio de Alumnos — Tabla Desktop + Tarjetas Táctiles Móvil -->
@php $hoy = now()->toDateString(); @endphp

<div class="space-y-3">
    <!-- VISTA MÓVIL (< md): Tarjetas Táctiles sin Scroll Horizontal -->
    <div class="md:hidden space-y-2.5">
        @forelse($alumnos as $al)
            @php
                $activosCount = (int) ($al->cursos_activos_count ?? 0);
                $vigentesCount = (int) ($al->inscripciones_count ?? 0);
                $anuladosCount = (int) ($al->cursos_anulados_count ?? 0);
                $estadoAlumno = $activosCount > 0 ? 'ACTIVO' : ($vigentesCount > 0 ? 'VENCIDO' : 'ANULADO');
                $estadoClass = $activosCount > 0
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : ($vigentesCount > 0 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');
                $discActivas = $al->inscripciones
                    ->filter(fn($i) => $i->estado === 'ACTIVA' && (!$i->fecha_fin || $i->fecha_fin->toDateString() >= $hoy))
                    ->map(fn($i) => $i->horarioCurso?->disciplina?->nombre)
                    ->filter()->unique()->values();
                $ultimaIns = $al->inscripciones->first();
                $tipoPersona = strtoupper((string) ($al->tipo_persona ?? 'PARTICULAR'));
                $payloadEditar = [
                    'id'           => $al->id,
                    'nombres'      => $al->nombres ?? '',
                    'paterno'      => $al->paterno ?? '',
                    'materno'      => $al->materno ?? '',
                    'ci'           => $al->ci ?? '',
                    'telf_cel'     => $al->telf_cel ?? '',
                    'direccion'    => $al->direccion ?? '',
                    'esParticular' => $tipoPersona === 'PARTICULAR',
                    'url'          => route('cajas.alumnos.update', $al->id),
                ];
            @endphp
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3.5 shadow-xs space-y-2.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('cajas.alumnos.detalle', $al->id) }}" class="font-black text-slate-900 dark:text-white hover:text-[#FF0066] block truncate">
                            {{ $al->nombre_completo }}
                        </a>
                        <p class="text-[11px] text-slate-500 font-mono mt-0.5">
                            CI: {{ $al->ci_completo }} @if($al->telf_cel) · {{ $al->telf_cel }} @endif
                        </p>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded text-[9px] font-black uppercase border {{ $estadoClass }}">
                        {{ $estadoAlumno }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase {{ $tipoPersona === 'SOCIO' ? 'bg-blue-100 text-blue-800' : ($tipoPersona === 'BENEFICIARIO' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $tipoPersona }}
                    </span>
                    @if($discActivas->isNotEmpty())
                        @foreach($discActivas as $d)
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-200">{{ $d }}</span>
                        @endforeach
                    @elseif($ultimaIns)
                        <span class="text-[10px] text-slate-500">Últ: {{ $ultimaIns->horarioCurso?->disciplina?->nombre ?? 'Curso' }} ({{ $ultimaIns->fecha_fin?->format('d/m/Y') ?? '-' }})</span>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('cajas.alumnos.detalle', $al->id) }}" class="flex-1 text-center py-1.5 rounded-lg text-[11px] font-bold bg-slate-900 text-white">
                        Expediente
                    </a>
                    <button type="button" @click="abrirModalEditar(@js($payloadEditar))" class="px-3 py-1.5 rounded-lg text-[11px] font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200">
                        Editar
                    </button>
                    <a href="{{ route('cajas.ventanilla', ['persona_id' => $al->id]) }}" class="px-3 py-1.5 rounded-lg text-[11px] font-black bg-[#FF0066] text-white">
                        + Cobrar
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-xs text-slate-400">
                No se encontraron alumnos con los filtros seleccionados.
            </div>
        @endforelse
    </div>

    <!-- VISTA ESCRITORIO (md+): Tabla Compacta de Alta Densidad -->
    <div class="hidden md:block rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-[10px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Alumno / CI / Contacto</th>
                        <th class="px-4 py-3">Categoría</th>
                        <th class="px-4 py-3 text-center">Estado</th>
                        <th class="px-4 py-3">Disciplinas Activas / Última</th>
                        <th class="px-4 py-3 text-center">Historial</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($alumnos as $al)
                        @php
                            $activosCount = (int) ($al->cursos_activos_count ?? 0);
                            $vigentesCount = (int) ($al->inscripciones_count ?? 0);
                            $anuladosCount = (int) ($al->cursos_anulados_count ?? 0);

                            if ($activosCount > 0) {
                                $estadoAlumno = 'ACTIVO';
                                $estadoClass = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300';
                            } elseif ($vigentesCount > 0) {
                                $estadoAlumno = 'VENCIDO';
                                $estadoClass = 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300';
                            } else {
                                $estadoAlumno = 'ANULADO';
                                $estadoClass = 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300';
                            }

                            $discActivas = $al->inscripciones
                                ->filter(fn($i) => $i->estado === 'ACTIVA' && (!$i->fecha_fin || $i->fecha_fin->toDateString() >= $hoy))
                                ->map(fn($i) => $i->horarioCurso?->disciplina?->nombre)
                                ->filter()->unique()->values();

                            $ultimaIns = $al->inscripciones->first();
                            $tipoPersona = strtoupper((string) ($al->tipo_persona ?? 'PARTICULAR'));
                            $payloadEditar = [
                                'id'           => $al->id,
                                'nombres'      => $al->nombres ?? '',
                                'paterno'      => $al->paterno ?? '',
                                'materno'      => $al->materno ?? '',
                                'ci'           => $al->ci ?? '',
                                'telf_cel'     => $al->telf_cel ?? '',
                                'direccion'    => $al->direccion ?? '',
                                'esParticular' => $tipoPersona === 'PARTICULAR',
                                'url'          => route('cajas.alumnos.update', $al->id),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('cajas.alumnos.detalle', $al->id) }}" class="font-bold text-slate-900 dark:text-white hover:text-[#FF0066] hover:underline block">
                                    {{ $al->nombre_completo }}
                                </a>
                                <span class="text-[11px] text-slate-500 font-mono">
                                    CI: {{ $al->ci_completo }}
                                    @if($al->telf_cel)
                                        · Cel: {{ $al->telf_cel }}
                                    @endif
                                </span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase
                                    {{ $tipoPersona === 'SOCIO' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' : '' }}
                                    {{ $tipoPersona === 'BENEFICIARIO' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : '' }}
                                    {{ $tipoPersona === 'PARTICULAR' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : '' }}">
                                    {{ $tipoPersona }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase border {{ $estadoClass }}">
                                    {{ $estadoAlumno }}
                                </span>
                                @if($activosCount > 0)
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $activosCount }} curso(s)</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                @if($discActivas->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($discActivas as $d)
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                                                {{ $d }}
                                            </span>
                                        @endforeach
                                    </div>
                                @elseif($ultimaIns)
                                    <span class="text-[11px] text-slate-500">
                                        Últ: {{ $ultimaIns->horarioCurso?->disciplina?->nombre ?? 'Curso' }}
                                        ({{ $ultimaIns->fecha_fin?->format('d/m/Y') ?? '-' }})
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $vigentesCount }}</span>
                                <span class="text-[10px] text-slate-400">vig.</span>
                                @if($anuladosCount > 0)
                                    <span class="block text-[10px] font-bold text-rose-600">{{ $anuladosCount }} baja(s)</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('cajas.alumnos.detalle', $al->id) }}"
                                       class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white transition-colors">
                                        Expediente
                                    </a>
                                    <button
                                        type="button"
                                        @click="abrirModalEditar(@js($payloadEditar))"
                                        class="px-2.5 py-1 rounded-md text-[11px] font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                    >
                                        Editar
                                    </button>
                                    <a href="{{ route('cajas.ventanilla', ['persona_id' => $al->id]) }}"
                                       class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-[#FF0066]/10 text-[#FF0066] hover:bg-[#FF0066] hover:text-white transition-colors">
                                        + Cobrar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                No se encontraron alumnos con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($alumnos->hasPages())
        <div class="px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            {{ $alumnos->links() }}
        </div>
    @endif
</div>
