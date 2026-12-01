@extends('layouts.app')

@section('title', $product->name.' — TaniKita')

@section('content')
    @php
        $stock = $store ? $product->stockForStore($store->id) : 0;
        $variants = $product->variantsForClient();
        $defaultVariant = collect($variants)->firstWhere('is_default', true) ?? $variants[0];
    @endphp

    <section class="bg-[#F6F7F5] py-6 sm:py-9">
        <div class="tk-wrap">
            <nav aria-label="Breadcrumb" class="text-[13px] text-[#58605B] mb-5 flex items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-[#1B6B42]">Beranda</a>
                <span>/</span>
                <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="hover:text-[#1B6B42]">{{ $product->category->name }}</a>
                <span>/</span>
                <span class="text-[#171A18] font-semibold truncate">{{ $product->name }}</span>
            </nav>

            <div
                class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-8 grid lg:grid-cols-12 gap-8 lg:gap-10"
                x-data="{
                    variants: @js($variants),
                    selectedId: {{ (int) $defaultVariant['id'] }},
                    qty: 1,
                    get active() {
                        return this.variants.find(v => v.id === this.selectedId) || this.variants[0];
                    },
                    get totalLabel() {
                        return $store.cart.formatMeasurement(this.qty, this.active.unit_type, this.active.unit_value, this.active.label);
                    }
                }"
            >
                {{-- Left Segari-style 1:1 Studio Media + Promo Strip --}}
                <div class="lg:col-span-5">
                    <div class="rounded-2xl overflow-hidden border border-[#171A18]/10 bg-[#F5F6F4]">
                        <div class="aspect-square overflow-hidden">
                            <img
                                src="{{ asset($product->image ?? 'images/products/tomat.webp') }}"
                                alt="{{ $product->name }}"
                                fetchpriority="high"
                                class="w-full h-full object-cover"
                            >
                        </div>
                        <template x-if="active.discount_percent > 0">
                            <div class="bg-[#C8322B] text-white px-4 py-2.5 flex items-center justify-between text-[13px] font-bold">
                                <span>Promo Tebus Segar Sore</span>
                                <span>Hemat <span x-text="active.discount_percent"></span>%</span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Right Purchase & Structured Spec Column --}}
                <div class="lg:col-span-7 flex flex-col">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="px-2.5 py-1 rounded-md bg-[#EFF8F3] text-[#135031] text-[12px] font-bold hover:underline">
                            {{ $product->category->name }}
                        </a>
                        @if($product->is_private_label)
                            <span class="px-2.5 py-1 rounded-md bg-[#171A18] text-white text-[12px] font-bold">Dapur TaniKita</span>
                        @endif
                        <span class="text-[12px] text-[#58605B]">SKU {{ $product->sku }}</span>
                    </div>

                    <h1 class="text-[24px] sm:text-[30px] font-extrabold tracking-[-0.025em] text-[#171A18] leading-tight">
                        {{ $product->name }}
                    </h1>
                    <p class="text-[14px] text-[#58605B] mt-1">{{ $product->origin }} · Kemasan <strong class="text-[#171A18]" x-text="active.label">{{ $defaultVariant['label'] }}</strong></p>

                    {{-- Segari Price Block --}}
                    <div class="mt-4 pb-5 border-b border-[#171A18]/10">
                        <div class="flex items-baseline gap-2.5 flex-wrap">
                            <span class="text-[30px] sm:text-[34px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(active.effective_price)">
                                Rp {{ number_format($defaultVariant['effective_price'], 0, ',', '.') }}
                            </span>
                            <span class="text-[14px] text-[#58605B] font-medium">/ <span x-text="active.label">{{ $defaultVariant['label'] }}</span></span>
                        </div>
                        <template x-if="active.discount_percent > 0">
                            <div class="mt-1 flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-[#C8322B] text-[12px] font-extrabold">-<span x-text="active.discount_percent"></span>%</span>
                                <span class="text-[14px] text-[#58605B] line-through tabular-nums" x-text="$store.cart.rupiah(active.price)"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Multi-Variant Size / Unit Selector --}}
                    <div class="mt-5">
                        <div class="text-[13px] font-bold text-[#171A18] mb-2.5">Pilih Ukuran / Satuan Pembelian</div>
                        <div class="flex flex-wrap gap-2.5">
                            <template x-for="variant in variants" :key="variant.id">
                                <button
                                    type="button"
                                    @click="selectedId = variant.id"
                                    :class="selectedId === variant.id
                                        ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] ring-1 ring-[#1B6B42]'
                                        : 'border-[#171A18]/15 bg-white text-[#171A18] hover:border-[#171A18]/35'"
                                    class="px-4 py-2.5 rounded-xl border text-left transition-colors cursor-pointer min-w-[116px]"
                                >
                                    <div class="text-[13px] font-extrabold" x-text="variant.label"></div>
                                    <div class="text-[12px] font-semibold text-[#D45218] mt-0.5 tabular-nums" x-text="$store.cart.rupiah(variant.effective_price)"></div>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Segari-style Structured Product Info --}}
                    <div class="mt-6 pt-5 border-t border-[#171A18]/10">
                        <h2 class="text-[14px] font-bold text-[#171A18] mb-2">Informasi Produk</h2>
                        <p class="text-[15px] text-[#58605B] leading-relaxed">{{ $product->description }}</p>

                        <dl class="mt-4 divide-y divide-[#171A18]/8 border-y border-[#171A18]/8 text-[13px]">
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-[#58605B]">Satuan terpilih</dt>
                                <dd class="font-bold text-[#171A18]" x-text="active.label">{{ $defaultVariant['label'] }}</dd>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-[#58605B]">Asal / Produsen</dt>
                                <dd class="font-bold text-[#171A18]">{{ $product->origin }}</dd>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <dt class="text-[#58605B]">Stok di {{ $store?->name }}</dt>
                                <dd class="font-bold {{ $stock > 0 ? 'text-[#1B6B42]' : 'text-[#C8322B]' }}">
                                    {{ $stock > 0 ? "Tersedia ({$stock})" : 'Stok habis' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Smart Unit Stepper + Keranjang & Beli --}}
                    <div class="mt-6 pt-5 border-t border-[#171A18]/10 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-4 bg-[#F6F7F5] rounded-xl p-3.5">
                            <div class="flex items-center gap-3.5">
                                <div class="inline-flex items-center border border-[#171A18]/15 rounded-xl bg-white">
                                    <button type="button" aria-label="Kurangi jumlah" @click="qty = Math.max(1, qty - 1)" class="w-10 h-11 font-bold text-[#171A18] hover:bg-[#F6F7F5] rounded-l-xl cursor-pointer">−</button>
                                    <label for="pdp-qty" class="sr-only">Jumlah pembelian</label>
                                    <input id="pdp-qty" type="number" x-model.number="qty" min="1" max="{{ max(1, $stock) }}" class="w-12 text-center text-[15px] font-extrabold outline-none tabular-nums">
                                    <button type="button" aria-label="Tambah jumlah" @click="qty = Math.min({{ max(1, $stock) }}, qty + 1)" class="w-10 h-11 font-bold text-[#1B6B42] hover:bg-[#EFF8F3] rounded-r-xl cursor-pointer">+</button>
                                </div>
                                <div>
                                    <div class="text-[12px] text-[#58605B]">Total takaran dibeli</div>
                                    <div class="text-[14px] font-extrabold text-[#135031]" x-text="`${qty} × ${active.label} (${totalLabel})`"></div>
                                </div>
                            </div>

                            <div class="text-right">
                                <div class="text-[12px] text-[#58605B]">Subtotal</div>
                                <div class="text-[18px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(active.effective_price * qty)"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @disabled($stock <= 0)
                                @click="$store.cart.add({{ $product->id }}, qty, active.id)"
                                class="tk-btn inline-flex items-center justify-center gap-2 px-5 h-12 rounded-xl border-2 border-[#1B6B42] bg-white hover:bg-[#EFF8F3] disabled:border-gray-200 disabled:text-gray-400 text-[#1B6B42] font-extrabold text-[15px] cursor-pointer"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                                <span>{{ $stock > 0 ? 'Keranjang' : 'Habis' }}</span>
                            </button>

                            <button
                                type="button"
                                @disabled($stock <= 0)
                                @click="$store.cart.buyNow({{ $product->id }}, qty, active.id)"
                                class="tk-btn inline-flex items-center justify-center gap-2 px-5 h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:bg-gray-300 text-white font-extrabold text-[15px] cursor-pointer"
                            >
                                <span>{{ $stock > 0 ? 'Beli' : 'Stok Habis' }}</span>
                            </button>
                        </div>

                        <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) > 0">
                            <div class="flex items-center justify-between text-[13px] pt-1">
                                <span class="text-[#58605B]">
                                    Varian <strong class="text-[#171A18]" x-text="active.label"></strong> sudah di keranjang (<strong class="text-[#1B6B42]" x-text="$store.cart.qtyOf({{ $product->id }}, active.id)"></strong>)
                                </span>
                                <button type="button" @click="$store.cart.openDrawer()" class="font-bold text-[#1B6B42] underline cursor-pointer">
                                    Buka Keranjang →
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            @if($relatedProducts->isNotEmpty())
                <div class="mt-12">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <h2 class="text-[20px] font-extrabold tracking-[-0.02em] text-[#171A18]">Produk Serupa di {{ $product->category->name }}</h2>
                        <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="text-[14px] font-bold text-[#1B6B42] hover:underline">Lihat semua →</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
                        @foreach($relatedProducts as $rel)
                            <x-product-card :product="$rel" :store="$store" />
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
