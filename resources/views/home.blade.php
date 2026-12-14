@extends('layouts.app')

@section('title', 'TaniKita: Belanja Sayur Panen Pagi, Sembako & Pasokan B2B Kalimantan Selatan')

@section('content')
    @php
        $categoryVisuals = [
            'sayuran' => ['img' => 'images/products/bayam.webp', 'tint' => 'bg-[#EAF5EE]', 'short' => 'Sayuran'],
            'buah-buahan' => ['img' => 'images/products/apel.webp', 'tint' => 'bg-[#FDF1EB]', 'short' => 'Buah'],
            'daging-unggas' => ['img' => 'images/products/daging-sapi.jpg', 'tint' => 'bg-[#FBECEB]', 'short' => 'Daging'],
            'ikan-seafood' => ['img' => 'images/products/udang-vaname.jpg', 'tint' => 'bg-[#EBF3FA]', 'short' => 'Seafood'],
            'telur-tahu-tempe' => ['img' => 'images/products/telur-omega.jpg', 'tint' => 'bg-[#FBF4E4]', 'short' => 'Telur & Tahu'],
            'bumbu-rempah' => ['img' => 'images/products/cabai-rawit.jpg', 'tint' => 'bg-[#FCEEE9]', 'short' => 'Bumbu'],
            'susu-olahan' => ['img' => 'images/products/ultramilk-uht.jpg', 'tint' => 'bg-[#EBF4FB]', 'short' => 'Susu & Dairy'],
            'sembako-minyak' => ['img' => 'images/products/bimoli-pouch.jpg', 'tint' => 'bg-[#FCF6E3]', 'short' => 'Sembako'],
            'beras-biji' => ['img' => 'images/products/beras-sak.jpg', 'tint' => 'bg-[#EFF5EC]', 'short' => 'Beras'],
            'mi-makanan-kering' => ['img' => 'images/products/indomie-goreng.jpg', 'tint' => 'bg-[#FFF3E6]', 'short' => 'Mi & Kering'],
            'minuman-kopi-teh' => ['img' => 'images/products/kapal-api.jpg', 'tint' => 'bg-[#F3EFEA]', 'short' => 'Minuman'],
            'siap-masak-umkm' => ['img' => 'images/products/paket-sop.jpg', 'tint' => 'bg-[#EDF6F0]', 'short' => 'Siap Masak'],
        ];

        $heroSlides = [
            [
                'badge' => 'GRATIS ONGKIR MIN. RP '.number_format(($store?->free_delivery_min ?? 100000) / 1000, 0, ',', '.').'RB',
                'title' => 'Panen Pagi & Sembako Harian Tiba 60–90 Menit',
                'subtitle' => 'Belanja sayur hidroponik, daging dingin, Ultra Milk, Bimoli & beras langsung dari '.($store?->name ?? 'gerai terdekat').'.',
                'cta' => 'Belanja Sekarang',
                'url' => route('catalog'),
                'img' => asset('images/brand/hero.jpg'),
                'bg' => 'from-[#135031] via-[#1B6B42] to-[#237E4F]',
            ],
            [
                'badge' => 'TEBUS SEGAR SORE · 17.00 – 20.00 WITA',
                'title' => 'Diskon Panen Hari Ini Hingga 35%',
                'subtitle' => 'Sayur segar, buah pilihan, dan paket siap masak harga hemat setiap sore tanpa sisa pangan.',
                'cta' => 'Buruan Tebus Sore',
                'url' => route('catalog', ['flash_sale' => 1]),
                'img' => asset('images/products/buah-potong.jpg'),
                'bg' => 'from-[#9E231D] via-[#C8322B] to-[#D95525]',
            ],
            [
                'badge' => 'TANIBOX LANGGANAN BULANAN · 100% IN-APP',
                'title' => '4× Kirim Sayur & Buah Segar Sebulan Penuh',
                'subtitle' => 'Bayar sekali di aplikasi, gratis ongkir setiap pekan, mulai Rp 299.000/bulan.',
                'cta' => 'Pilih Paket TaniBox',
                'url' => route('tanibox.index'),
                'img' => asset('images/products/paket-sop.jpg'),
                'bg' => 'from-[#103E26] via-[#175B38] to-[#1F7347]',
            ],
            [
                'badge' => 'TANIKITA BISNIS (B2B HORECA)',
                'title' => 'Harga Grosir & Kirim Subuh 05:30 untuk Usaha Anda',
                'subtitle' => 'Portal Purchase Order cepat dengan diskon tier, MOQ fleksibel, dan Faktur Tempo NET 7/14 hari.',
                'cta' => 'Buka Portal B2B',
                'url' => route('b2b.index'),
                'img' => asset('images/products/beras-sak.jpg'),
                'bg' => 'from-[#171A18] via-[#262B28] to-[#1B4332]',
            ],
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
                    if (this.slides.length <= 1) {
                        return 0;
                    }
                    if (this.pos <= 0) {
                        return this.slides.length - 1;
                    }
                    if (this.pos >= this.slides.length + 1) {
                        return 0;
                    }
                    return this.pos - 1;
                },
                init() {
                    this.start();
                },
                start() {
                    this.stop();
                    if (this.slides.length <= 1) {
                        return;
                    }
                    this.timer = setInterval(() => {
                        this.next();
                    }, 5200);
                },
                stop() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },
                snapIfClone() {
                    if (this.slides.length <= 1) {
                        return;
                    }
                    if (this.pos >= this.slides.length + 1) {
                        this.animate = false;
                        this.pos = 1;
                    } else if (this.pos <= 0) {
                        this.animate = false;
                        this.pos = this.slides.length;
                    }
                },
                onTransitionEnd(event) {
                    if (event.target !== event.currentTarget) {
                        return;
                    }
                    clearTimeout(this.unlockTimer);
                    this.isTransitioning = false;
                    this.snapIfClone();
                },
                step(delta) {
                    if (this.slides.length <= 1 || this.isTransitioning) {
                        return;
                    }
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
                next(resetTimer = false) {
                    this.step(1);
                    if (resetTimer) {
                        this.start();
                    }
                },
                prev(resetTimer = false) {
                    this.step(-1);
                    if (resetTimer) {
                        this.start();
                    }
                },
                onTouchStart(e) {
                    this.stop();
                    this.touchStartX = e.changedTouches[0].screenX;
                },
                onTouchEnd(e) {
                    this.touchEndX = e.changedTouches[0].screenX;
                    const diff = this.touchStartX - this.touchEndX;
                    if (Math.abs(diff) > 40) {
                        if (diff > 0) {
                            this.next();
                        } else {
                            this.prev();
                        }
                    }
                    this.start();
                },
            };
        };
    </script>

    {{-- 1. E-Commerce Promo Hero (Blibli × Indogrosir × Segari × Sayurbox) --}}
    <section class="bg-[#F6F7F5] pt-4 pb-5 border-b border-[#171A18]/8">
        <div class="tk-wrap">
            <div class="grid lg:grid-cols-12 gap-3.5 items-stretch">
                {{-- Main Wide Promo Banner Carousel (8/12) with Smooth Horizontal Slide Track --}}
                <div
                    class="lg:col-span-8 relative rounded-2xl overflow-hidden shadow-xs h-[230px] sm:h-[285px] lg:h-[305px] select-none group"
                    x-data="tanikitaHeroCarousel()"
                    @mouseenter="stop()"
                    @mouseleave="start()"
                    @touchstart.passive="onTouchStart($event)"
                    @touchend.passive="onTouchEnd($event)"
                >
                    <div
                        class="flex h-full will-change-transform"
                        :class="animate ? 'transition-transform duration-500 ease-out' : 'transition-none'"
                        :style="'transform: translateX(-' + (pos * 100) + '%)'"
                        @transitionend="onTransitionEnd($event)"
                    >
                        <template x-for="(slide, idx) in trackSlides" :key="idx">
                            <div
                                class="w-full shrink-0 h-full bg-gradient-to-r grid grid-cols-12 items-center relative"
                                :class="slide.bg"
                            >
                                <div class="col-span-8 sm:col-span-7 p-5 sm:p-8 text-white z-10 flex flex-col justify-center">
                                    <span class="inline-block self-start px-2.5 py-0.5 rounded-md bg-white/15 backdrop-blur-xs text-[10px] sm:text-[11px] font-extrabold tracking-wide" x-text="slide.badge"></span>
                                    <h1 class="text-[20px] sm:text-[28px] lg:text-[30px] font-extrabold tracking-[-0.025em] leading-[1.15] mt-2.5" x-text="slide.title"></h1>
                                    <p class="hidden sm:block text-[13px] text-white/85 mt-2 max-w-md leading-relaxed" x-text="slide.subtitle"></p>
                                    <div class="mt-4">
                                        <a :href="slide.url" class="inline-flex items-center gap-1.5 px-4 sm:px-5 h-9 sm:h-10 rounded-xl bg-white text-[#171A18] hover:bg-emerald-50 text-xs sm:text-[13px] font-extrabold shadow-xs transition">
                                            <span x-text="slide.cta"></span>
                                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                        </a>
                                    </div>
                                </div>
                                <div class="col-span-4 sm:col-span-5 h-full relative overflow-hidden">
                                    <img :src="slide.img" :alt="slide.title" class="w-full h-full object-cover opacity-90 transition-transform duration-700" :class="pos === idx ? 'scale-100' : 'scale-105'">
                                    <div class="absolute inset-0 bg-gradient-to-r from-black/35 via-transparent to-transparent"></div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Prev / Next Controls --}}
                    <button
                        type="button"
                        aria-label="Slide sebelumnya"
                        @click="prev(true)"
                        class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md flex items-center justify-center transition opacity-85 sm:opacity-0 sm:group-hover:opacity-100 cursor-pointer"
                    ><x-lucide-chevron-left class="w-5 h-5" /></button>
                    <button
                        type="button"
                        aria-label="Slide berikutnya"
                        @click="next(true)"
                        class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-[#171A18] shadow-md flex items-center justify-center transition opacity-85 sm:opacity-0 sm:group-hover:opacity-100 cursor-pointer"
                    ><x-lucide-chevron-right class="w-5 h-5" /></button>

                    {{-- Smooth Pill Indicators --}}
                    <div class="absolute bottom-3.5 left-5 sm:left-8 z-20 flex items-center gap-1.5">
                        <template x-for="(slide, idx) in slides" :key="idx">
                            <button
                                type="button"
                                :aria-label="'Slide ' + (idx + 1)"
                                @click="goTo(idx)"
                                :class="active === idx ? 'w-7 bg-white' : 'w-2 bg-white/45 hover:bg-white/75'"
                                class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Right 2 Stacked Quick Promo Cards (Blibli / Indogrosir Style) --}}
                <div class="lg:col-span-4 grid grid-cols-2 lg:grid-cols-1 gap-3.5">
                    <a href="{{ route('tanibox.index') }}" class="tk-card rounded-2xl bg-white border border-[#171A18]/10 p-4 sm:p-5 flex items-center justify-between gap-3 group">
                        <div class="min-w-0">
                            <span class="inline-block px-2 py-0.5 rounded bg-[#EFF8F3] text-[#135031] text-[10px] font-extrabold">TANIBOX BULANAN</span>
                            <div class="text-sm sm:text-[15px] font-extrabold text-[#171A18] group-hover:text-[#1B6B42] mt-1.5 leading-snug">
                                4× Kirim Panen Pagi · Gratis Ongkir
                            </div>
                            <div class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] mt-1.5">
                                <span>Mulai Rp 299rb/bln</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </div>
                        </div>
                        <img src="{{ asset('images/products/paket-sop.jpg') }}" alt="TaniBox" class="hidden sm:block w-16 h-16 rounded-xl object-cover shrink-0">
                    </a>

                    <a href="{{ route('b2b.index') }}" class="tk-card rounded-2xl bg-[#171A18] text-white p-4 sm:p-5 flex items-center justify-between gap-3 group">
                        <div class="min-w-0">
                            <span class="inline-block px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold">UNTUK BISNIS (B2B)</span>
                            <div class="text-sm sm:text-[15px] font-extrabold text-white mt-1.5 leading-snug">
                                Harga Grosir &amp; Termin NET 14 Hari
                            </div>
                            <div class="inline-flex items-center gap-1 text-xs font-bold text-emerald-300 mt-1.5">
                                <span>Daftar / Portal PO</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </div>
                        </div>
                        <img src="{{ asset('images/products/ultramilk-uht.jpg') }}" alt="B2B Grosir" class="hidden sm:block w-16 h-16 rounded-xl object-cover shrink-0 opacity-90">
                    </a>
                </div>
            </div>

            {{-- 2. Compact Quick Category Icon Rail (12 Categories — Segari / Sayurbox / KlikIndogrosir) --}}
            <div class="mt-4 bg-white rounded-2xl border border-[#171A18]/8 p-3 sm:p-4">
                <div class="flex lg:grid lg:grid-cols-12 gap-2 overflow-x-auto no-scrollbar">
                    @foreach($categories as $category)
                        @php
                            $vis = $categoryVisuals[$category->slug] ?? ['img' => 'images/products/tomat.webp', 'tint' => 'bg-[#F4F6F4]', 'short' => $category->name];
                        @endphp
                        <a
                            href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                            class="group shrink-0 w-[72px] lg:w-auto flex flex-col items-center text-center gap-1.5 py-1 rounded-xl hover:bg-[#F6F7F5] transition-colors"
                        >
                            <div class="w-12 h-12 rounded-full overflow-hidden {{ $vis['tint'] }} border border-[#171A18]/8">
                                <img src="{{ asset($vis['img']) }}" alt="{{ $category->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                            </div>
                            <span class="text-[11px] font-bold text-[#171A18] group-hover:text-[#1B6B42] leading-tight line-clamp-1">{{ $vis['short'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Shelf 1: Tebus Segar Sore dengan Live Countdown Timer --}}
    @if($flashSaleProducts->isNotEmpty())
        <section
            class="bg-[#FFF8F6] border-b border-[#171A18]/8 py-7 sm:py-9"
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
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Tebus Segar Sore</h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#C8322B] text-white text-xs font-extrabold tabular-nums">
                            <span>Berakhir dalam</span>
                            <span x-text="display"></span>
                        </span>
                    </div>
                    <a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="inline-flex items-center gap-1 text-[13px] font-extrabold text-[#C8322B] hover:underline">
                        <span>Lihat semua promo</span>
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

    {{-- 4. Shelf 2: Sembako & Kebutuhan Rumah Tangga --}}
    @if($dailyNeedsProducts->isNotEmpty())
        <section class="bg-white py-8 sm:py-10 border-b border-[#171A18]/8">
            <div class="tk-wrap">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Susu, Minyak &amp; Sembako Harian</h2>
                        <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">Merek harian tepercaya dengan stok siap kirim dari {{ $store?->name }}.</p>
                    </div>
                    <a href="{{ route('catalog', ['lapis' => 'daily_needs']) }}" class="inline-flex items-center gap-1 text-[13px] font-extrabold text-[#1B6B42] hover:underline shrink-0">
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

    {{-- 5. Shelf 3: Segar dari Kebun & Dapur --}}
    <section class="bg-[#F6F7F5] py-8 sm:py-10 border-b border-[#171A18]/8" x-data="{ filter: 'all' }">
        <div class="tk-wrap">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-[19px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Panen Pagi &amp; Protein Segar</h2>
                    <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">Langsung dari chiller 4°C <strong>{{ $store?->name }}</strong>.</p>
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
                            :class="filter === '{{ $slug }}' ? 'bg-[#171A18] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18] hover:border-[#171A18]/30'"
                            class="px-3 h-8 rounded-full text-xs font-bold cursor-pointer transition-colors shrink-0"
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

            <div class="mt-7 text-center">
                <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center justify-center gap-1.5 px-6 h-10 rounded-xl border border-[#171A18]/20 bg-white hover:border-[#1B6B42] text-[#171A18] hover:text-[#1B6B42] text-[13px] font-extrabold">
                    <span>Jelajahi Seluruh Katalog</span>
                    <x-lucide-arrow-right class="w-4 h-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- 6. Gerai Omnichannel & B2B HORECA CTA --}}
    <section id="gerai-cabang" class="bg-white py-10">
        <div class="tk-wrap">
            <div class="grid lg:grid-cols-12 gap-5 items-stretch">
                <div class="lg:col-span-7 flex flex-col justify-between">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-[#171A18]">Gerai Omnichannel Banjarbakula</h2>
                            <p class="text-xs sm:text-[13px] text-[#58605B] mt-0.5">{{ ($allStores ?? collect())->count() }} gerai aktif merata di Banjarmasin, Banjarbaru, Kab. Banjar, Barito Kuala &amp; Tanah Laut.</p>
                        </div>
                        <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#1B6B42] hover:underline shrink-0">
                            <span>Buka Peta Interaktif Gerai</span>
                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                        </a>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        @foreach(($allStores ?? collect())->take(6) as $st)
                            <div class="p-3.5 rounded-2xl border {{ $store?->id === $st->id ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/12 bg-[#FAFBF9]' }} flex flex-col justify-between gap-2.5">
                                <div>
                                    <div class="text-[10px] font-extrabold uppercase text-[#1B6B42]">{{ $st->region ?: $st->city }}</div>
                                    <div class="font-extrabold text-[#171A18] text-[13px] mt-0.5">{{ $st->name }}</div>
                                    <p class="text-[11px] text-[#58605B] mt-1 leading-relaxed line-clamp-2">{{ $st->address }}</p>
                                    <div class="text-[11px] font-bold text-[#171A18] mt-1.5">{{ $st->opening_hours }}</div>
                                </div>
                                @if($store?->id !== $st->id)
                                    <form action="{{ route('store.switch') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="store_id" value="{{ $st->id }}">
                                        <button type="submit" class="w-full h-8 rounded-lg border border-[#171A18]/20 bg-white hover:border-[#1B6B42] text-[11px] font-bold text-[#171A18] hover:text-[#1B6B42] cursor-pointer">
                                            Pilih Gerai
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#1B6B42]">
                                        <x-lucide-check class="w-3.5 h-3.5" />
                                        <span>Gerai Aktif</span>
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-2xl bg-[#171A18] text-white p-6 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-[11px] font-extrabold">TANIKITA BISNIS (B2B)</span>
                        <h3 class="text-lg sm:text-xl font-extrabold mt-2.5 leading-snug">Pasokan Grosir &amp; Kirim Subuh untuk Kafe, Resto &amp; Katering</h3>
                        <p class="text-xs sm:text-[13px] text-white/75 mt-2 leading-relaxed">
                            Dapatkan harga grosir tier, MOQ fleksibel, pengiriman subuh 05:30–07:30 WITA, dan fasilitas Faktur Tempo NET 7/14 hari langsung melalui Portal B2B kami.
                        </p>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <a href="{{ route('b2b.index') }}" class="px-4 h-10 inline-flex items-center gap-1.5 rounded-xl bg-[#1B6B42] hover:bg-[#22804F] text-white text-xs font-extrabold">
                            <span>Pelajari &amp; Daftar B2B</span>
                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                        </a>
                        @auth
                            @if(auth()->user()->isCustomer())
                                <a href="{{ route('b2b.portal') }}" class="px-4 h-10 inline-flex items-center rounded-xl bg-white/10 hover:bg-white/15 text-white text-xs font-bold">
                                    Portal Mitra B2B
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
