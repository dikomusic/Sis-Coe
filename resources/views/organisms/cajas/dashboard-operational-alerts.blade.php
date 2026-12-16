<div class="space-y-4">
    <!-- Bloque A: Alertas de Cupos Críticos / Llenos (excluyendo Acceso Libre) -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                    Alertas de Cupos
                </h3>
                <p class="text-[10px] text-slate-400">Turnos llenos o con 3 cupos o menos ({{ $totalTurnosControlados }} activos)</p>
            </div>
            <a href="{{ route('cajas.horarios') }}" class="text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-[#FF0066]">
                Ver cupos →
            </a>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($turnosCriticos as $t)
                <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-black text-slate-900 dark:text-white">{{ $t['rango_horario'] }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-300 truncate">
                                {{ $t['disciplina'] }}
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-500 truncate mt-0.5">
                            {{ $t['dias'] }} · {{ $t['instructor'] }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $t['estado_cupo'] === 'AGOTADO' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                            {{ $t['disponibles'] <= 0 ? 'LLENO' : $t['disponibles'] . ' libres' }}
                        </span>
                        <span class="block text-[10px] font-mono text-slate-400 mt-0.5">{{ $t['ocupados'] }}/{{ $t['capacidad'] }}</span>
                    </div>
                </div>
            @empty
                <div class="px-4 py-5 text-center text-xs text-slate-500">
                    <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 font-bold text-[10px] mb-1">
                        Sin alertas
                    </span>
                    <p class="text-[11px] text-slate-400">Todos los turnos activos tienen más de 3 cupos disponibles.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Bloque B: Tarjetas Activas por Vencer (próximos 3 días) -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                    Por Vencer (Próx. 3 Días)
                </h3>
                <p class="text-[10px] text-slate-400">Alumnos listos para ofrecer renovación</p>
            </div>
            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300">
                {{ $tarjetasPorVencer->count() }}
            </span>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($tarjetasPorVencer as $ins)
                @php
                    $diasRest = now()->startOfDay()->diffInDays($ins->fecha_fin->startOfDay(), false);
                @endphp
                <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 dark:text-white truncate">
                            {{ $ins->persona?->nombre_completo ?? 'Alumno' }}
                        </p>
                        <p class="text-[10px] text-slate-500 truncate">
                            {{ $ins->horarioCurso?->disciplina?->nombre ?? 'Curso' }} ·
                            <span class="font-bold {{ $diasRest <= 0 ? 'text-rose-600' : 'text-amber-700 dark:text-amber-400' }}">
                                {{ $diasRest <= 0 ? 'Vence hoy' : 'Vence en ' . $diasRest . ' día(s)' }}
                            </span>
                            ({{ $ins->fecha_fin?->format('d/m') }})
                        </p>
                    </div>
                    @if($ins->persona)
                        <a href="{{ route('cajas.ventanilla', ['persona_id' => $ins->persona->id]) }}"
                           class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white font-bold text-[10px] shrink-0">
                            Renovar
                        </a>
                    @endif
                </div>
            @empty
                <div class="px-4 py-5 text-center text-[11px] text-slate-400">
                    No hay tarjetas por vencer en los próximos 3 días.
                </div>
            @endforelse
        </div>
    </div>
</div>
