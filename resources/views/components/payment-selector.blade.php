@props([
    'methods' => [],
    'model' => 'paymentMethod',
    'includeCod' => true,
    'codMaxAmount' => 500000,
    'midtransConfigured' => false,
])

@php
    $filteredMethods = collect($methods)->when(
        ! $includeCod,
        fn ($c) => $c->filter(fn ($m) => ($m['code'] ?? '') !== 'cod')
    );

    $groupedMethods = $filteredMethods->groupBy('group');

    $methodGroups = $filteredMethods
        ->mapWithKeys(fn ($m) => [$m['code'] => \Illuminate\Support\Str::slug($m['group'] ?? 'lainnya')])
        ->all();

    $defaultGroup = \Illuminate\Support\Str::slug((string) $groupedMethods->keys()->first());
@endphp

<div
    class="space-y-3"
    x-data="{
        methodGroups: @js($methodGroups),
        openGroup: @js($defaultGroup),
        init() {
            const syncGroup = (code) => {
                if (this.methodGroups[code]) {
                    this.openGroup = this.methodGroups[code];
                }
            };
            syncGroup(this.{{ $model }});
            this.$watch('{{ $model }}', (val) => syncGroup(val));
        },
        groupActive(slug) {
            return this.methodGroups[this.{{ $model }}] === slug;
        },
        toggleGroup(slug) {
            this.openGroup = this.openGroup === slug ? '' : slug;
        }
    }"
