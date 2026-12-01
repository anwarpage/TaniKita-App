@extends('layouts.app')

@section('title', 'TaniKita: Sayur Panen Pagi, Daging Segar & Kebutuhan Harian Kalimantan Selatan')

@section('content')
    @php
        $categoryVisuals = [
            'sayuran' => ['img' => 'images/products/bayam.webp', 'tint' => 'bg-[#EAF5EE]'],
            'buah-buahan' => ['img' => 'images/products/apel.webp', 'tint' => 'bg-[#FDF1EB]'],
            'daging-unggas' => ['img' => 'images/products/daging-sapi.jpg', 'tint' => 'bg-[#FBECEB]'],
            'ikan-seafood' => ['img' => 'images/products/udang-vaname.jpg', 'tint' => 'bg-[#EBF3FA]'],
            'telur-tahu-tempe' => ['img' => 'images/products/telur-omega.jpg', 'tint' => 'bg-[#FBF4E4]'],
            'bumbu-rempah' => ['img' => 'images/products/cabai-rawit.jpg', 'tint' => 'bg-[#FCEEE9]'],
            'susu-olahan' => ['img' => 'images/products/ultramilk-uht.jpg', 'tint' => 'bg-[#EBF4FB]'],
            'sembako-minyak' => ['img' => 'images/products/bimoli-pouch.jpg', 'tint' => 'bg-[#FCF6E3]'],
            'beras-biji' => ['img' => 'images/products/beras-sak.jpg', 'tint' => 'bg-[#EFF5EC]'],
            'siap-masak-umkm' => ['img' => 'images/products/paket-sop.jpg', 'tint' => 'bg-[#EDF6F0]'],
        ];
    @endphp

    {{-- 1. Editorial Daylight Storefront Hero (tasteskill 2.5: no carousel, no dark scrim) --}}
    <section class="bg-[#F4F7F4] border-b border-[#171A18]/8 py-8 sm:py-12">
        <div class="tk-wrap tk-enter">
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                {{-- Left Copy Column --}}
                <div class="lg:col-span-6">
                    <p class="text-[13px] font-semibold text-[#1B6B42] mb-3 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#1B6B42]"></span>
                        <span>{{ $store?->name }} · Buka {{ $store?->opening_hours }}</span>
                    </p>

                    <h1 class="text-[30px] sm:text-[40px] lg:text-[44px] font-extrabold tracking-[-0.03em] leading-[1.12] text-[#171A18]">
                        Sayur panen pagi, daging dingin, dan sembako harian sampai 90 menit.
                    </h1>

                    <p class="mt-4 text-[16px] text-[#58605B] leading-[1.6] max-w-[54ch]">
                        Belanja hasil kebun petani Kalimantan Selatan bersama produk rumah tangga harian seperti Ultra Milk, Bimoli, dan Gulaku dalam satu pengantaran.
                    </p>

                    <div class="mt-6 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
                        <a
                            href="{{ route('catalog') }}"
                            class="tk-btn w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-[15px] font-bold"
                        >
                            <span>Mulai Belanja</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a
                            href="{{ route('catalog', ['flash_sale' => 1]) }}"
                            class="tk-btn w-full sm:w-auto inline-flex items-center justify-center px-5 h-12 rounded-xl bg-white border border-[#171A18]/15 hover:border-[#171A18]/35 text-[#171A18] text-[15px] font-bold"
                        >
                            Lihat Tebus Sore
                        </a>
                    </div>

                    <dl class="mt-7 pt-6 border-t border-[#171A18]/10 grid grid-cols-3 gap-4">
                        <div>
                            <dt class="text-[12px] text-[#58605B]">Gratis ongkir</dt>
                            <dd class="text-[15px] font-extrabold text-[#171A18] mt-0.5">Mulai Rp {{ number_format(($store?->free_delivery_min ?? 100000) / 1000, 0, ',', '.') }}rb</dd>
                        </div>
                        <div>
                            <dt class="text-[12px] text-[#58605B]">Ambil di gerai</dt>
                            <dd class="text-[15px] font-extrabold text-[#171A18] mt-0.5">Bebas biaya Rp 0</dd>
                        </div>
                        <div>
                            <dt class="text-[12px] text-[#58605B]">Rantai suhu</dt>
                            <dd class="text-[15px] font-extrabold text-[#171A18] mt-0.5">Chiller 4°C segar</dd>
                        </div>
                    </dl>
                </div>

                {{-- Right Real-Photograph Mosaic --}}
                <div class="lg:col-span-6">
                    <div class="grid grid-cols-12 gap-3 sm:gap-4">
                        <a href="{{ route('catalog', ['kategori' => 'sayuran']) }}" class="tk-card col-span-7 rounded-2xl overflow-hidden bg-white border border-[#171A18]/10 aspect-[4/5]">
                            <img
                                src="{{ asset('images/brand/hero.jpg') }}"
                                alt="Panen sayuran hidroponik segar mitra petani TaniKita"
                                fetchpriority="high"
                                class="tk-photo w-full h-full object-cover object-center"
                            >
                        </a>
                        <div class="col-span-5 flex flex-col gap-3 sm:gap-4">
                            <a href="{{ route('catalog', ['kategori' => 'buah-buahan']) }}" class="tk-card flex-1 rounded-2xl overflow-hidden bg-white border border-[#171A18]/10 aspect-square">
                                <img
                                    src="{{ asset('images/products/buah-potong.jpg') }}"
                                    alt="Buah segar potong dingin siap santap"
                                    class="tk-photo w-full h-full object-cover"
                                >
                            </a>
                            <a href="{{ route('subscriptions.index') }}" class="tk-card rounded-2xl bg-[#1B6B42] text-white p-4 sm:p-5 flex flex-col justify-between">
                                <span class="text-[12px] font-semibold text-emerald-100">Langganan Mingguan</span>
                                <div class="mt-1">
                                    <div class="text-[16px] sm:text-[17px] font-extrabold leading-snug">Kotak Panen Rutin</div>
                                    <div class="text-[12px] text-emerald-100 mt-1">Mulai Rp 89.000/mgg →</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Segari-Inspired 2-Row Circular Category Rail --}}
    <section class="py-9 sm:py-11 bg-white border-b border-[#171A18]/8">
        <div class="tk-wrap">
            <div class="flex items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-[20px] sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">Belanja per Kategori</h2>
                    <p class="text-[14px] text-[#58605B] mt-0.5">Pilih bahan segar harian, protein dingin, susu, hingga sembako rumah tangga.</p>
                </div>
                <a href="{{ route('catalog') }}" class="text-[14px] font-bold text-[#1B6B42] hover:underline shrink-0">Semua produk →</a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5 sm:gap-4">
                @foreach($categories as $category)
                    @php
                        $vis = $categoryVisuals[$category->slug] ?? ['img' => 'images/products/tomat.webp', 'tint' => 'bg-[#F4F6F4]'];
                    @endphp
                    <a
                        href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                        class="tk-card group rounded-2xl border border-[#171A18]/8 bg-[#FAFBF9] hover:bg-white p-3.5 flex items-center gap-3.5"
                    >
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden {{ $vis['tint'] }} border border-[#171A18]/8 shrink-0">
                            <img
                                src="{{ asset($vis['img']) }}"
                                alt="{{ $category->name }}"
                                loading="lazy"
                                decoding="async"
                                class="tk-photo w-full h-full object-cover"
                            >
                        </div>
                        <div class="min-w-0">
                            <div class="text-[13px] sm:text-[14px] font-bold text-[#171A18] group-hover:text-[#1B6B42] leading-snug transition-colors">
                                {{ $category->name }}
                            </div>
                            <div class="text-[12px] text-[#58605B] mt-0.5">{{ $category->products_count }} produk</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Shelf 1: Tebus Segar Sore (Warm Alabaster Ground, 4 Spacious Columns) --}}
    @if($flashSaleProducts->isNotEmpty())
        <section class="bg-[#FAF6F4] border-b border-[#171A18]/8 py-10 sm:py-12">
            <div class="tk-wrap">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <div class="inline-flex items-center gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-md bg-[#C8322B] text-white text-[11px] font-bold">17.00 – 20.00 WITA</span>
                            <span class="text-[13px] font-semibold text-[#C8322B]">Panen Hari Ini · Tanpa Sisa Pangan</span>
                        </div>
                        <h2 class="text-[22px] sm:text-[26px] font-extrabold tracking-[-0.025em] text-[#171A18]">Tebus Segar Sore</h2>
                    </div>
                    <a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="text-[14px] font-bold text-[#C8322B] hover:underline">Lihat semua promo →</a>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    @foreach($flashSaleProducts as $product)
                        <x-product-card :product="$product" :store="$store" :show-urgency="true" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4. Shelf 2: Susu, Minyak & Sembako Rumah Tangga (Real Everyday Brands) --}}
    @if($dailyNeedsProducts->isNotEmpty())
        <section class="bg-white py-10 sm:py-12 border-b border-[#171A18]/8">
            <div class="tk-wrap">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-[22px] sm:text-[26px] font-extrabold tracking-[-0.025em] text-[#171A18]">
                            Susu, Minyak &amp; Kebutuhan Rumah Tangga
                        </h2>
                        <p class="text-[14px] text-[#58605B] mt-0.5">
                            Produk merek tepercaya seperti Ultra Milk Ultrajaya, Bimoli, Gulaku, Kraft, hingga beras pandan pilihan.
                        </p>
                    </div>
                    <a href="{{ route('catalog', ['lapis' => 'daily_needs']) }}" class="text-[14px] font-bold text-[#1B6B42] hover:underline">Lihat semua sembako →</a>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
                    @foreach($dailyNeedsProducts as $product)
                        <x-product-card :product="$product" :store="$store" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Shelf 3: Segar dari Kebun, Peternak & Dapur TaniKita --}}
    <section class="bg-[#F6F7F5] py-10 sm:py-12 border-b border-[#171A18]/8" x-data="{ filter: 'all' }">
        <div class="tk-wrap">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-[22px] sm:text-[26px] font-extrabold tracking-[-0.025em] text-[#171A18]">
                        Segar dari Kebun, Peternak &amp; Dapur Kami
                    </h2>
                    <p class="text-[14px] text-[#58605B] mt-0.5">
                        Stok nyata dari ruang chiller <strong>{{ $store?->name }}</strong> dengan pilihan gramasi sesuai kebutuhan masak.
                    </p>
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    @foreach([
                        'all' => 'Semua',
                        'sayuran' => 'Sayuran',
                        'buah-buahan' => 'Buah',
                        'daging-unggas' => 'Daging & Ayam',
                        'ikan-seafood' => 'Seafood',
                        'siap-masak-umkm' => 'Siap Masak',
                    ] as $slug => $label)
                        <button
                            type="button"
                            @click="filter = '{{ $slug }}'"
                            :class="filter === '{{ $slug }}' ? 'bg-[#171A18] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18] hover:border-[#171A18]/30'"
                            class="px-3.5 h-9 rounded-full text-[13px] font-bold cursor-pointer transition-colors shrink-0"
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
                @foreach($freshProducts as $product)
                    <div x-show="filter === 'all' || filter === '{{ $product->category?->slug }}'">
                        <x-product-card :product="$product" :store="$store" />
                    </div>
                @endforeach
            </div>

            <div class="mt-8 text-center">
                <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center justify-center px-6 h-11 rounded-xl border border-[#171A18]/20 bg-white hover:border-[#1B6B42] text-[#171A18] hover:text-[#1B6B42] text-[14px] font-bold">
                    Jelajahi Seluruh Katalog →
                </a>
            </div>
        </div>
    </section>

    {{-- 6. Gerai Omnichannel & Mitra Dapur B2B --}}
    <section id="gerai-cabang" class="bg-white py-12">
        <div class="tk-wrap">
            <div class="grid lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-7 flex flex-col justify-between">
                    <div>
                        <h2 class="text-[22px] sm:text-[24px] font-extrabold tracking-[-0.02em] text-[#171A18]">Tiga Gerai Fisik di Kalimantan Selatan</h2>
                        <p class="text-[14px] text-[#58605B] mt-1 mb-5">
                            Pilih gerai terdekat untuk cek stok real-time, pesan antar 90 menit, atau ambil pesanan Click &amp; Collect sepulang kerja.
                        </p>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3.5">
                        @foreach($allStores ?? [] as $st)
                            <div class="p-4 rounded-2xl border {{ $store?->id === $st->id ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/12 bg-[#FAFBF9]' }} flex flex-col justify-between gap-4">
                                <div>
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-bold text-[#171A18] text-[14px]">{{ $st->name }}</span>
                                        @if($store?->id === $st->id)
                                            <span class="w-2 h-2 rounded-full bg-[#1B6B42] shrink-0"></span>
                                        @endif
                                    </div>
                                    <p class="text-[12px] text-[#58605B] mt-1.5 leading-relaxed">{{ $st->address }}</p>
                                    <div class="text-[12px] font-semibold text-[#171A18] mt-2">{{ $st->opening_hours }}</div>
                                </div>
                                @if($store?->id !== $st->id)
                                    <form action="{{ route('store.switch') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="store_id" value="{{ $st->id }}">
                                        <button type="submit" class="tk-btn w-full h-9 rounded-lg border border-[#171A18]/20 bg-white hover:border-[#1B6B42] text-[12px] font-bold text-[#171A18] hover:text-[#1B6B42] cursor-pointer">
                                            Pilih Gerai Ini
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[12px] font-bold text-[#1B6B42]">Gerai Aktif ✓</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-2xl bg-[#171A18] text-white p-6 sm:p-7 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-white/12 text-emerald-300 text-[12px] font-semibold">Suplai Dapur &amp; Usaha</span>
                        <h3 class="text-[20px] sm:text-[22px] font-extrabold mt-3 leading-snug">Pasokan Pagi untuk Kafe, Warung &amp; Katering</h3>
                        <p class="text-[14px] text-white/75 mt-2 leading-relaxed">
                            Pengiriman terjadwal sayur segar, daging, susu UHT, minyak goreng, dan beras sebelum pukul 07.30 WITA langsung dari gerai terdekat.
                        </p>
                    </div>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ route('subscriptions.index') }}" class="tk-btn px-5 h-11 inline-flex items-center rounded-xl bg-[#1B6B42] hover:bg-[#22804F] text-white text-[14px] font-bold">
                            Jadwalkan Paket Rutin →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
