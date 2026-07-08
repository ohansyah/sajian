@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center gap-2">
    <h2 class="text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">{{ $title }}</h2>
    <p class="text-lg font-[320] leading-[1.45] tracking-[-0.26px] text-ink">{{ $description }}</p>
</div>
