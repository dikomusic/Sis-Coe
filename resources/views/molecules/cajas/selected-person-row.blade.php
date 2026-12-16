<tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
    <!-- Índice -->
    <td class="px-3 py-2 font-mono text-xs font-bold text-slate-400 w-8" x-text="idx + 1"></td>

    <!-- Nombre y Grado -->
    <td class="px-3 py-2">
        <div class="font-bold text-xs text-slate-900 dark:text-white leading-tight" x-text="p.nombre_completo"></div>
        <template x-if="p.grado">
            <div class="text-[10px] text-slate-500" x-text="p.grado"></div>
        </template>
    </td>

    <!-- CI -->
    <td class="px-3 py-2 font-mono text-xs font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap" x-text="p.ci"></td>

    <!-- Categoría -->
    <td class="px-3 py-2 whitespace-nowrap">
        <span 
            class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold uppercase rounded border"
            :class="{
                'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800': p.tipo_persona === 'SOCIO',
                'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800': p.tipo_persona === 'BENEFICIARIO',
                'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800': p.tipo_persona === 'PARTICULAR'
            }"
            x-text="p.tipo_persona"
        ></span>
    </td>

    <!-- Estado Tarjeta (Vigente = Gratis / Inactivo = Cobra) -->
    <td class="px-3 py-2 whitespace-nowrap">
        <div class="flex items-center gap-1.5">
            <span 
                class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold uppercase rounded border"
                :class="p.esta_activo 
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' 
                    : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'"
                x-text="p.esta_activo ? 'Vigente (Bs. 0)' : 'Inactivo (Cobra)'"
            ></span>

            <template x-if="p.esta_activo && p.tarjeta_url">
                <a 
                    :href="p.tarjeta_url" 
                    target="_blank" 
                    class="text-[10px] font-bold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white underline"
                    title="Reimprimir tarjeta física vigente por pérdida"
                >
                    Reimprimir
                </a>
            </template>
        </div>
    </td>

    <!-- Acciones: Editar ahí mismo / Quitar fila -->
    <td class="px-3 py-2 text-right whitespace-nowrap">
        <div class="inline-flex items-center justify-end gap-1">
            <button 
                type="button" 
                @click="abrirEdicionCliente(idx)"
                class="px-2 py-0.5 rounded text-[10px] font-bold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                title="Corregir nombre, CI o celular ahí mismo"
            >
                Editar
            </button>
            <button 
                type="button" 
                @click="quitarPersonaSeleccionada(idx)"
                class="px-2 py-0.5 rounded text-xs font-bold text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                title="Quitar de la lista"
            >
                ✕
            </button>
        </div>
    </td>
</tr>
