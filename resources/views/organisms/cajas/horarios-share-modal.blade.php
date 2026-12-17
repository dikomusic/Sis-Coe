<!-- Organismo: Modal Generador de Afiche PNG de Horarios y Cupos para WhatsApp -->
<div
    x-show="modalCompartir"
    x-cloak
    @keydown.escape.window="modalCompartir = false"
    class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
>
    <div
        @click.away="modalCompartir = false"
        class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-5xl max-h-[92vh] flex flex-col overflow-hidden"
    >
        <!-- Cabecera compacta -->
        <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <h3 class="text-sm font-black text-slate-900 dark:text-white">
                Compartir Horario y Cupos (Imagen PNG)
            </h3>
            <button type="button" @click="modalCompartir = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold leading-none">&times;</button>
        </div>

        <!-- Cuerpo 2 columnas (Controles | Vista Previa PNG en vivo) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 flex-1 overflow-y-auto">
            <!-- Panel de Controles (5 cols) -->
            <div class="lg:col-span-5 p-4 sm:p-5 border-b lg:border-b-0 lg:border-r border-slate-200 dark:border-slate-800 space-y-4">
                <!-- Disciplina -->
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Disciplina</label>
                    <select
                        x-model="shareCfg.disciplina"
                        @change="actualizarPreviewShare()"
                        class="w-full px-3 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white"
                    >
                        <option value="PISCINA_COMPLETA">PISCINA COMPLETA (Natación + Niños + Libre)</option>
                        <template x-for="disc in disciplinasParaCompartir" :key="'sh-' + disc">
                            <option :value="disc" x-text="disc"></option>
                        </template>
                    </select>
                </div>

                <!-- Título del Afiche (Horario Normal / Vacacional + editable) -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500">Título del Afiche</label>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="shareCfg.titulo = 'HORARIO NORMAL'; actualizarPreviewShare()"
                                class="px-2 py-0.5 rounded text-[10px] font-bold border transition-colors"
                                :class="shareCfg.titulo === 'HORARIO NORMAL' ? 'bg-slate-900 text-white border-slate-900 dark:bg-white dark:text-slate-900' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                            >
                                Normal
                            </button>
                            <button
                                type="button"
                                @click="shareCfg.titulo = 'HORARIO VACACIONAL'; actualizarPreviewShare()"
                                class="px-2 py-0.5 rounded text-[10px] font-bold border transition-colors"
                                :class="shareCfg.titulo === 'HORARIO VACACIONAL' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                            >
                                Vacacional
                            </button>
                        </div>
                    </div>
                    <input
                        type="text"
                        x-model="shareCfg.titulo"
                        @input="actualizarPreviewShare()"
                        placeholder="Ej. HORARIO NORMAL o HORARIO VACACIONAL"
                        class="w-full px-3 py-2 rounded-lg text-xs font-bold uppercase border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white"
                    >
                </div>

                <!-- Opciones visibles en la imagen -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" x-model="shareCfg.mostrarCupos" @change="actualizarPreviewShare()" class="rounded border-slate-300 text-[#FF0066]">
                        <span>Cupos / Agotado</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" x-model="shareCfg.mostrarProfesor" @change="actualizarPreviewShare()" class="rounded border-slate-300 text-[#FF0066]">
                        <span>Docente</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" x-model="shareCfg.mostrarTarifas" @change="actualizarPreviewShare()" class="rounded border-slate-300 text-[#FF0066]">
                        <span>Tarifas oficiales</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" x-model="shareCfg.ocultarAgotados" @change="actualizarPreviewShare()" class="rounded border-slate-300 text-[#FF0066]">
                        <span>Ocultar agotados</span>
                    </label>
                </div>

                <!-- Número de WhatsApp del cliente (Opcional) -->
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">WhatsApp del cliente (Opcional)</label>
                    <div class="flex items-center">
                        <span class="px-2.5 py-2 rounded-l-lg border border-r-0 border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-mono font-bold text-slate-600 dark:text-slate-300">+591</span>
                        <input
                            type="tel"
                            x-model="shareCfg.telefono"
                            placeholder="Ej. 70012345"
                            class="w-full px-3 py-2 rounded-r-lg text-xs font-mono font-bold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white"
                        >
                    </div>
                </div>

                <!-- Feedback inline (cero alert()) -->
                <div
                    x-show="shareFeedback"
                    x-cloak
                    class="px-3 py-2 rounded-lg text-[11px] font-bold border"
                    :class="shareFeedbackTipo === 'error'
                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                        : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
                    x-text="shareFeedback"
                ></div>

                <!-- Botones de Acción -->
                <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        @click="enviarPorWhatsapp()"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-black bg-[#25D366] hover:bg-[#1FB857] text-white shadow-sm transition-colors flex items-center justify-center gap-2"
                    >
                        <span>Copiar Imagen y Abrir WhatsApp</span>
                    </button>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="copiarImagenPng()"
                            class="py-2 px-3 rounded-lg text-xs font-bold bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white transition-colors"
                        >
                            Solo Copiar PNG
                        </button>
                        <button
                            type="button"
                            @click="descargarImagenPng()"
                            class="py-2 px-3 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Descargar PNG
                        </button>
                    </div>
                </div>
            </div>

            <!-- Vista Previa HD en Vivo (7 cols) -->
            <div class="lg:col-span-7 p-4 bg-slate-100 dark:bg-slate-950/70 flex flex-col items-center justify-start overflow-y-auto">
                <div class="w-full max-w-[680px] rounded-xl overflow-hidden shadow-lg border border-slate-200 dark:border-slate-800 bg-white">
                    <canvas x-ref="canvasHorarioShare" class="block w-full h-auto"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
