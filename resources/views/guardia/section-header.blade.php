@props(['title', 'subtitle' => null])

<div class="flex items-center justify-between gap-3 border-b border-[#ece9ea] px-5 py-4">
    <div>
        <h2 class="text-sm font-bold text-[#26262b]">{{ $title }}</h2>
        @if($subtitle)
            <p class="mt-0.5 text-[11px] text-[#8c8c94]">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
