@props(['label', 'value', 'detail', 'color' => 'pink', 'suffix' => ''])

@php
    $colors = [
        'pink' => 'bg-[#fde8f1] text-[#e30262]',
        'gold' => 'bg-[#fff3b3] text-[#8a6d00]',
        'dark' => 'bg-[#19191e] text-white',
        'gray' => 'bg-[#eeeef0] text-[#55555e]',
    ];
    $iconClass = $colors[$color] ?? $colors['pink'];
@endphp

<x-guardia::card class="p-5">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-xs font-medium text-[#6c6c75]">{{ $label }}</p>
            <p class="mt-2 text-[32px] font-bold leading-none text-[#26262b]">
                {{ $value }}{{ $suffix }}
            </p>
            <p class="mt-2 text-[11px] text-[#8c8c94]">{{ $detail }}</p>
        </div>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl [&>svg]:h-5 [&>svg]:w-5 {{ $iconClass }}">
            {{ $slot }}
        </span>
    </div>
</x-guardia::card>
