@props(['product', 'store' => null, 'showUrgency' => false])

@php
    $stock = $store ? $product->stockForStore($store->id) : 0;
    $variants = $product->variantsForClient($store?->id);
    $defaultVariant = collect($variants)->firstWhere('is_default', true) ?? $variants[0];
    $isStaff = auth()->check() && auth()->user()->isStaff();
    $gallery = $product->galleryImages();
@endphp

<article
    class="tk-card bg-white rounded-2xl border border-[#171A18]/10 p-2.5 flex flex-col h-full"
    x-data="{
        variants: @js($variants),
        selectedId: {{ (int) $defaultVariant['id'] }},
        get active() {
            return this.variants.find(v => v.id === this.selectedId) || this.variants[0];
        }
    }"
>
    {{-- Clean 1:1 Image (Sayurbox / Segari / Indogrosir Style + Multi-Photo Hover Swap) --}}
    <div class="relative aspect-square rounded-xl overflow-hidden bg-[#F7F8F6]">
        <a href="{{ route('product.show', $product->slug) }}" class="group relative block w-full h-full">
            <img
                src="{{ asset($gallery[0]) }}"
                alt="{{ $product->name }}"
                loading="lazy"
                decoding="async"
                class="tk-photo w-full h-full object-cover"
            >
            @if(count($gallery) > 1)
                <img
                    src="{{ asset($gallery[1]) }}"
                    alt="{{ $product->name }}"
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                >
            @endif
        </a>

        @if(count($gallery) > 1)
            <span class="pointer-events-none absolute bottom-2 right-2 px-1.5 py-0.5 rounded-md bg-[#171A18]/65 text-white text-[10px] font-bold leading-none tabular-nums">
                {{ count($gallery) }} foto
            </span>
        @endif

        <template x-if="active.discount_percent > 0">
            <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded-md bg-[#C8322B] text-white text-[10px] font-bold leading-none tabular-nums">
                -<span x-text="active.discount_percent"></span>%
            </span>
        </template>

        @if($stock <= 0)
            <div class="absolute inset-0 bg-white/80 flex items-center justify-center">
                <span class="px-2.5 py-1 rounded-md bg-[#171A18] text-white text-[11px] font-bold">Habis</span>
            </div>
        @endif
    </div>

    {{-- Crisp Scannable Body: Title, Compact Unit, Price, Single CTA --}}
    <div class="pt-2.5 flex-1 flex flex-col">
        <a
            href="{{ route('product.show', $product->slug) }}"
            class="text-[13px] sm:text-[14px] font-bold text-[#171A18] hover:text-[#1B6B42] leading-[1.35] line-clamp-2 min-h-[36px] transition-colors"
        >
            {{ $product->name }}
        </a>

        {{-- Single-Row Compact Variant Selector --}}
        @if(count($variants) > 1)
            <div class="mt-1.5 flex items-center gap-1 overflow-x-auto no-scrollbar">
                <template x-for="v in variants" :key="v.id">
                    <button
                        type="button"
                        @click="selectedId = v.id"
                        :class="selectedId === v.id
                            ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-bold'
                            : 'border-[#171A18]/12 bg-white text-[#58605B] hover:border-[#171A18]/25 font-medium'"
                        class="shrink-0 px-1.5 py-0.5 rounded-md border text-[10px] leading-tight transition-colors cursor-pointer"
                        x-text="v.label.split(' (')[0].split(' /')[0]"
                    ></button>
                </template>
            </div>
        @else
            <div class="mt-1.5 text-[11px] font-medium text-[#58605B] truncate">{{ $defaultVariant['label'] }}</div>
        @endif

        {{-- Dominant Price Line --}}
        <div class="mt-2 flex items-baseline gap-1.5 flex-wrap">
            <span class="text-[15px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(active.effective_price)">
                Rp {{ number_format($defaultVariant['effective_price'], 0, ',', '.') }}
            </span>
            <template x-if="active.discount_percent > 0">
                <span class="text-[11px] text-[#58605B]/70 line-through tabular-nums" x-text="$store.cart.rupiah(active.price)"></span>
            </template>
        </div>

        @if($showUrgency && $stock > 0)
            <div class="mt-1.5 flex items-center gap-2">
                <div class="flex-1 h-1 bg-rose-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#C8322B] rounded-full" style="width: {{ min(92, max(25, 100 - $stock * 6)) }}%"></div>
                </div>
                <span class="text-[10px] font-bold text-[#C8322B] shrink-0">Sisa {{ $stock }}</span>
            </div>
        @endif

        {{-- Single Full-Width Primary CTA (+ Tambah / Qty Stepper) --}}
        <div class="mt-auto pt-2.5">
            @if($isStaff)
                <a href="{{ route('product.show', $product->slug) }}" class="h-8 w-full rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold inline-flex items-center justify-center">
                    Mode Pratinjau
                </a>
            @elseif($stock > 0)
                <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) === 0">
                    <button
                        type="button"
                        @click="$store.cart.add({{ $product->id }}, 1, active.id)"
                        class="tk-btn w-full h-9 rounded-xl border border-[#1B6B42] bg-[#EFF8F3]/60 hover:bg-[#1B6B42] text-[#135031] hover:text-white text-xs font-extrabold inline-flex items-center justify-center gap-1 cursor-pointer transition-colors"
                    >
                        <span>+ Tambah</span>
                    </button>
                </template>
                <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) > 0">
                    <div class="w-full h-9 rounded-xl bg-[#1B6B42] text-white inline-flex items-center justify-between px-1">
                        <button
                            type="button"
                            aria-label="Kurangi jumlah"
                            @click="$store.cart.setQty({{ $product->id }}, $store.cart.qtyOf({{ $product->id }}, active.id) - 1, active.id)"
                            class="w-7 h-7 rounded-lg hover:bg-white/15 font-extrabold text-sm flex items-center justify-center cursor-pointer"
                        >−</button>
                        <span
                            class="text-xs font-extrabold tabular-nums truncate px-1"
                            x-text="$store.cart.formatMeasurement($store.cart.qtyOf({{ $product->id }}, active.id), active.unit_type, active.unit_value, active.label)"
                        ></span>
                        <button
                            type="button"
                            aria-label="Tambah jumlah"
                            @click="$store.cart.setQty({{ $product->id }}, Math.min({{ $stock }}, $store.cart.qtyOf({{ $product->id }}, active.id) + 1), active.id)"
                            class="w-7 h-7 rounded-lg hover:bg-white/15 font-extrabold text-sm flex items-center justify-center cursor-pointer"
                        >+</button>
                    </div>
                </template>
            @else
                <button type="button" disabled class="w-full h-9 rounded-xl bg-gray-100 text-gray-400 text-xs font-bold cursor-not-allowed">
                    Stok Habis
                </button>
            @endif
        </div>
    </div>
</article>
