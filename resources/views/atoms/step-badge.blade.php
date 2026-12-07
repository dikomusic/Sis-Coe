@props([
    'number' => 1,
    'active' => true,
])

<span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-xs font-black shrink-0 {{ $active ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900' : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
    {{ $number }}
</span>
