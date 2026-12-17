@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-[#eeeef0] text-[#55555e]',
        'pink' => 'bg-[#fde8f1] text-[#b5014d]',
        'gold' => 'bg-[#fff5c5] text-[#765e00]',
        'green' => 'bg-emerald-100 text-emerald-700',
        'red' => 'bg-red-100 text-red-700',
    ];
    $cls = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {$cls}"]) }}>
    {{ $slot }}
</span>
