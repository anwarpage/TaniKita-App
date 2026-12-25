@props([
    'tone' => 'neutral', // neutral | success | warn | danger | info
    'label' => null,
])

@php
    [$bg, $text, $dot] = match ($tone) {
        'success' => ['bg-[#ebf4ef]', 'text-[#135031]', 'bg-[#1b6b42]'],
        'warn' => ['bg-[#fef7e6]', 'text-[#924c0a]', 'bg-[#d97706]'],
        'danger' => ['bg-[#fef0f0]', 'text-[#a61d24]', 'bg-[#dc2626]'],
        'info' => ['bg-[#eef4fb]', 'text-[#1e4d82]', 'bg-[#2563eb]'],
        default => ['bg-[#f1f3f1]', 'text-[#424b46]', 'bg-[#76807a]'],
    };
@endphp

<span {{ $attributes->class(["inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11.5px] font-semibold leading-tight whitespace-nowrap {$bg} {$text}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dot }}"></span>
    <span>{{ $label ?? $slot }}</span>
</span>
