@props(['eyebrow', 'title', 'description'])

<div class="mb-7 flex flex-col justify-between gap-4 md:flex-row md:items-end">
    <div>
        <p class="mb-2 text-[11px] font-bold uppercase tracking-[.18em] text-[#e30262]">
            {{ $eyebrow }}
        </p>
        <h1 class="text-2xl font-bold tracking-tight text-[#17171b] md:text-[30px]">{{ $title }}</h1>
        <p class="mt-1.5 text-sm text-[#6c6c75]">{{ $description }}</p>
    </div>
    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
