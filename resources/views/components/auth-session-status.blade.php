@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-[340] text-ink']) }}>
        {{ $status }}
    </div>
@endif
