@props([
    'tone' => 'neutral', // neutral, info, success, warning, danger
])

@php
    $tones = [
        'neutral' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        'info'    => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800',
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
        'warning' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
        'danger'  => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded border ' . ($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
