@extends('layouts.app')

@section('title', 'Tentang TaniKita — Sejarah, Milestone & Kantor Pusat')
@section('meta_description', 'Mengenal perjalanan PT TaniKita Hasil Nusantara (TaniKita Group) dari panen pagi Banjarmasin pada 2021 hingga ekosistem rantai dingin Banjarbakula, lengkap dengan informasi Kantor Pusat.')

@section('content')
    @php
        $milestones = [
            [
                'year' => '2021',
                'title' => 'Awal Mula di Banjarmasin',
                'summary' => 'Berangkat dari panjangnya rantai perantara dan susut panen di Kalimantan Selatan, TaniKita mulai menjemput sayur panen pagi langsung dari petani mitra di Gambut dan Sungai Tabuk untuk 200 rumah tangga pertama di Banjarmasin.',
                'photo' => 'images/about/farmers-harvest.jpg',
                'caption' => 'Panen pagi langsung bersama petani mitra lokal',
            ],
            [
                'year' => '2022',
                'title' => 'Fasilitas Cold Storage Pertama 4°C',
                'summary' => 'Membangun ruang sortir dan fasilitas pendingin perdana (cikal bakal TaniWarehouse) untuk menjaga kualitas sayur, buah, dan protein segar menghadapi suhu tropis sebelum didistribusikan.',
                'photo' => 'images/about/cold-chain-hub.jpg',
                'caption' => 'Standar sortir kualitas dan ruang pendingin TaniWarehouse',
            ],
            [
                'year' => '2023',
                'title' => 'Peluncuran TaniExpress & Ekspansi Banjarbaru–Martapura',
                'summary' => 'Membentuk armada pengiriman berpendingin internal TaniExpress dengan target tiba 60–90 menit serta memperluas jangkauan layanan ke Banjarbaru dan Kabupaten Banjar.',
                'photo' => 'images/about/delivery-fleet.jpg',
                'caption' => 'Armada berpendingin dan boks termal TaniExpress',
            ],
            [
                'year' => '2024',
                'title' => 'Lahirnya TaniBox & Divisi Grosir TaniB2B',
                'summary' => 'Memperkenalkan paket langganan bulanan TaniBox untuk keluarga sibuk, disusul divisi TaniB2B dengan pengantaran subuh 05.30 WITA dan termin faktur bagi kafe, restoran, dan katering.',
                'photo' => null,
                'caption' => null,
            ],
            [
                'year' => '2025',
                'title' => 'Jaringan Fulfillment Lintas Banjarbakula',
                'summary' => 'Memperluas jaringan hub utama dan gerai mikro di Banjarmasin, Banjarbaru, Banjar, Barito Kuala, dan Tanah Laut, lengkap dengan layanan Ambil di Gerai tanpa ongkir.',
                'photo' => null,
                'caption' => null,
            ],
            [
                'year' => '2026',
                'title' => 'Kantor Pusat Baru & Ekosistem Terpadu',
                'summary' => 'Meresmikan Gedung TaniKita HQ di Banjarmasin Timur dan menyatukan stok real-time per cabang, pembayaran digital terverifikasi, serta optimasi rute pengiriman dalam satu platform PT TaniKita Hasil Nusantara.',
                'photo' => 'images/about/hq-banjarmasin.jpg',
                'caption' => 'Gedung TaniKita HQ, Jl. A. Yani KM 4,5, Banjarmasin',
            ],
        ];

        $businessUnits = [
            [
                'name' => 'TaniKita Store',
                'role' => 'Belanja Harian Ritel',
                'desc' => 'E-commerce sayur panen pagi, buah, daging dingin, ikan, susu, dan sembako dengan stok real-time per gerai.',
                'route' => route('catalog'),
                'cta' => 'Buka Katalog',
            ],
            [
                'name' => 'TaniBox',
                'role' => 'Langganan Mingguan',
                'desc' => 'Paket bahan segar 4× pengiriman setiap bulan dengan jadwal tetap dan gratis ongkir dari gerai terdekat.',
                'route' => route('tanibox.index'),
                'cta' => 'Lihat Paket',
            ],
            [
                'name' => 'TaniExpress',
                'role' => 'Logistik Berpendingin',
                'desc' => 'Armada kurir internal bersuhu 4°C untuk pengiriman instan 60–90 menit, terjadwal same-day, dan pengantaran subuh B2B.',
                'route' => route('ecosystem.taniexpress'),
                'cta' => 'Cek Layanan',
            ],
            [
                'name' => 'TaniWarehouse',
                'role' => 'Hub & Cold Storage',
                'desc' => 'Jaringan hub distribusi utama dan titik micro-fulfillment yang menjaga suhu chiller 4°C dan freezer -18°C.',
                'route' => route('ecosystem.taniwarehouse'),
                'cta' => 'Lihat Jaringan',
            ],
            [
                'name' => 'TaniB2B',
                'role' => 'Pasokan Grosir HORECA',
                'desc' => 'Pasokan rutin untuk kafe, restoran, hotel, dan katering dengan harga bertingkat serta fasilitas tempo NET 7/14.',
                'route' => route('b2b.index'),
                'cta' => 'Buka TaniB2B',
            ],
        ];
    @endphp

    <div class="bg-[#F6F7F5]">
        {{-- 1. Editorial Opening --}}
        <section class="bg-white border-b border-[#171A18]/8">
            <div class="tk-wrap py-10 sm:py-14">
                <div class="grid lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-6 space-y-4">
                        <div class="text-xs font-bold text-[#1B6B42]">PT TaniKita Hasil Nusantara</div>
                        <h1 class="text-[28px] sm:text-[40px] font-extrabold tracking-[-0.03em] leading-[1.12] text-[#171A18]">
                            Memangkas rantai pasok pangan dari kebun lokal ke dapur Banjarbakula
                        </h1>
                        <p class="text-[15px] text-[#58605B] leading-relaxed max-w-xl">
                            TaniKita Group membangun infrastruktur e-commerce, ruang pendingin 4°C, dan armada pengiriman agar petani Kalimantan Selatan mendapat kepastian serapan, sementara rumah tangga dan pelaku kuliner menerima bahan segar setiap hari.
                        </p>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="aspect-[16/10] rounded-2xl overflow-hidden bg-[#F6F7F5]">
                            <img
                                src="{{ asset('images/about/farmers-harvest.jpg') }}"
                                alt="Petani mitra TaniKita memanen sayuran segar pada pagi hari di Kalimantan Selatan"
                                class="w-full h-full object-cover"
                            >
                        </div>
                    </div>
                </div>

                {{-- Live Operational Scale --}}
                <div class="mt-10 pt-8 border-t border-[#171A18]/8 grid grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#171A18] tabular-nums">{{ $storeCount }}</div>
                        <div class="text-xs text-[#58605B] mt-1">Gerai &amp; titik fulfillment aktif</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#171A18] tabular-nums">{{ $hubCount }} Hub</div>
                        <div class="text-xs text-[#58605B] mt-1">Cold storage chiller 4°C &amp; freezer</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#171A18] tabular-nums">{{ $regionCount }} Wilayah</div>
                        <div class="text-xs text-[#58605B] mt-1">Jangkauan kawasan Banjarbakula</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-extrabold text-[#1B6B42] tabular-nums">{{ number_format($skuCount, 0, ',', '.') }}+</div>
                        <div class="text-xs text-[#58605B] mt-1">Produk segar &amp; sembako di {{ $categoryCount }} kategori</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Origin Story + Visual Documentary Pair --}}
        <section class="py-12 sm:py-16 border-b border-[#171A18]/8">
            <div class="tk-wrap space-y-10">
                <div class="grid lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                    <div class="lg:col-span-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">
                            Mengapa TaniKita dibangun
                        </h2>
                        <p class="text-xs text-[#58605B] mt-2 leading-relaxed">
                            Berawal dari masalah nyata distribusi pangan di Kalimantan Selatan pada 2021.
                        </p>
                    </div>

                    <div class="lg:col-span-8 space-y-4 text-[15px] text-[#171A18]/85 leading-relaxed">
                        <p>
                            Di sentra produksi seperti Gambut, Sungai Tabuk, Martapura, hingga Pelaihari, petani sayur dan peternak lokal lama menghadapi rantai perantara yang terlalu panjang serta tingginya susut kualitas akibat suhu panas saat pengangkutan. Petani menerima margin tipis sementara keluarga di perkotaan tetap membayar mahal untuk bahan yang tak lagi segar.
                        </p>
                        <p>
                            Pada pertengahan 2021, tim kecil di Banjarmasin mulai menjemput hasil panen langsung dari kebun mitra selepas subuh, menyortir ulang kualitasnya, dan mengantar langsung ke rumah pelanggan sebelum jam masak pagi. Permintaan yang tumbuh cepat mendorong kami membangun fasilitas rantai dingin sendiri dari lahan hingga dapur.
                        </p>
                    </div>
                </div>

                {{-- Documentary Photo Pair --}}
                <div class="grid sm:grid-cols-2 gap-4 sm:gap-5">
                    <figure class="space-y-2">
                        <div class="aspect-[4/3] rounded-2xl overflow-hidden bg-white">
                            <img
                                src="{{ asset('images/about/cold-chain-hub.jpg') }}"
                                alt="Proses sortir sayur dan buah segar di fasilitas ruang pendingin TaniWarehouse"
                                loading="lazy"
                                class="w-full h-full object-cover"
                            >
                        </div>
                        <figcaption class="text-xs text-[#58605B]">Sortir kualitas dan penyimpanan suhu 4°C di TaniWarehouse sebelum masuk antrean kirim.</figcaption>
                    </figure>
                    <figure class="space-y-2">
                        <div class="aspect-[4/3] rounded-2xl overflow-hidden bg-white">
                            <img
                                src="{{ asset('images/about/delivery-fleet.jpg') }}"
                                alt="Pemuatan boks termal bahan segar ke armada berpendingin TaniExpress"
                                loading="lazy"
                                class="w-full h-full object-cover"
                            >
                        </div>
                        <figcaption class="text-xs text-[#58605B]">Pemuatan boks termal ke armada TaniExpress untuk pengiriman pagi ke rumah tangga dan mitra HORECA.</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        {{-- 3. Visual Chronological Milestones (2021 - 2026) --}}
        <section class="bg-white py-12 sm:py-16 border-b border-[#171A18]/8">
            <div class="tk-wrap">
                <div class="max-w-2xl mb-10">
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">
                        Perjalanan &amp; Milestone TaniKita
                    </h2>
                    <p class="text-sm text-[#58605B] mt-1">
                        Tahap demi tahap membangun infrastruktur rantai pasok pangan segar di Kalimantan Selatan.
                    </p>
                </div>

                <ol class="divide-y divide-[#171A18]/8 border-y border-[#171A18]/8">
                    @foreach($milestones as $ms)
                        <li class="py-7 grid md:grid-cols-12 gap-4 md:gap-8 items-start">
                            <div class="md:col-span-2">
                                <span class="text-xl sm:text-2xl font-extrabold text-[#1B6B42] tabular-nums">{{ $ms['year'] }}</span>
                            </div>

                            <div class="{{ $ms['photo'] ? 'md:col-span-6' : 'md:col-span-10' }} space-y-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#171A18]">{{ $ms['title'] }}</h3>
                                <p class="text-sm text-[#58605B] leading-relaxed max-w-2xl">{{ $ms['summary'] }}</p>
                            </div>

                            @if($ms['photo'])
                                <div class="md:col-span-4">
                                    <div class="aspect-[16/10] rounded-xl overflow-hidden bg-[#F6F7F5]">
                                        <img
                                            src="{{ asset($ms['photo']) }}"
                                            alt="{{ $ms['caption'] ?? $ms['title'] }}"
                                            loading="lazy"
                                            class="w-full h-full object-cover"
                                        >
                                    </div>
                                    @if($ms['caption'])
                                        <div class="text-[11px] text-[#58605B] mt-1.5">{{ $ms['caption'] }}</div>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- 4. Kantor Pusat (TaniKita HQ) --}}
        <section id="kantor-pusat" class="py-12 sm:py-16 border-b border-[#171A18]/8 scroll-mt-20">
            <div class="tk-wrap">
                <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden grid lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-7 bg-[#F6F7F5] min-h-[240px]">
                        <img
                            src="{{ asset('images/about/hq-banjarmasin.jpg') }}"
                            alt="Gedung Kantor Pusat TaniKita HQ di Jalan Ahmad Yani Banjarmasin"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        >
                    </div>

                    <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            <div>
                                <div class="text-xs font-bold text-[#1B6B42]">Kantor Pusat (Headquarters)</div>
                                <h2 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18] mt-1">
                                    Gedung TaniKita HQ
                                </h2>
                                <p class="text-xs text-[#58605B] mt-0.5">PT TaniKita Hasil Nusantara</p>
                            </div>

                            <dl class="divide-y divide-[#171A18]/8 border-y border-[#171A18]/8 text-xs">
                                <div class="py-3">
                                    <dt class="text-[#58605B] font-medium">Alamat</dt>
                                    <dd class="font-semibold text-[#171A18] mt-0.5 leading-relaxed">
                                        Jl. Ahmad Yani KM 4,5 No. 88, Kel. Kebun Bunga, Kec. Banjarmasin Timur, Kota Banjarmasin, Kalimantan Selatan 70235
                                    </dd>
                                </div>
                                <div class="py-3 flex justify-between gap-4">
                                    <dt class="text-[#58605B] font-medium">Jam Kantor</dt>
                                    <dd class="font-semibold text-[#171A18] text-right">Senin–Jumat, 08.30–17.30 WITA</dd>
                                </div>
                                <div class="py-3 flex justify-between gap-4">
                                    <dt class="text-[#58605B] font-medium">Layanan Pelanggan</dt>
                                    <dd class="font-semibold text-[#171A18] text-right">0511-3304512 · 07.00–21.00 WITA</dd>
                                </div>
                                <div class="py-3 flex justify-between gap-4">
                                    <dt class="text-[#58605B] font-medium">Kontak Resmi</dt>
                                    <dd class="font-semibold text-[#171A18] text-right">cs@tanikita.id · b2b@tanikita.id</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <a
                                href="https://www.google.com/maps/search/?api=1&query=-3.3284,114.6145"
                                target="_blank"
                                rel="noopener"
                                class="tk-btn px-4 h-10 inline-flex items-center gap-1.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold"
                            >
                                <x-lucide-map-pin class="w-3.5 h-3.5" />
                                <span>Lihat di Google Maps</span>
                            </a>
                            <a
                                href="{{ route('stores.index') }}"
                                class="px-4 h-10 inline-flex items-center rounded-xl border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] transition-colors"
                            >
                                Jaringan {{ $storeCount }} Gerai
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. TaniKita Group Business Units --}}
        <section class="bg-white py-12 sm:py-16">
            <div class="tk-wrap">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-7">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">
                            Unit Usaha TaniKita Group
                        </h2>
                        <p class="text-sm text-[#58605B] mt-1">
                            Lima layanan terintegrasi dari gudang pendingin hingga pintu pelanggan.
                        </p>
                    </div>
                </div>

                <div class="divide-y divide-[#171A18]/8 border-y border-[#171A18]/8">
                    @foreach($businessUnits as $unit)
                        <div class="py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="max-w-2xl">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-extrabold text-[#171A18]">{{ $unit['name'] }}</h3>
                                    <span class="text-xs font-medium text-[#58605B]">· {{ $unit['role'] }}</span>
                                </div>
                                <p class="text-xs sm:text-sm text-[#58605B] mt-1 leading-relaxed">{{ $unit['desc'] }}</p>
                            </div>
                            <a
                                href="{{ $unit['route'] }}"
                                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#1B6B42] hover:underline shrink-0 self-start sm:self-center"
                            >
                                <span>{{ $unit['cta'] }}</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
