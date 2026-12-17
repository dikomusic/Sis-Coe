<!-- Átomo: Notificación Toast reactiva no bloqueante (reemplaza alert() nativo) -->
<div
    x-show="toast.visible"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-2"
    x-cloak
    class="fixed top-4 right-4 z-[60] max-w-sm w-[calc(100vw-2rem)] rounded-xl border px-4 py-3 shadow-xl flex items-start gap-2.5 text-xs font-bold"
    :class="{
        'bg-rose-50 dark:bg-rose-950 border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200': toast.tipo === 'error',
        'bg-amber-50 dark:bg-amber-950 border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200': toast.tipo === 'warning',
        'bg-emerald-50 dark:bg-emerald-950 border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200': toast.tipo === 'success'
    }"
    role="alert"
>
    <span class="shrink-0 mt-0.5 text-sm leading-none" x-text="toast.tipo === 'success' ? '✓' : '⚠'"></span>
    <span class="flex-1 leading-snug" x-text="toast.mensaje"></span>
    <button type="button" @click="toast.visible = false" class="shrink-0 opacity-60 hover:opacity-100 font-black">✕</button>
</div>
