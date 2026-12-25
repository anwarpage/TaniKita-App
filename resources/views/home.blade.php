@extends('layouts.app')

@section('title', 'TaniKita: Belanja Sayur Panen Pagi, Sembako & Kebutuhan Harian')

@section('content')
    @php
        $heroSlides = [
            [
                'type' => 'welcome',
                'badge' => 'Gratis ongkir min. Rp '.number_format(($store?->free_delivery_min ?? 100000) / 1000, 0, ',', '.').'rb',
                'title' => 'Panen Pagi & Sembako Harian Tiba 60–90 Menit',
                'subtitle' => 'Sayur segar, daging dingin, susu, dan sembako langsung dari '.($store?->name ?? 'gerai terdekat').'.',
                'cta' => 'Belanja Sekarang',
                'url' => route('catalog'),
                'voucher' => null,
                'img' => asset('images/brand/hero.jpg'),
                'bg' => 'from-[#135031] via-[#1B6B42] to-[#237E4F]',
                'items' => [],
            ],
        ];

        foreach (($campaigns ?? collect())->take(2) as $camp) {
            $previewItems = $camp->products->take(3)->map(function ($p) use ($store) {
                $variants = $p->variantsForClient($store?->id);
                $def = collect($variants)->firstWhere('is_default', true) ?? $variants[0];

                return [
                    'name' => $p->name,
                    'price' => (int) ($def['effective_price'] ?? $p->effective_price),
                    'original_price' => (int) ($def['price'] ?? $p->price),
                    'img' => asset($p->image ?? 'images/products/tomat.webp'),
                    'url' => route('product.show', $p->slug),
                ];
            })->values()->all();

            $heroSlides[] = [
                'type' => 'catalog',
                'badge' => $camp->badge_text ?: 'Promo '.$camp->code,
                'title' => $camp->title,
                'subtitle' => $camp->subtitle ?: 'Harga spesial dari '.$store?->name,
                'cta' => 'Lihat Promo '.$camp->code,
                'url' => route('promo.show', $camp->slug),
                'voucher' => $camp->voucher_code,
                'img' => null,
                'bg' => $camp->theme_gradient ?: 'from-[#135031] via-[#1B6B42] to-[#237E4F]',
                'items' => $previewItems,
            ];
        }

        $flashPreviews = $flashSaleProducts->take(3)->map(function ($p) use ($store) {
            $variants = $p->variantsForClient($store?->id);
            $def = collect($variants)->firstWhere('is_default', true) ?? $variants[0];

            return [
                'name' => $p->name,
                'price' => (int) ($def['effective_price'] ?? $p->effective_price),
                'original_price' => (int) ($def['price'] ?? $p->price),
                'img' => asset($p->image ?? 'images/products/tomat.webp'),
                'url' => route('product.show', $p->slug),
            ];
        })->values()->all();

        $heroSlides[] = [
            'type' => 'catalog',
            'badge' => 'Tebus Segar Sore · 17.00–20.00 WITA',
            'title' => 'Diskon Panen Hari Ini di '.($store?->name ?? 'Gerai Terdekat'),
            'subtitle' => 'Potongan harga produk segar dan harian setiap sore dengan stok real-time.',
            'cta' => 'Belanja Tebus Sore',
            'url' => route('catalog', ['flash_sale' => 1]),
            'voucher' => null,
            'img' => null,
            'bg' => 'from-[#171A18] via-[#262B28] to-[#1B4332]',
            'items' => $flashPreviews,
        ];
    @endphp

    <script>
        window.tanikitaHeroCarousel = function () {
            const slides = @json($heroSlides) || [];
            const trackSlides = slides.length > 1
                ? [slides[slides.length - 1], ...slides, slides[0]]
                : slides;

            return {
                slides,
                trackSlides,
                pos: slides.length > 1 ? 1 : 0,
                animate: true,
                isTransitioning: false,
                unlockTimer: null,
                timer: null,
                touchStartX: 0,
                touchEndX: 0,
                get active() {
                    if (this.slides.length <= 1) return 0;
                    if (this.pos <= 0) return this.slides.length - 1;
                    if (this.pos >= this.slides.length + 1) return 0;
                    return this.pos - 1;
                },
                init() { this.start(); },
                start() {
                    this.stop();
                    if (this.slides.length <= 1) return;
                    this.timer = setInterval(() => this.next(), 5400);
                },
                stop() {
                    if (this.timer) { clearInterval(this.timer); this.timer = null; }
                },
                snapIfClone() {
                    if (this.slides.length <= 1) return;
                    if (this.pos >= this.slides.length + 1) {
                        this.animate = false;
                        this.pos = 1;
                    } else if (this.pos <= 0) {
                        this.animate = false;
                        this.pos = this.slides.length;
                    }
                },
                onTransitionEnd(event) {
                    if (event.target !== event.currentTarget) return;
                    clearTimeout(this.unlockTimer);
                    this.isTransitioning = false;
                    this.snapIfClone();
                },
                step(delta) {
                    if (this.slides.length <= 1 || this.isTransitioning) return;
                    this.isTransitioning = true;
                    this.animate = true;
                    this.pos += delta;
                    clearTimeout(this.unlockTimer);
                    this.unlockTimer = setTimeout(() => {
                        this.isTransitioning = false;
                        this.snapIfClone();
                    }, 600);
                },
                goTo(index) {
                    clearTimeout(this.unlockTimer);
                    this.isTransitioning = false;
                    this.animate = true;
                    this.pos = this.slides.length > 1 ? index + 1 : 0;
                    this.start();
                },
                next(resetTimer = false) { this.step(1); if (resetTimer) this.start(); },
                prev(resetTimer = false) { this.step(-1); if (resetTimer) this.start(); },
                onTouchStart(e) { this.stop(); this.touchStartX = e.changedTouches[0].screenX; },
                onTouchEnd(e) {
                    this.touchEndX = e.changedTouches[0].screenX;
                    const diff = this.touchStartX - this.touchEndX;
                    if (Math.abs(diff) > 40) { diff > 0 ? this.next() : this.prev(); }
                    this.start();
                },
                rupiah(n) { return window.formatRupiah(n); },
            };
        };
    </script>

    {{-- 1. Hero Promo Carousel & Ecosystem Quick Tiles --}}
    <section class="bg-[#F6F7F5] pt-4 pb-6 border-b border-[#171A18]/8">
        <div class="tk-wrap">
            <div class="grid lg:grid-cols-12 gap-3.5 items-stretch">
                {{-- Main Promo Carousel --}}
                <div
                    class="lg:col-span-8 relative rounded-2xl overflow-hidden isolate bg-[#135031] h-[250px] sm:h-[296px] lg:h-[312px] select-none group"
                    x-data="tanikitaHeroCarousel()"
                    @mouseenter="stop()"
                    @mouseleave="start()"
                    @touchstart.passive="onTouchStart($event)"
                    @touchend.passive="onTouchEnd($event)"
                >
                    <div
                        class="flex h-full will-change-transform"
                        :class="animate ? 'transition-transform duration-500 ease-out' : 'transition-none'"
                        :style="'transform: translate3d(-' + (pos * 100) + '%, 0, 0)'"
                        @transitionend="onTransitionEnd($event)"
                    >
                        <template x-for="(slide, idx) in trackSlides" :key="idx">
                            <div
                                class="min-w-full w-full shrink-0 h-full overflow-hidden bg-gradient-to-r grid grid-cols-12 items-center relative"
                                :class="slide.type === 'welcome' ? slide.bg : (slide.bg + ' px-5 sm:px-8 py-5 gap-4')"
                            >
                                <div
                                    class="text-white z-10 flex flex-col justify-center"
                                    :class="slide.type === 'welcome' ? 'col-span-8 sm:col-span-7 p-5 sm:p-8' : 'col-span-12 sm:col-span-7'"
                                >
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-white/15 backdrop-blur-xs text-[11px] font-semibold" x-text="slide.badge"></span>
                                        <template x-if="slide.voucher">
                                            <span class="inline-block px-2 py-0.5 rounded-md bg-amber-300 text-[#171A18] text-[11px] font-extrabold font-mono" x-text="slide.voucher"></span>
                                        </template>
                                    </div>
                                    <h1 class="text-[20px] sm:text-[26px] lg:text-[28px] font-extrabold tracking-[-0.025em] leading-[1.15] mt-2.5" x-text="slide.title"></h1>
                                    <p class="hidden sm:block text-[13px] text-white/85 mt-2 max-w-md leading-relaxed line-clamp-2" x-text="slide.subtitle"></p>
                                    <div class="mt-4 flex flex-wrap items-center gap-2">
                                        <a :href="slide.url" class="inline-flex items-center gap-1.5 px-4 sm:px-5 h-9 sm:h-10 rounded-xl bg-white text-[#171A18] hover:bg-emerald-50 text-xs sm:text-[13px] font-bold shadow-xs transition">
                                            <span x-text="slide.cta"></span>
                                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                        </a>
                                        <template x-if="slide.voucher">
                                            <button
                                                type="button"
                                                @click="navigator.clipboard?.writeText(slide.voucher); $store.toast.show('Kode ' + slide.voucher + ' disalin')"
                                                class="px-3 h-9 sm:h-10 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer transition"
                                            >Salin Kode</button>
                                        </template>
                                    </div>
                                </div>

                                <template x-if="slide.type === 'welcome'">
                                    <div class="col-span-4 sm:col-span-5 h-full relative overflow-hidden">
                                        <img :src="slide.img" :alt="slide.title" class="w-full h-full object-cover opacity-92 transition-transform duration-700" :class="pos === idx ? 'scale-100' : 'scale-105'">
                                        <div class="absolute inset-0 bg-gradient-to-r from-black/30 via-transparent to-transparent"></div>
                                    </div>
                                </template>

                                <template x-if="slide.type !== 'welcome'">
                                    <div class="hidden sm:grid sm:col-span-5 grid-cols-3 gap-2 z-10">
                                        <template x-for="(prod, pIdx) in (slide.items || [])" :key="pIdx">
                                            <a :href="prod.url" class="bg-white rounded-xl p-2 shadow-sm hover:-translate-y-0.5 transition flex flex-col">
                                                <div class="aspect-square rounded-lg overflow-hidden bg-[#F4F6F5]">
                                                    <img :src="prod.img" :alt="prod.name" class="w-full h-full object-cover">
                                                </div>
                                                <div class="text-[10px] font-bold text-[#171A18] line-clamp-1 mt-1.5" x-text="prod.name"></div>
                                                <div class="text-[11px] font-extrabold text-[#D45218] tabular-nums mt-0.5" x-text="rupiah(prod.price)"></div>
                                            </a>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <button
                        type="button"
                        aria-label="Slide sebelumnya"
                        @click="prev(true)"
                        class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md items-center justify-center transition opacity-0 group-hover:opacity-100 cursor-pointer"
                    ><x-lucide-chevron-left class="w-5 h-5" /></button>
                    <button
                        type="button"
                        aria-label="Slide berikutnya"
                        @click="next(true)"
                        class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md items-center justify-center transition opacity-0 group-hover:opacity-100 cursor-pointer"
                    ><x-lucide-chevron-right class="w-5 h-5" /></button>

                    <div class="absolute bottom-3.5 left-5 sm:left-8 z-20 flex items-center gap-1.5">
                        <template x-for="(slide, idx) in slides" :key="idx">
                            <button
                                type="button"
                                :aria-label="'Slide ' + (idx + 1)"
                                @click="goTo(idx)"
                                :class="active === idx ? 'w-6 bg-white' : 'w-2 bg-white/45 hover:bg-white/75'"
                                class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Right 2 Stacked Cards --}}
                <div class="lg:col-span-4 grid grid-cols-2 lg:grid-cols-1 gap-3.5">
                    <a href="{{ route('tanibox.index') }}" class="tk-card rounded-2xl bg-white border border-[#171A18]/10 p-4 sm:p-5 flex items-center justify-between gap-3 group">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#1B6B42]">Langganan TaniBox</div>
                            <div class="text-sm sm:text-[15px] font-extrabold text-[#171A18] group-hover:text-[#1B6B42] mt-1 leading-snug">
                                4× kirim panen pagi tanpa ongkir
                            </div>
                            <div class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] mt-2">
                                <span>Mulai Rp 299rb/bln</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </div>
                        </div>
                        <img src="{{ asset('images/products/paket-sop.jpg') }}" alt="TaniBox" class="hidden sm:block w-18 h-18 rounded-xl object-cover shrink-0">
                    </a>

                    <a href="{{ route('b2b.index') }}" class="tk-card rounded-2xl bg-[#171A18] text-white p-4 sm:p-5 flex items-center justify-between gap-3 group">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-emerald-300">TaniB2B Grosir</div>
                            <div class="text-sm sm:text-[15px] font-extrabold text-white mt-1 leading-snug">
                                Pasokan kafe &amp; resto dengan tempo NET 14
                            </div>
                            <div class="inline-flex items-center gap-1 text-xs font-bold text-emerald-300 mt-2">
                                <span>Buka Portal B2B</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </div>
                        </div>
                        <img src="{{ asset('images/products/ultramilk-uht.jpg') }}" alt="TaniB2B" class="hidden sm:block w-18 h-18 rounded-xl object-cover shrink-0 opacity-90">
                    </a>
                </div>
            </div>

            {{-- 2. Category Icon Rail --}}
            <div class="mt-4 bg-white rounded-2xl border border-[#171A18]/8 p-3 sm:p-4">
                <div class="flex lg:grid lg:grid-cols-12 gap-2 overflow-x-auto no-scrollbar">
                    @foreach($categories as $category)
                        @php $thumbnailPath = $category->thumbnailPath(); @endphp
                        <a
                            href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                            title="{{ $category->name }}"
                            class="group shrink-0 w-[72px] lg:w-auto flex flex-col items-center text-center gap-1.5 py-1 rounded-xl hover:bg-[#F6F7F5] transition-colors"
                        >
                            <div class="w-12 h-12 rounded-full overflow-hidden {{ $category->tintClass() }} border border-[#171A18]/8 flex items-center justify-center">
                                @if($thumbnailPath)
                                    <img src="{{ asset($thumbnailPath) }}" alt="{{ $category->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform">
                                @elseif($category->layer === 'fresh')
                                    <x-lucide-leaf class="w-5 h-5 text-[#1B6B42]" />
                                @elseif($category->layer === 'value_added')
                                    <x-lucide-utensils class="w-5 h-5 text-[#1B6B42]" />
                                @else
                                    <x-lucide-shopping-basket class="w-5 h-5 text-[#1B6B42]" />
                                @endif
                            </div>
                            <span class="text-[11px] font-semibold text-[#171A18] group-hover:text-[#1B6B42] leading-tight line-clamp-1">{{ $category->shortLabel() }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- 3. E-Commerce Coupon Voucher Strip --}}
            @if(($publicVouchers ?? collect())->isNotEmpty())
                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <h2 class="text-sm font-extrabold text-[#171A18]">Voucher Belanja Tersedia</h2>
                        <span class="text-xs text-[#58605B]">Salin kode dan gunakan saat checkout</span>
                    </div>
                    <div class="flex lg:grid lg:grid-cols-4 gap-3 overflow-x-auto no-scrollbar pb-1">
                        @foreach($publicVouchers as $v)
                            <div class="shrink-0 w-[290px] sm:w-[310px] lg:w-auto">
                                <x-voucher-card :voucher="$v" notch-bg="bg-[#F6F7F5]" />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- 4. Shelf 1: Tebus Segar Sore --}}
    @if($flashSaleProducts->isNotEmpty())
        <section
            class="bg-[#FFF9F7] border-b border-[#171A18]/8 py-8 sm:py-10"
            x-data="{
                display: '00:00:00',
                tick() {
                    const now = new Date();
                    const target = new Date(now);
                    target.setHours(20, 0, 0, 0);
                    if (now >= target) target.setDate(target.getDate() + 1);
                    const diff = Math.max(0, Math.floor((target - now) / 1000));
                    const h = String(Math.floor(diff / 3600)).padStart(2, '0');
                    const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                    const s = String(diff % 60).padStart(2, '0');
                    this.display = `${h}:${m}:${s}`;
                }
            }"
            x-init="tick(); setInterval(() => tick(), 1000)"
        >
            <div class="tk-wrap">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Tebus Segar Sore</h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#C8322B] text-white text-xs font-bold tabular-nums">
                            <span>Berakhir</span>
                            <span x-text="display"></span>
                        </span>
                    </div>
                    <a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="inline-flex items-center gap-1 text-[13px] font-bold text-[#C8322B] hover:underline">
                        <span>Lihat semua</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($flashSaleProducts as $product)
                        <x-product-card :product="$product" :store="$store" :show-urgency="true" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Personalized Shelf: Pilihan Untuk Anda --}}
    @if(($mlRecommendations ?? collect())->isNotEmpty())
        @php
            $isPersonalizedShelf = auth()->check()
                || $mlRecommendations->contains(fn ($r) => in_array($r['signal'] ?? '', ['repeat_purchase', 'personalized_match', 'co_purchase', 'basket_complement'], true));
        @endphp
        <section class="bg-white py-8 sm:py-10 border-b border-[#171A18]/8">
            <div class="tk-wrap">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Pilihan Untuk Anda</h2>
                        <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">
                            {{ $isPersonalizedShelf
                                ? 'Disesuaikan dengan riwayat dan keranjang belanja Anda di '.($store?->name ?? 'gerai aktif').'.'
                                : 'Produk yang paling sering dibeli di '.($store?->name ?? 'gerai aktif').'.' }}
                        </p>
                    </div>
                    <a href="{{ route('catalog') }}" class="inline-flex items-center gap-1 text-[13px] font-bold text-[#1B6B42] hover:underline shrink-0">
                        <span>Jelajahi katalog</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($mlRecommendations as $rec)
                        <div class="flex flex-col gap-1.5">
                            <x-product-card :product="$rec['product']" :store="$store" />
                            <span class="text-[11px] text-[#58605B] px-1 truncate">{{ $rec['reason'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Shelf 2: Sembako & Kebutuhan Rumah Tangga --}}
    @if($dailyNeedsProducts->isNotEmpty())
        <section class="bg-[#F6F7F5] py-8 sm:py-10 border-b border-[#171A18]/8">
            <div class="tk-wrap">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Susu, Minyak &amp; Sembako Harian</h2>
                        <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">Stok siap kirim dari {{ $store?->name }}.</p>
                    </div>
                    <a href="{{ route('catalog', ['lapis' => 'daily_needs']) }}" class="inline-flex items-center gap-1 text-[13px] font-bold text-[#1B6B42] hover:underline shrink-0">
                        <span>Lihat semua</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($dailyNeedsProducts as $product)
                        <x-product-card :product="$product" :store="$store" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Shelf 3: Panen Pagi & Protein Segar --}}
    <section class="bg-white py-8 sm:py-10 border-b border-[#171A18]/8" x-data="{ filter: 'all' }">
        <div class="tk-wrap">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Panen Pagi &amp; Protein Segar</h2>
                    <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">Langsung dari chiller 4°C {{ $store?->name }}.</p>
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    @foreach([
                        'all' => 'Semua',
                        'sayuran' => 'Sayuran',
                        'buah-buahan' => 'Buah',
                        'daging-unggas' => 'Daging',
                        'ikan-seafood' => 'Seafood',
                        'siap-masak-umkm' => 'Siap Masak',
                    ] as $slug => $label)
                        <button
                            type="button"
                            @click="filter = '{{ $slug }}'"
                            :class="filter === '{{ $slug }}' ? 'bg-[#171A18] text-white' : 'bg-[#F6F7F5] text-[#171A18] hover:bg-[#EFF8F3] hover:text-[#135031]'"
                            class="px-3.5 h-8 rounded-full text-xs font-bold cursor-pointer transition-colors shrink-0"
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                @foreach($freshProducts as $product)
                    <div x-show="filter === 'all' || filter === '{{ $product->category?->slug }}'">
                        <x-product-card :product="$product" :store="$store" />
                    </div>
                @endforeach
            </div>

            <div class="mt-8 text-center">
                <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center justify-center gap-1.5 px-6 h-10 rounded-xl border border-[#171A18]/20 bg-white hover:border-[#1B6B42] text-[#171A18] hover:text-[#1B6B42] text-[13px] font-bold">
                    <span>Jelajahi Seluruh Katalog</span>
                    <x-lucide-arrow-right class="w-4 h-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- 8. Store Network Strip --}}
    <section id="gerai-cabang" class="bg-[#F6F7F5] py-8">
        <div class="tk-wrap">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-[#171A18]">Gerai TaniKita di Banjarbakula</h2>
                    <p class="text-xs text-[#58605B] mt-0.5">{{ ($allStores ?? collect())->count() }} lokasi aktif untuk pesan antar dan ambil di tempat.</p>
                </div>
                <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] hover:underline shrink-0">
                    <span>Lihat peta semua gerai</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </a>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach(($allStores ?? collect())->take(4) as $st)
                    <div class="p-4 rounded-2xl border {{ $store?->id === $st->id ? 'border-[#1B6B42] bg-[#EFF8F3]/60' : 'border-[#171A18]/10 bg-white' }} flex flex-col justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-semibold text-[#1B6B42]">{{ $st->region ?: $st->city }}</div>
                            <div class="font-bold text-[#171A18] text-sm mt-0.5">{{ $st->name }}</div>
                            <p class="text-xs text-[#58605B] mt-1 line-clamp-1">{{ $st->address }}</p>
                        </div>
                        @if($store?->id !== $st->id)
                            <form action="{{ route('store.switch') }}" method="POST">
                                @csrf
                                <input type="hidden" name="store_id" value="{{ $st->id }}">
                                <button type="submit" class="w-full h-8 rounded-lg border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] hover:text-[#1B6B42] cursor-pointer transition-colors">
                                    Pilih Gerai
                                </button>
                            </form>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42]">
                                <x-lucide-check class="w-3.5 h-3.5" />
                                <span>Gerai Aktif</span>
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
