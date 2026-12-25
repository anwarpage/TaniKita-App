@props([
    'show',
    'title' => '',
    'subtitle' => null,
    'width' => 'max-w-[440px]',
])

<div
    x-show="{{ $show }}"
    x-cloak
    x-effect="if ({{ $show }}) { document.body.classList.add('overflow-hidden'); } else { document.body.classList.remove('overflow-hidden'); }"
    @keydown.escape.window="{{ $show }} = false"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex justify-end"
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
        class="fixed inset-0 bg-[#171A18]/45 backdrop-blur-[2px]"
    ></div>

    {{-- Slide-Over Panel --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="relative z-10 w-full {{ $width }} bg-white h-full shadow-2xl ring-1 ring-[#171A18]/10 flex flex-col"
    >
        <div class="px-5 py-4 border-b border-[#171A18]/8 flex items-start justify-between gap-3 shrink-0">
            @isset($header)
                {{ $header }}
            @else
                <div class="min-w-0">
                    <h2 class="text-[15px] font-extrabold text-[#171A18] leading-snug">{{ $title }}</h2>
                    @if($subtitle)
                        <p class="text-[12px] text-[#58605B] mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endisset
            <button
                type="button"
                aria-label="Tutup panel"
                @click="{{ $show }} = false"
                class="w-8 h-8 rounded-full hover:bg-[#F4F6F5] active:scale-95 flex items-center justify-center text-[#58605B] hover:text-[#171A18] transition cursor-pointer shrink-0"
            >
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>

        @isset($subheader)
            {{ $subheader }}
        @endisset

        <div class="flex-1 overflow-y-auto tk-scroll">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="p-4 sm:p-5 border-t border-[#171A18]/8 bg-white shrink-0">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
