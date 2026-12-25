@props([
    'label',
    'value',
    'subtext' => null,
    'delta' => null,
    'deltaPositive' => true,
    'tone' => 'neutral', // neutral | brand | warn | danger | info
    'href' => null,
    'icon' => null,
])

@php
    $valueTone = match ($tone) {
        'brand' => 'text-[#135031]',
        'warn' => 'text-[#924c0a]',
        'danger' => 'text-[#a61d24]',
        'info' => 'text-[#1e4d82]',
        default => 'text-[#141816]',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'oms-kpi p-4 sm:p-5 flex flex-col justify-between gap-2.5',
        'oms-kpi-interactive block group' => (bool) $href,
    ]) }}
>
    <div class="flex items-start justify-between gap-2">
        <span class="text-[12.5px] font-medium text-[#58605b] leading-snug">{{ $label }}</span>
        @if($icon)
            <x-dynamic-component :component="$icon" class="w-4 h-4 shrink-0 text-[#6c7570] {{ $href ? 'group-hover:text-[#135031] transition-colors' : '' }}" />
        @endif
    </div>

    <div class="space-y-1">
        <div class="flex items-baseline gap-2 flex-wrap">
            <span class="text-xl sm:text-[23px] font-semibold tracking-tight tabular-nums leading-none {{ $valueTone }}">
                {{ $value }}
            </span>
            @if($delta !== null)
                <span class="inline-flex items-center text-[11.5px] font-semibold tabular-nums {{ $deltaPositive ? 'text-[#135031]' : 'text-[#a61d24]' }}">
                    {{ $delta }}
                </span>
            @endif
        </div>
        @if($subtext)
            <p class="text-[12px] text-[#58605b] leading-snug">{{ $subtext }}</p>
        @endif
    </div>
</{{ $tag }}>
