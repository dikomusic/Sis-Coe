@props(['number', 'title', 'subtitle'])

<div class="flex items-center gap-3">
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#19191e] text-xs font-bold text-[#fcc803]">
        {{ $number }}
    </span>
    <div>
        <h2 class="text-sm font-bold text-[#26262b]">{{ $title }}</h2>
        <p class="mt-0.5 text-xs text-[#8c8c94]">{{ $subtitle }}</p>
    </div>
</div>
