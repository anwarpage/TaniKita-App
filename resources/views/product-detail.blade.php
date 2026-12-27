@extends('layouts.app')

@section('title', $product->name.' — TaniKita')

@section('content')
    @php
        $stock = $store ? $product->stockForStore($store->id) : 0;
        $isSoldHere = $isSoldInCurrentStore ?? ($store ? $product->isSoldInStore($store->id) : false);
        $altBranches = $alternativeStores ?? collect();
        $variants = $product->variantsForClient($store?->id);
        $defaultVariant = collect($variants)->firstWhere('is_default', true) ?? $variants[0];
        $galleryUrls = $product->galleryImageUrls();
    @endphp

    <section class="bg-[#F6F7F5] py-5 sm:py-8">
        <div class="tk-wrap">
            <nav aria-label="Breadcrumb" class="text-xs text-[#58605B] mb-4 flex items-center gap-2 overflow-x-auto no-scrollbar whitespace-nowrap">
                <a href="{{ route('home') }}" class="hover:text-[#1B6B42]">Beranda</a>
                <span>/</span>
                <a href="{{ route('catalog') }}" class="hover:text-[#1B6B42]">Katalog</a>
                <span>/</span>
                <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="hover:text-[#1B6B42]">{{ $product->category->name }}</a>
                <span>/</span>
                <span class="text-[#171A18] font-semibold truncate">{{ $product->name }}</span>
            </nav>

            {{-- 3-Column E-Commerce PDP Layout (Tokopedia / Blibli Standard) --}}
            <div
                class="grid lg:grid-cols-12 gap-6 items-start"
                x-data="{
                    variants: @js($variants),
                    selectedId: {{ (int) $defaultVariant['id'] }},
                    qty: 1,
                    images: @js($galleryUrls),
                    activeImageIndex: 0,
                    lightboxOpen: false,
                    openDesc: true,
                    openStorage: false,
                    openShipping: false,
                    touchStartX: 0,
                    prevImage() {
                        this.activeImageIndex = (this.activeImageIndex - 1 + this.images.length) % this.images.length;
                    },
                    nextImage() {
                        this.activeImageIndex = (this.activeImageIndex + 1) % this.images.length;
                    },
                    handleTouchStart(e) {
                        this.touchStartX = e.changedTouches[0].screenX;
                    },
                    handleTouchEnd(e) {
                        const dx = e.changedTouches[0].screenX - this.touchStartX;
                        if (Math.abs(dx) > 40 && this.images.length > 1) {
                            dx < 0 ? this.nextImage() : this.prevImage();
                        }
                    },
                    get active() {
                        return this.variants.find(v => v.id === this.selectedId) || this.variants[0];
                    },
                    get totalLabel() {
                        return $store.cart.formatMeasurement(this.qty, this.active.unit_type, this.active.unit_value, this.active.label);
                    }
                }"
                @keydown.escape.window="lightboxOpen = false"
                @keydown.arrow-left.window="if (lightboxOpen && images.length > 1) prevImage()"
                @keydown.arrow-right.window="if (lightboxOpen && images.length > 1) nextImage()"
            >
                {{-- Column 1 (4/12): Sticky Multi-Photo Gallery --}}
                <div class="lg:col-span-4 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-3">
                        <div class="rounded-xl overflow-hidden bg-[#F5F6F4]">
                            <div
                                class="relative aspect-square overflow-hidden group select-none"
                                @touchstart.passive="handleTouchStart($event)"
                                @touchend.passive="handleTouchEnd($event)"
                            >
                                <img
                                    :src="images[activeImageIndex]"
                                    src="{{ $galleryUrls[0] }}"
                                    alt="{{ $product->name }}"
                                    fetchpriority="high"
                                    @click="lightboxOpen = true"
                                    class="w-full h-full object-cover cursor-zoom-in transition-transform duration-300 group-hover:scale-[1.03]"
                                >

                                <template x-if="images.length > 1">
                                    <div>
                                        <button
                                            type="button"
                                            aria-label="Foto sebelumnya"
                                            @click.stop="prevImage()"
                                            class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition-opacity cursor-pointer"
                                        >
                                            <x-lucide-chevron-left class="w-4 h-4" />
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Foto berikutnya"
                                            @click.stop="nextImage()"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition-opacity cursor-pointer"
                                        >
                                            <x-lucide-chevron-right class="w-4 h-4" />
                                        </button>
                                        <span
                                            class="absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-md bg-[#171A18]/75 text-white text-[11px] font-bold tabular-nums"
                                            x-text="`${activeImageIndex + 1} / ${images.length}`"
                                        ></span>
                                    </div>
                                </template>

                                <button
                                    type="button"
                                    aria-label="Perbesar foto produk"
                                    @click="lightboxOpen = true"
                                    class="absolute bottom-2.5 left-2.5 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-sm flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition-opacity cursor-pointer"
                                >
                                    <x-lucide-zoom-in class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        {{-- Thumbnail Strip --}}
                        <div x-show="images.length > 1" class="mt-2.5 flex items-center gap-2 overflow-x-auto no-scrollbar">
                            <template x-for="(imgUrl, idx) in images" :key="`${idx}-${imgUrl}`">
                                <button
                                    type="button"
                                    @click="activeImageIndex = idx"
                                    @mouseenter="activeImageIndex = idx"
                                    :aria-label="`Lihat foto ${idx + 1}`"
                                    :class="activeImageIndex === idx
                                        ? 'border-[#1B6B42] ring-2 ring-[#1B6B42]/20'
                                        : 'border-[#171A18]/12 opacity-75 hover:opacity-100'"
                                    class="shrink-0 w-15 h-15 rounded-lg overflow-hidden border bg-[#F5F6F4] transition-all cursor-pointer"
                                >
                                    <img :src="imgUrl" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover">
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Fullscreen Lightbox Modal (teleported to body so lg:sticky does not trap z-index below header) --}}
                    <template x-teleport="body">
                        <div
                            x-show="lightboxOpen"
                            x-cloak
                            x-effect="document.body.classList.toggle('overflow-hidden', lightboxOpen)"
                            @click.self="lightboxOpen = false"
                            role="dialog"
                            aria-modal="true"
                            aria-label="Pratinjau foto {{ $product->name }}"
                            class="fixed inset-0 z-50 bg-black/85 flex flex-col items-center justify-center p-4"
                        >
                            <button
                                type="button"
                                aria-label="Tutup pratinjau foto"
                                @click="lightboxOpen = false"
                                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer"
                            >
                                <x-lucide-x class="w-5 h-5" />
                            </button>

                            <div
                                @click.self="lightboxOpen = false"
                                class="relative flex items-center justify-center max-w-4xl w-full"
                            >
                                <button
                                    x-show="images.length > 1"
                                    type="button"
                                    aria-label="Foto sebelumnya"
                                    @click="prevImage()"
                                    class="absolute left-2 sm:left-4 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-lg flex items-center justify-center cursor-pointer"
                                >
                                    <x-lucide-chevron-left class="w-5 h-5" />
                                </button>

                                <img
                                    :src="images[activeImageIndex]"
                                    alt="{{ $product->name }}"
                                    class="max-h-[78vh] max-w-[90vw] object-contain rounded-xl shadow-2xl bg-white"
                                >

                                <button
                                    x-show="images.length > 1"
                                    type="button"
                                    aria-label="Foto berikutnya"
                                    @click="nextImage()"
                                    class="absolute right-2 sm:right-4 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-lg flex items-center justify-center cursor-pointer"
                                >
                                    <x-lucide-chevron-right class="w-5 h-5" />
                                </button>
                            </div>

                            <div x-show="images.length > 1" class="mt-4 flex items-center gap-2 overflow-x-auto max-w-full px-2">
                                <template x-for="(imgUrl, idx) in images" :key="`lb-${idx}-${imgUrl}`">
                                    <button
                                        type="button"
                                        @click="activeImageIndex = idx"
                                        :class="activeImageIndex === idx ? 'ring-2 ring-white opacity-100' : 'opacity-50 hover:opacity-85'"
                                        class="shrink-0 w-12 h-12 rounded-lg overflow-hidden bg-white transition-opacity cursor-pointer"
                                    >
                                        <img :src="imgUrl" alt="" class="w-full h-full object-cover">
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Column 2 (5/12): Product Info, Price, Variants & Details --}}
                <div class="lg:col-span-5 bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 space-y-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs mb-2">
                            <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="font-bold text-[#1B6B42] hover:underline">
                                {{ $product->category->name }}
                            </a>
                            @if($product->is_private_label)
                                <span class="text-[#171A18]/25">·</span>
                                <span class="font-semibold text-[#171A18]">Dapur TaniKita</span>
                            @endif
                            <span class="text-[#171A18]/25">·</span>
                            <span class="text-[#58605B]">SKU {{ $product->sku }}</span>
                        </div>

                        <h1 class="text-[22px] sm:text-[26px] font-extrabold tracking-[-0.025em] text-[#171A18] leading-snug">
                            {{ $product->name }}
                        </h1>
                        <p class="text-xs text-[#58605B] mt-1">{{ $product->origin }}</p>
                    </div>

                    {{-- Price Block --}}
                    <div class="pb-5 border-b border-[#171A18]/8">
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <span class="text-[28px] sm:text-[32px] font-extrabold text-[#171A18] tabular-nums tracking-[-0.02em]" x-text="$store.cart.rupiah(active.effective_price)">
                                Rp {{ number_format($defaultVariant['effective_price'], 0, ',', '.') }}
                            </span>
                            <span class="text-sm text-[#58605B] font-medium">/ <span x-text="active.label">{{ $defaultVariant['label'] }}</span></span>
                        </div>
                        <template x-if="active.discount_percent > 0">
                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-[#C8322B] text-xs font-extrabold tabular-nums">-<span x-text="active.discount_percent"></span>%</span>
                                <span class="text-sm text-[#58605B] line-through tabular-nums" x-text="$store.cart.rupiah(active.price)"></span>
                                <span class="text-xs font-semibold text-[#C8322B]">Promo Tebus Sore</span>
                            </div>
                        </template>
                    </div>

                    {{-- Variant Selector --}}
                    <div>
                        <div class="flex items-center justify-between text-xs mb-2.5">
                            <span class="font-bold text-[#171A18]">Pilih satuan</span>
                            <span class="text-[#58605B]" x-text="active.label">{{ $defaultVariant['label'] }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="variant in variants" :key="variant.id">
                                <button
                                    type="button"
                                    @click="selectedId = variant.id"
                                    :class="selectedId === variant.id
                                        ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] ring-1 ring-[#1B6B42]'
                                        : 'border-[#171A18]/15 bg-white text-[#171A18] hover:border-[#171A18]/35'"
                                    class="px-3.5 py-2 rounded-xl border text-left transition-colors cursor-pointer min-w-[104px]"
                                >
                                    <div class="text-xs font-extrabold" x-text="variant.label"></div>
                                    <div class="text-[11px] font-semibold text-[#D45218] mt-0.5 tabular-nums" x-text="$store.cart.rupiah(variant.effective_price)"></div>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Nearest Branch Suggestion When Unavailable / Out of Stock --}}
                    @if((! $isSoldHere || $stock <= 0) && $altBranches->isNotEmpty())
                        <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-4 space-y-3">
                            <div>
                                <div class="text-xs font-extrabold text-amber-950">
                                    {{ ! $isSoldHere ? "Produk ini belum dijual di {$store?->name}" : "Stok sedang habis di {$store?->name}" }}
                                </div>
                                <p class="text-xs text-amber-900/80 mt-0.5">
                                    Tersedia di gerai terdekat berikut:
                                </p>
                            </div>
                            <div class="space-y-2">
                                @foreach($altBranches as $alt)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white border border-amber-200/80 px-3 py-2.5">
                                        <div>
                                            <div class="text-xs font-bold text-[#171A18]">
                                                {{ $alt['store']->name }}
                                                @if($alt['distance_km'] !== null)
                                                    <span class="text-[11px] font-medium text-[#58605B]">({{ number_format($alt['distance_km'], 1, ',', '.') }} km)</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-[#58605B]">
                                                Stok: <strong class="text-[#1B6B42]">{{ $alt['stock'] }}</strong> · Rp {{ number_format($alt['price'], 0, ',', '.') }}
                                            </div>
                                        </div>
                                        <form action="{{ route('store.switch') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="store_id" value="{{ $alt['store']->id }}">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold cursor-pointer transition-colors">
                                                Pindah ke Cabang Ini
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Sayurbox-Style Collapsible Product Accordions --}}
                    <div class="border-t border-[#171A18]/8 divide-y divide-[#171A18]/8">
                        {{-- 1. Deskripsi Produk (Bisa Buka & Tutup) --}}
                        <div>
                            <button
                                type="button"
                                @click="openDesc = !openDesc"
                                :aria-expanded="openDesc"
                                class="w-full py-3.5 flex items-center justify-between gap-3 text-left cursor-pointer group"
                            >
                                <span class="text-sm font-bold text-[#171A18] group-hover:text-[#1B6B42] transition-colors">Deskripsi Produk</span>
                                <x-lucide-chevron-down
                                    class="w-4 h-4 text-[#58605B] shrink-0 transition-transform duration-200"
                                    ::class="openDesc ? 'rotate-180 text-[#1B6B42]' : ''"
                                />
                            </button>
                            <div x-show="openDesc" x-cloak class="pb-4 space-y-4">
                                <p class="text-sm text-[#58605B] leading-relaxed">{{ $product->description }}</p>

                                <dl class="divide-y divide-[#171A18]/8 border-t border-[#171A18]/8 text-xs">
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
                                        <dd class="font-bold {{ $isSoldHere && $stock > 0 ? 'text-[#1B6B42]' : 'text-[#C8322B]' }}">
                                            @if(! $isSoldHere)
                                                Tidak dijual di cabang ini
                                            @elseif($stock > 0)
                                                Tersedia ({{ $stock }})
                                            @else
                                                Stok habis
                                            @endif
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        {{-- 2. Cara Penyimpanan & Kesegaran --}}
                        <div>
                            <button
                                type="button"
                                @click="openStorage = !openStorage"
                                :aria-expanded="openStorage"
                                class="w-full py-3.5 flex items-center justify-between gap-3 text-left cursor-pointer group"
                            >
                                <span class="text-sm font-bold text-[#171A18] group-hover:text-[#1B6B42] transition-colors">Cara Penyimpanan &amp; Kesegaran</span>
                                <x-lucide-chevron-down
                                    class="w-4 h-4 text-[#58605B] shrink-0 transition-transform duration-200"
                                    ::class="openStorage ? 'rotate-180 text-[#1B6B42]' : ''"
                                />
                            </button>
                            <div x-show="openStorage" x-cloak class="pb-4 text-xs text-[#58605B] leading-relaxed space-y-1.5">
                                <p>Simpan di kulkas suhu chiller (2–4°C) segera setelah diterima agar kesegaran dan nutrisi tetap terjaga.</p>
                                <p>Seluruh produk segar TaniKita disimpan di ruang pendingin 4°C sebelum dikirim.</p>
                            </div>
                        </div>

                        {{-- 3. Info Pengiriman & Garansi --}}
                        <div>
                            <button
                                type="button"
                                @click="openShipping = !openShipping"
                                :aria-expanded="openShipping"
                                class="w-full py-3.5 flex items-center justify-between gap-3 text-left cursor-pointer group"
                            >
                                <span class="text-sm font-bold text-[#171A18] group-hover:text-[#1B6B42] transition-colors">Pengiriman &amp; Garansi Segar</span>
                                <x-lucide-chevron-down
                                    class="w-4 h-4 text-[#58605B] shrink-0 transition-transform duration-200"
                                    ::class="openShipping ? 'rotate-180 text-[#1B6B42]' : ''"
                                />
                            </button>
                            <div x-show="openShipping" x-cloak class="pb-4 text-xs text-[#58605B] leading-relaxed space-y-1.5">
                                <p>Dikirim dari <strong class="text-[#171A18]">{{ $store?->name }}</strong> dalam 60–90 menit via TaniExpress Instan, atau pilih slot Terjadwal Same-Day.</p>
                                <p>Jika produk diterima dalam kondisi tidak segar, laporkan pada hari yang sama ke CS TaniKita untuk penggantian.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Column 3 (3/12): Sticky Purchase Box --}}
                <aside class="lg:col-span-3 lg:sticky lg:top-24 bg-white rounded-2xl border border-[#171A18]/10 p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-[#171A18]">Atur jumlah</h2>
                        <span class="text-xs font-semibold {{ $isSoldHere && $stock > 0 ? 'text-[#1B6B42]' : 'text-[#C8322B]' }}">
                            {{ $isSoldHere && $stock > 0 ? "Stok: {$stock}" : 'Habis' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3 pb-3 border-b border-[#171A18]/8">
                        <img :src="images[0]" src="{{ $galleryUrls[0] }}" alt="" class="w-11 h-11 rounded-lg object-cover bg-[#F6F7F5] shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#171A18] truncate" x-text="active.label">{{ $defaultVariant['label'] }}</div>
                            <div class="text-[11px] text-[#58605B]" x-text="`${qty} × ${active.label} (${totalLabel})`"></div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="inline-flex items-center border border-[#171A18]/15 rounded-xl bg-white">
                            <button type="button" aria-label="Kurangi jumlah" @click="qty = Math.max(1, qty - 1)" class="w-9 h-9 font-bold text-[#171A18] hover:bg-[#F6F7F5] rounded-l-xl cursor-pointer">−</button>
                            <label for="pdp-qty" class="sr-only">Jumlah pembelian</label>
                            <input id="pdp-qty" type="number" x-model.number="qty" min="1" max="{{ max(1, $stock) }}" class="w-11 text-center text-sm font-extrabold outline-none tabular-nums">
                            <button type="button" aria-label="Tambah jumlah" @click="qty = Math.min({{ max(1, $stock) }}, qty + 1)" class="w-9 h-9 font-bold text-[#1B6B42] hover:bg-[#EFF8F3] rounded-r-xl cursor-pointer">+</button>
                        </div>

                        <div class="text-right">
                            <div class="text-[11px] text-[#58605B]">Subtotal</div>
                            <div class="text-base font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(active.effective_price * qty)"></div>
                        </div>
                    </div>

                    @if(auth()->check() && auth()->user()->isStaff())
                        <div class="rounded-xl bg-[#F6F7F5] border border-[#171A18]/10 px-3.5 py-3 text-xs text-[#58605B]">
                            Mode Pratinjau Tim Internal — transaksi belanja dinonaktifkan untuk akun staff.
                        </div>
                    @else
                        <div class="space-y-2.5 pt-1">
                            <button
                                type="button"
                                @disabled($stock <= 0)
                                @click="$store.cart.add({{ $product->id }}, qty, active.id)"
                                class="tk-btn w-full h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:bg-gray-200 disabled:text-gray-400 text-white font-bold text-sm inline-flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <x-lucide-shopping-cart class="w-4 h-4 shrink-0" />
                                <span>{{ $stock > 0 ? '+ Keranjang' : 'Stok Habis' }}</span>
                            </button>

                            <button
                                type="button"
                                @disabled($stock <= 0)
                                @click="$store.cart.buyNow({{ $product->id }}, qty, active.id)"
                                class="tk-btn w-full h-11 rounded-xl border border-[#1B6B42] bg-white hover:bg-[#EFF8F3] disabled:border-gray-200 disabled:text-gray-400 text-[#1B6B42] font-bold text-sm inline-flex items-center justify-center cursor-pointer"
                            >
                                <span>{{ $stock > 0 ? 'Beli Langsung' : 'Habis' }}</span>
                            </button>
                        </div>
                    @endif

                    <template x-if="$store.cart.qtyOf({{ $product->id }}, active.id) > 0">
                        <div class="pt-3 border-t border-[#171A18]/8 flex items-center justify-between text-xs">
                            <span class="text-[#58605B]">
                                Di keranjang: <strong class="text-[#1B6B42]" x-text="$store.cart.qtyOf({{ $product->id }}, active.id)"></strong>
                            </span>
                            <button type="button" @click="$store.cart.openDrawer()" class="font-bold text-[#1B6B42] hover:underline cursor-pointer">
                                Lihat Keranjang
                            </button>
                        </div>
                    </template>

                    <div class="pt-3 border-t border-[#171A18]/8 space-y-2 text-[11px] text-[#58605B]">
                        <div class="flex items-center gap-2">
                            <x-lucide-store class="w-3.5 h-3.5 text-[#1B6B42] shrink-0" />
                            <span class="truncate">{{ $store?->name }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-lucide-truck class="w-3.5 h-3.5 text-[#1B6B42] shrink-0" />
                            <span>Estimasi tiba 60–90 menit</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-lucide-shield-check class="w-3.5 h-3.5 text-[#1B6B42] shrink-0" />
                            <span>Garansi kesegaran TaniKita</span>
                        </div>
                    </div>
                </aside>
            </div>

            {{-- Frequently Bought Together Shelf --}}
            @if(($frequentlyBought ?? collect())->isNotEmpty())
                <div class="mt-10 bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h2 class="text-lg font-extrabold text-[#171A18]">Sering Dibeli Bersama</h2>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($frequentlyBought as $rec)
                            <div class="flex flex-col gap-1.5">
                                <x-product-card :product="$rec['product']" :store="$store" />
                                <span class="text-[11px] text-[#58605B] px-1 truncate">{{ $rec['reason'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($relatedProducts->isNotEmpty())
                <div class="mt-10">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <h2 class="text-lg sm:text-xl font-extrabold tracking-[-0.02em] text-[#171A18]">Produk Serupa</h2>
                        <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}" class="inline-flex items-center gap-1 text-xs sm:text-sm font-bold text-[#1B6B42] hover:underline">
                            <span>Lihat semua</span>
                            <x-lucide-arrow-right class="w-4 h-4" />
                        </a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                        @foreach($relatedProducts as $rel)
                            <x-product-card :product="$rel" :store="$store" />
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
