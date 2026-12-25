@props([
    'align' => 'right',
    'width' => 'w-60',
])

@php
    $alignClass = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div
    class="relative inline-block text-left"
    x-data="{ open: false }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <div @click="open = !open" :aria-expanded="open" aria-haspopup="menu">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-[0.98] -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-[0.98] -translate-y-1"
        role="menu"
        class="absolute {{ $alignClass }} mt-2 {{ $width }} rounded-xl bg-white shadow-[0_12px_32px_rgba(23,26,24,0.12)] border border-[#171A18]/10 py-1.5 z-50"
    >
        {{ $slot }}
    </div>
</div>
