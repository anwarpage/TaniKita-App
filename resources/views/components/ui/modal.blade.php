@props([
    'show',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'lg',
    'mobileSheet' => true,
])

@php
    $widthClass = match ($maxWidth) {
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'xl' => 'sm:max-w-2xl',
        default => 'sm:max-w-lg',
    };
@endphp

<div
    x-show="{{ $show }}"
    x-cloak
    x-effect="if ({{ $show }}) { document.body.classList.add('overflow-hidden'); } else { document.body.classList.remove('overflow-hidden'); }"
    @keydown.escape.window="{{ $show }} = false"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex {{ $mobileSheet ? 'items-end sm:items-center' : 'items-center' }} justify-center p-0 sm:p-4"
>
    {{-- Backdrop --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="{{ $show }} = false"
        class="fixed inset-0 bg-[#171A18]/50 backdrop-blur-[2px]"
    ></div>

    {{-- Dialog Panel --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-220"
        x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-[0.97]"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-1 sm:scale-[0.98]"
        class="relative z-10 w-full {{ $widthClass }} bg-white {{ $mobileSheet ? 'rounded-t-2xl sm:rounded-2xl' : 'rounded-2xl mx-4' }} shadow-2xl ring-1 ring-[#171A18]/10 overflow-hidden flex flex-col max-h-[88vh]"
    >
        @if($mobileSheet)
            <div class="sm:hidden flex justify-center pt-2.5 pb-1">
                <span class="w-10 h-1 rounded-full bg-[#171A18]/15"></span>
            </div>
        @endif

        @if($title || isset($header))
            <div class="px-5 py-4 border-b border-[#171A18]/8 flex items-start justify-between gap-3 shrink-0">
                @isset($header)
                    {{ $header }}
                @else
                    <div class="min-w-0">
                        <h3 class="text-[15px] font-extrabold text-[#171A18] leading-snug">{{ $title }}</h3>
                        @if($subtitle)
                            <p class="text-xs text-[#58605B] mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                @endisset
                <button
                    type="button"
                    aria-label="Tutup dialog"
                    @click="{{ $show }} = false"
                    class="w-8 h-8 rounded-full hover:bg-[#F4F6F5] active:scale-95 flex items-center justify-center text-[#58605B] hover:text-[#171A18] transition cursor-pointer shrink-0"
                >
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>
        @endif

        <div class="flex-1 overflow-y-auto tk-scroll">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-5 py-3.5 bg-[#F8FAF8] border-t border-[#171A18]/8 shrink-0">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
