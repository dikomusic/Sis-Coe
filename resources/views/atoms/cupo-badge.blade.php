<span 
    class="inline-flex items-center justify-center min-w-[2.2rem] px-1.5 py-0.5 text-[10px] font-mono font-bold rounded border"
    :class="horario.dias === 'HORARIO LIBRE'
        ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800'
        : (horario.cupos_disponibles > 4 
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' 
            : (horario.cupos_disponibles > 0 
                ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800' 
                : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'))"
    x-text="horario.dias === 'HORARIO LIBRE' ? 'LIBRE' : (horario.cupos_disponibles > 0 ? horario.cupos_disponibles : 'LLENO')"
    :title="horario.dias === 'HORARIO LIBRE' ? 'Acceso libre sin límite de carril' : (horario.cupos_disponibles + ' cupos disponibles de ' + horario.cupo_maximo)"
></span>
