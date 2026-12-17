<tr 
    @click="horario.cupos_disponibles > 0 && toggleAsignacionHorario(horario)"
    class="transition-colors select-none"
    :class="horario.cupos_disponibles <= 0
        ? 'opacity-50 cursor-not-allowed bg-slate-50/50 dark:bg-slate-900/50'
        : (estaHorarioAsignadoADestino(horario.id)
            ? 'bg-slate-900/[0.06] dark:bg-white/[0.08] cursor-pointer'
            : 'hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer')"
>
    <!-- Checkbox visual de selección (permite 1 o varias horas seguidas) -->
    <td class="px-3 py-2 w-8 text-center">
        <span 
            class="inline-flex h-4 w-4 items-center justify-center rounded border text-[10px] font-black transition-colors"
            :class="estaHorarioAsignadoADestino(horario.id)
                ? 'bg-slate-900 border-slate-900 text-white dark:bg-white dark:border-white dark:text-slate-900'
                : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900'"
            x-text="estaHorarioAsignadoADestino(horario.id) ? '✓' : ''"
        ></span>
    </td>

    <!-- Hora -->
    <td class="px-2.5 py-2 font-mono text-xs font-black text-slate-900 dark:text-white whitespace-nowrap" x-text="horario.rango_horario"></td>

    <!-- Días / Nivel -->
    <td class="px-2.5 py-2 whitespace-nowrap">
        <span 
            class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase"
            :class="horario.es_fin_de_semana 
                ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800'
                : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'"
            x-text="horario.dias"
        ></span>
    </td>

    <!-- Disciplina -->
    <td class="px-2.5 py-2 text-xs font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap" x-text="horario.disciplina_nombre"></td>

    <!-- Profesor(es) -->
    <td class="px-2.5 py-2 text-xs font-medium text-slate-600 dark:text-slate-300 truncate max-w-[200px]" x-text="horario.instructor" :title="horario.instructor"></td>

    <!-- Cupos disponibles -->
    <td class="px-3 py-2 text-right whitespace-nowrap">
        @include('atoms.cupo-badge')
    </td>
</tr>