>
    @foreach($groupedMethods as $groupName => $groupItems)
        @php
            $groupSlug = \Illuminate\Support\Str::slug($groupName);
            $isSingleCod = $groupItems->count() === 1 && ($groupItems->first()['code'] ?? '') === 'cod';
            $isWalletGroup = str_contains(strtolower($groupName), 'qris') || str_contains(strtolower($groupName), 'e-wallet');
            $isVaGroup = str_contains(strtolower($groupName), 'virtual');
        @endphp

        @if($isSingleCod)
            @php $method = $groupItems->first(); $code = $method['code']; @endphp
            <div class="rounded-2xl border border-[#171A18]/12 bg-white overflow-hidden transition-colors" :class="{{ $model }} === '{{ $code }}' ? 'border-[#1B6B42]/50 ring-1 ring-[#1B6B42]/15' : ''">
                <label
                    class="flex items-center justify-between gap-3.5 px-4 py-3.5 transition-colors select-none"
                    :class="[
                        {{ $model }} === '{{ $code }}' ? 'bg-[#F2FAF5]' : 'hover:bg-[#FAFAFA]',
                        !codAllowed ? 'opacity-45 cursor-not-allowed bg-slate-50' : 'cursor-pointer'
                    ]"
                >
                    <input
                        type="radio"
                        name="payment_method"
                        value="{{ $code }}"
                        x-model="{{ $model }}"
                        :disabled="!codAllowed"
                        class="sr-only"
                        required
                    >

                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="w-16 h-10 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-center shrink-0 text-amber-800">
                            <x-lucide-banknote class="w-5 h-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs sm:text-[13px] font-extrabold text-[#171A18] truncate">{{ $method['label'] }}</span>
                                @if(! empty($method['tag']))
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold {{ $method['tag_class'] ?? 'bg-amber-100 text-amber-900' }} shrink-0">
                                        {{ $method['tag'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-[#58605B] mt-0.5 truncate">{{ $method['description'] }}</p>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <span
                            class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all"
                            :class="{{ $model }} === '{{ $code }}' ? 'border-[#1B6B42] bg-[#1B6B42]' : 'border-[#171A18]/25 bg-white'"
                        >
                            <x-lucide-check
                                x-show="{{ $model }} === '{{ $code }}'"
                                x-cloak
                                class="w-3 h-3 text-white stroke-[3]"
                            />
                        </span>
                    </div>
                </label>
            </div>
        @else
            <div
                class="rounded-2xl border bg-white overflow-hidden transition-colors"
                :class="groupActive('{{ $groupSlug }}') ? 'border-[#1B6B42]/45 ring-1 ring-[#1B6B42]/12' : 'border-[#171A18]/12'"
            >
                {{-- E-Commerce Category Accordion Header (Shopee / Blibli / Klik Indogrosir) --}}
                <button
                    type="button"
                    @click="toggleGroup('{{ $groupSlug }}')"
                    :aria-expanded="openGroup === '{{ $groupSlug }}'"
                    class="w-full px-4 py-3 flex items-center justify-between gap-3 bg-[#FAFAFA] hover:bg-[#F4F6F5] transition-colors cursor-pointer text-left"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#171A18]">{{ $groupName }}</span>
                            @if($isWalletGroup)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#EFF8F3] text-[10px] font-bold text-[#1B6B42]">
                                    <x-lucide-zap class="w-3 h-3" />
                                    <span>Verifikasi Instan</span>
                                </span>
                            @elseif($isVaGroup)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold text-slate-700">
                                    <x-lucide-shield-check class="w-3 h-3 text-[#1B6B42]" />
                                    <span>Cek Otomatis 24 Jam</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        {{-- Mini brand logo strip --}}
                        <div class="hidden sm:flex items-center gap-1">
                            @foreach($groupItems as $preview)
                                @if(! empty($preview['logo']))
                                    <span class="h-6 px-1.5 rounded-md bg-white border border-[#171A18]/10 flex items-center justify-center">
                                        <img
                                            src="{{ asset($preview['logo']) }}"
                                            alt="{{ $preview['short_label'] ?? $preview['label'] }}"
                                            class="h-3 max-w-[38px] w-auto object-contain"
                                            loading="lazy"
                                        >
                                    </span>
                                @endif
                            @endforeach
                        </div>

                        <x-lucide-chevron-down
                            class="w-4 h-4 text-[#58605B] transition-transform duration-200"
                            ::class="openGroup === '{{ $groupSlug }}' ? 'rotate-180 text-[#1B6B42]' : ''"
                        />
                    </div>
                </button>

                {{-- Collapsible Channel List --}}
                <div
                    x-show="openGroup === '{{ $groupSlug }}'"
                    x-transition.opacity.duration.150ms
                    class="divide-y divide-[#171A18]/8 border-t border-[#171A18]/8"
                >
                    @foreach($groupItems as $method)
                        @php
                            $code = $method['code'];
                            $logo = $method['logo'] ?? null;
                            $alt = $method['short_label'] ?? $method['label'];
                        @endphp
                        <label
                            class="flex items-center justify-between gap-3.5 px-4 py-3.5 transition-colors select-none cursor-pointer"
                            :class="{{ $model }} === '{{ $code }}' ? 'bg-[#F2FAF5]' : 'hover:bg-[#FAFAFA]'"
                        >
                            <input
                                type="radio"
                                name="payment_method"
                                value="{{ $code }}"
                                x-model="{{ $model }}"
                                class="sr-only"
                                required
                            >

                            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                @if($logo)
                                    <div class="w-16 h-10 rounded-xl bg-white border border-[#171A18]/10 px-2 py-1.5 flex items-center justify-center shrink-0 shadow-2xs">
                                        <img
                                            src="{{ asset($logo) }}"
                                            alt="{{ $alt }}"
                                            class="max-h-6 max-w-full w-auto object-contain"
                                            loading="lazy"
                                        >
                                    </div>
                                @else
                                    <div class="w-16 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 text-slate-700">
                                        <x-lucide-credit-card class="w-5 h-5" />
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs sm:text-[13px] font-extrabold text-[#171A18] truncate">{{ $method['label'] }}</span>
                                        @if(! empty($method['tag']))
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold {{ $method['tag_class'] ?? 'bg-slate-100 text-slate-700' }} shrink-0">
                                                {{ $method['tag'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-[#58605B] mt-0.5 truncate">{{ $method['description'] }}</p>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <span
                                    class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all"
                                    :class="{{ $model }} === '{{ $code }}' ? 'border-[#1B6B42] bg-[#1B6B42]' : 'border-[#171A18]/25 bg-white'"
                                >
                                    <x-lucide-check
                                        x-show="{{ $model }} === '{{ $code }}'"
                                        x-cloak
                                        class="w-3 h-3 text-white stroke-[3]"
                                    />
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    @if($includeCod)
        <div x-show="typeof codAllowed !== 'undefined' && !codAllowed" x-cloak class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-[11px] font-semibold text-amber-900 flex items-center gap-2">
            <x-lucide-alert-circle class="w-4 h-4 text-amber-600 shrink-0" />
            <span>Pembayaran COD hanya tersedia untuk transaksi maksimal Rp {{ number_format($codMaxAmount, 0, ',', '.') }}. Silakan pilih QRIS, E-Wallet, atau Virtual Account.</span>
        </div>
    @endif
</div>
