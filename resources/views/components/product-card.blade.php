@props(['product', 'store' => null, 'showUrgency' => false])

@php
    $stock = $store ? $product->stockForStore($store->id) : 0;
    $variants = $product->variantsForClient();
    $defaultVariant = collect($variants)->firstWhere('is_default', true) ?? $variants[0];
@endphp

<article
    class="tk-card bg-white rounded-2xl border border-[#171A18]/10 p-2.5 sm:p-3 flex flex-col h-full"
    x-data="{
        variants: @js($variants),
        selectedId: {{ (int) $defaultVariant['id'] }},
        get active() {
            return this.variants.find(v => v.id === this.selectedId) || this.variants[0];
        }
    }"
>
    {{-- 1:1 Studio Product Photograph --}}
    <div class="relative aspect-square rounded-xl overflow-hidden bg-[#F5F6F4]">
        <a href="{{ route('product.show', $product->slug) }}" class="block w-full h-full">
            <img
                src="{{ asset($product->image ?? 'images/products/tomat.webp') }}"
                alt="{{ $product->name }}"
                loading="lazy"
                decoding="async"
                class="tk-photo w-full h-full object-cover"
            >
        </a>

        @if($product->is_private_label)
            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-[#171A18]/85 text-white text-[11px] font-semibold tracking-tight">
                TaniKita
            </span>
        @endif

        <template x-if="active.discount_percent > 0">
            <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-md bg-[#C8322B] text-white text-[11px] font-bold">
                Hemat <span x-text="active.discount_percent"></span>%
            </span>
        </template>

        @if($stock <= 0)
            <div class="absolute inset-0 bg-white/80 flex items-center justify-center">
                <span class="px-3 py-1 rounded-md bg-[#171A18] text-white text-xs font-bold">Stok habis</span>
            </div>
        @endif
    </div>

    {{-- Segari-style Card Body: Title -> Origin/Brand -> Variant Pills -> Price -> Actions --}}
    <div class="pt-3 flex-1 flex flex-col">
        <a
            href="{{ route('product.show', $product->slug) }}"
            class="text-[14px] sm:text-[15px] font-bold text-[#171A18] hover:text-[#1B6B42] leading-snug line-clamp-2 min-h-[40px] transition-colors"
        >
            {{ $product->name }}
        </a>

        <div class="text-[12px] text-[#58605B] mt-0.5 truncate">{{ $product->origin }}</div>

        {{-- Selectable Packaging / Weight Pills --}}
        @if(count($variants) > 1)
            <div class="mt-2 flex flex-wrap gap-1">
                <template x-for="v in variants" :key="v.id">
                    <button
                        type="button"
                        @click="selectedId = v.id"
                        :class="selectedId === v.id
                            ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-bold'
                            : 'border-[#171A18]/12 bg-white text-[#58605B] hover:border-[#171A18]/25 font-medium'"
                        class="px-2 py-0.5 rounded-md border text-[11px] leading-tight transition-colors cursor-pointer"
                        x-text="v.label.split(' (')[0].split(' /')[0]"
                    ></button>
                </template>
            </div>
        @else
            <div class="mt-2 text-[12px] font-medium text-[#58605B]">{{ $defaultVariant['label'] }}</div>
        @endif

        {{-- Price Stack --}}
        <div class="mt-2.5 pt-2 border-t border-[#171A18]/6">
            <div class="flex items-baseline gap-1.5 flex-wrap">
                <span class="text-[16px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(active.effective_price)">
                    Rp {{ number_format($defaultVariant['effective_price'], 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-[#58605B] font-medium" x-text="`/ ${active.label.split(' (')[0]}`"></span>
            </div>
            <template x-if="active.discount_percent > 0">
                <div class="text-[12px] text-[#58605B]/75 line-through tabular-nums" x-text="$store.cart.rupiah(active.price)"></div>
            </template>
        </div>

        @if($showUrgency && $stock > 0)
            <div class="mt-2">
                <div class="w-full h-1 bg-rose-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#C8322B] rounded-full" style="width: {{ min(92, max(25, 100 - $stock * 6)) }}%"></div>
                </div>
                <div class="text-[11px] font-semibold text-[#C8322B] mt-1">Tersisa {{ $stock }} di gerai</div>
            </div>
        @endif

        {{-- Dual Action Row: Keranjang + Beli --}}
        @if($stock > 0)
            <div class="mt-auto pt-3 grid grid-cols-2 gap-1.5">
                <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) === 0">
                    <button
                        type="button"
                        @click="$store.cart.add({{ $product->id }}, 1, active.id)"
                        class="tk-btn h-9 px-2 rounded-lg border border-[#1B6B42] bg-white hover:bg-[#EFF8F3] text-[#1B6B42] text-[11px] sm:text-[12px] font-bold inline-flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"
                    >
                        <svg class="hidden sm:block w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272"/></svg>
                        <span>Keranjang</span>
                    </button>
                </template>
                <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) > 0">
                    <div class="h-9 rounded-lg border border-[#1B6B42] bg-[#EFF8F3] text-[#135031] inline-flex items-center justify-between px-0.5 sm:px-1 min-w-0">
                        <button
                            type="button"
                            aria-label="Kurangi jumlah"
                            @click="$store.cart.setQty({{ $product->id }}, $store.cart.qtyOf({{ $product->id }}, active.id) - 1, active.id)"
                            class="w-5 sm:w-6 h-7 rounded hover:bg-[#1B6B42]/15 font-extrabold text-sm flex items-center justify-center shrink-0 cursor-pointer"
                        >−</button>
                        <span
                            class="text-[10px] sm:text-[11px] font-extrabold tabular-nums truncate px-0.5"
                            x-text="$store.cart.formatMeasurement($store.cart.qtyOf({{ $product->id }}, active.id), active.unit_type, active.unit_value, active.label)"
                        ></span>
                        <button
                            type="button"
                            aria-label="Tambah jumlah"
                            @click="$store.cart.setQty({{ $product->id }}, Math.min({{ $stock }}, $store.cart.qtyOf({{ $product->id }}, active.id) + 1), active.id)"
                            class="w-5 sm:w-6 h-7 rounded hover:bg-[#1B6B42]/15 font-extrabold text-sm flex items-center justify-center shrink-0 cursor-pointer"
                        >+</button>
                    </div>
                </template>

                <button
                    type="button"
                    @click="$store.cart.buyNow({{ $product->id }}, 1, active.id)"
                    class="tk-btn h-9 px-2 rounded-lg bg-[#1B6B42] hover:bg-[#135031] text-white text-[11px] sm:text-[12px] font-bold inline-flex items-center justify-center whitespace-nowrap cursor-pointer"
                >
                    Beli
                </button>
            </div>
        @endif
    </div>
</article>
