@extends('layouts.app')

@section('title', 'TaniBox — Langganan Bahan Segar Mingguan · TaniKita')

@section('content')
    @php
        $planHeroPhotos = [
            'starter' => 'images/products/bayam.webp',
            'keluarga' => 'images/products/brokoli.jpg',
            'komplit' => 'images/products/beras-sak.jpg',
        ];
        $faqs = [
            [
                'q' => 'Kapan pengiriman pertama TaniBox dimulai?',
                'a' => 'Pengiriman perdana dijadwalkan otomatis pada hari kirim terdekat setelah tagihan bulanan lunas. Semua 4 jadwal pengiriman tampil di menu Akun.',
            ],
            [
                'q' => 'Apakah ongkos kirim sudah termasuk di harga paket?',
                'a' => 'Ya. Seluruh paket TaniBox sudah termasuk pengiriman gratis menggunakan kurir TaniExpress dari gerai TaniKita terdekat.',
            ],
            [
                'q' => 'Bisakah langganan dijeda saat saya sedang bepergian?',
                'a' => 'Bisa. Anda dapat menjeda atau melanjutkan jadwal pengiriman kapan saja melalui menu Akun > Langganan TaniBox.',
            ],
            [
                'q' => 'Bagaimana jika ada produk yang diterima kurang segar?',
                'a' => 'Hubungi layanan pelanggan TaniKita pada hari yang sama dengan foto produk untuk penggantian di pengiriman berikutnya.',
            ],
        ];
    @endphp

    <script>
        window.tanikitaTaniBox = function () {
            return {
                openFaq: 0,
                toggleFaq(index) {
                    this.openFaq = this.openFaq === index ? null : index;
                },
            };
        };
    </script>

    <div x-data="tanikitaTaniBox()" class="bg-[#F6F7F5]">
        {{-- Editorial Commerce Hero --}}
        <section class="bg-white border-b border-[#171A18]/8">
            <div class="tk-wrap py-8 sm:py-12">
                <div class="grid lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-6 space-y-5">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#1B6B42]">
                            <x-lucide-package-check class="w-4 h-4" />
                            <span>TaniBox Bulanan</span>
                        </div>

                        <h1 class="text-[28px] sm:text-[38px] font-extrabold tracking-[-0.03em] leading-[1.12] text-[#171A18]">
                            Sayur dan buah panen pagi, diantar rutin 4× sebulan
                        </h1>

                        <p class="text-[15px] text-[#58605B] leading-relaxed max-w-lg">
                            Sekali berlangganan untuk stok dapur sebulan penuh. Dikirim langsung dari <strong class="text-[#171A18]">{{ $activeStore?->name }}</strong> tanpa ongkir, dan dapat dijeda kapan saja.
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a
                                href="#pilihan-paket"
                                class="tk-btn inline-flex items-center gap-2 px-6 h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-sm font-bold"
                            >
                                <span>Pilih Paket</span>
                                <x-lucide-arrow-down class="w-4 h-4" />
                            </a>
                            @auth
                                @if(! ($isStaffPreview ?? false))
                                    <a
                                        href="{{ route('account.subscriptions') }}"
                                        class="inline-flex items-center gap-1.5 px-4 h-11 rounded-xl border border-[#171A18]/15 hover:border-[#1B6B42] text-sm font-bold text-[#171A18] hover:text-[#1B6B42] transition-colors"
                                    >
                                        <span>Langganan Saya</span>
                                    </a>
                                @endif
                            @endauth
                        </div>

                        <div class="grid grid-cols-3 gap-4 pt-4 border-t border-[#171A18]/8 max-w-md">
                            <div>
                                <div class="text-sm font-extrabold text-[#171A18]">4× Kirim</div>
                                <div class="text-xs text-[#58605B] mt-0.5">1× setiap pekan</div>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-[#1B6B42]">Gratis Ongkir</div>
                                <div class="text-xs text-[#58605B] mt-0.5">Kurir TaniExpress</div>
                            </div>
                            <div>
                                <div class="text-sm font-extrabold text-[#171A18]">Fleksibel</div>
                                <div class="text-xs text-[#58605B] mt-0.5">Bisa jeda di Akun</div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-7 aspect-[4/4.3] rounded-2xl overflow-hidden bg-[#F6F7F5]">
                                <img
                                    src="{{ asset('images/products/brokoli.jpg') }}"
                                    alt="Sayuran segar pilihan TaniBox"
                                    class="w-full h-full object-cover"
                                >
                            </div>
                            <div class="col-span-5 grid grid-rows-2 gap-3">
                                <div class="rounded-2xl overflow-hidden bg-[#F6F7F5]">
                                    <img
                                        src="{{ asset('images/products/apel.webp') }}"
                                        alt="Buah segar Grade A TaniBox"
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                                <div class="rounded-2xl overflow-hidden bg-[#F6F7F5]">
                                    <img
                                        src="{{ asset('images/products/telur-omega.jpg') }}"
                                        alt="Protein dan bahan dapur TaniBox"
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Plan Selection Cards --}}
        <section id="pilihan-paket" class="py-10 sm:py-14 scroll-mt-20">
            <div class="tk-wrap">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">
                            Pilih Paket Sesuai Kebutuhan Dapur
                        </h2>
                        <p class="text-sm text-[#58605B] mt-1">
                            Setelah memilih paket, Anda akan lanjut mengatur jadwal kirim dan pembayaran di halaman berikutnya.
                        </p>
                    </div>
                    <div class="text-xs font-semibold text-[#58605B]">
                        Gerai pengiriman: <strong class="text-[#171A18]">{{ $activeStore?->name }}</strong>
                    </div>
                </div>

                @if(isset($isStaffPreview) && $isStaffPreview)
                    <div class="mb-6 rounded-2xl bg-white border border-[#171A18]/10 px-5 py-3.5 text-xs text-[#58605B] flex flex-wrap items-center justify-between gap-3">
                        <span>Mode Pratinjau Tim Internal aktif. Pengelolaan data langganan pelanggan tersedia di Admin OMS.</span>
                        <a href="{{ route('admin.tanibox.index') }}" class="font-bold text-[#1B6B42] hover:underline">Buka Admin TaniBox</a>
                    </div>
                @endif

                <div class="grid md:grid-cols-3 gap-5 items-stretch">
                    @foreach($plans as $plan)
                        @php
                            $isFeatured = ! empty($plan['highlight']);
                            $heroPhoto = $planHeroPhotos[$plan['slug']] ?? ($plan['thumbs'][0] ?? 'images/products/tomat.webp');
                        @endphp
                        <article class="bg-white rounded-2xl border {{ $isFeatured ? 'border-[#1B6B42] ring-1 ring-[#1B6B42]/20 shadow-sm' : 'border-[#171A18]/10' }} overflow-hidden flex flex-col">
                            <div class="relative aspect-[16/10] bg-[#F6F7F5] overflow-hidden">
                                <img
                                    src="{{ asset($heroPhoto) }}"
                                    alt="{{ $plan['name'] }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover"
                                >
                                @if($isFeatured)
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#1B6B42] text-white text-[11px] font-bold">
                                        {{ $plan['badge'] }}
                                    </span>
                                @endif
                                @if(! empty($plan['savings_label']))
                                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg bg-white/95 text-[#135031] text-[11px] font-bold">
                                        {{ $plan['savings_label'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-5 sm:p-6 flex-1 flex flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-lg font-extrabold text-[#171A18]">{{ $plan['name'] }}</h3>
                                        <p class="text-xs text-[#58605B] mt-0.5">{{ $plan['serving_size'] ?? '' }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 pb-4 border-b border-[#171A18]/8">
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="text-[26px] font-extrabold text-[#171A18] tabular-nums tracking-[-0.02em]">
                                            Rp {{ number_format($plan['price'], 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs font-medium text-[#58605B]">/ bulan</span>
                                    </div>
                                    <div class="text-xs text-[#58605B] mt-1">
                                        Setara <strong class="text-[#1B6B42] tabular-nums">Rp {{ number_format($plan['per_delivery_price'], 0, ',', '.') }}</strong> per pengiriman
                                    </div>
                                </div>

                                <ul class="mt-4 space-y-2.5 text-[13px] text-[#171A18] flex-1">
                                    @foreach($plan['items'] as $item)
                                        <li class="flex items-start gap-2.5 leading-snug">
                                            <x-lucide-check class="w-4 h-4 text-[#1B6B42] shrink-0 mt-0.5" />
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-6 pt-4 border-t border-[#171A18]/8">
                                    @if(isset($isStaffPreview) && $isStaffPreview)
                                        <span class="w-full h-11 rounded-xl bg-[#F6F7F5] text-[#58605B] text-xs font-bold inline-flex items-center justify-center">
                                            Khusus Akun Pelanggan
                                        </span>
                                    @else
                                        <a
                                            href="{{ route('tanibox.checkout', $plan['slug']) }}"
                                            class="tk-btn w-full h-11 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-1.5 transition-colors {{ $isFeatured ? 'bg-[#1B6B42] hover:bg-[#135031] text-white' : 'bg-white border border-[#1B6B42] text-[#1B6B42] hover:bg-[#1B6B42] hover:text-white' }}"
                                        >
                                            <span>Pilih Paket</span>
                                            <x-lucide-arrow-right class="w-4 h-4" />
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How It Works --}}
        <section class="bg-white border-y border-[#171A18]/8 py-10 sm:py-12">
            <div class="tk-wrap">
                <h2 class="text-lg sm:text-xl font-extrabold text-[#171A18] mb-6">Alur Berlangganan TaniBox</h2>
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-[#EFF8F3] text-[#1B6B42] flex items-center justify-center shrink-0">
                            <x-lucide-package class="w-4 h-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#171A18]">Pilih paket bulanan</h3>
                            <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Sesuaikan porsi sayur, buah, dan bahan pokok dengan jumlah anggota keluarga di rumah.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-[#EFF8F3] text-[#1B6B42] flex items-center justify-center shrink-0">
                            <x-lucide-calendar-clock class="w-4 h-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#171A18]">Atur jadwal &amp; selesaikan pembayaran</h3>
                            <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Tentukan hari rutin (Senin, Rabu, Jumat, atau Sabtu), slot jam WITA, lalu bayar via QRIS, E-Wallet, atau VA.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5">
                        <span class="w-9 h-9 rounded-xl bg-[#EFF8F3] text-[#1B6B42] flex items-center justify-center shrink-0">
                            <x-lucide-truck class="w-4 h-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-extrabold text-[#171A18]">Terima kiriman rutin tiap pekan</h3>
                            <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Kurir TaniExpress mengantar pesanan segar setiap minggu. Pantau kuota atau jeda jadwal dari halaman Akun.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- FAQ Accordion --}}
        <section class="py-10 sm:py-12">
            <div class="tk-wrap max-w-3xl">
                <h2 class="text-lg sm:text-xl font-extrabold text-[#171A18] mb-5">Pertanyaan yang Sering Diajukan</h2>
                <div class="bg-white rounded-2xl border border-[#171A18]/10 divide-y divide-[#171A18]/8 overflow-hidden">
                    @foreach($faqs as $idx => $faq)
                        <div>
                            <button
                                type="button"
                                @click="toggleFaq({{ $idx }})"
                                :aria-expanded="openFaq === {{ $idx }}"
                                class="w-full px-5 py-4 flex items-center justify-between gap-4 text-left hover:bg-[#FAFBF9] transition-colors cursor-pointer"
                            >
                                <span class="text-sm font-bold text-[#171A18]">{{ $faq['q'] }}</span>
                                <x-lucide-chevron-down
                                    class="w-4 h-4 text-[#58605B] shrink-0 transition-transform duration-150"
                                    ::class="openFaq === {{ $idx }} ? 'rotate-180 text-[#1B6B42]' : ''"
                                />
                            </button>
                            <div
                                x-show="openFaq === {{ $idx }}"
                                x-cloak
                                class="px-5 pb-4 text-[13px] text-[#58605B] leading-relaxed"
                            >
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
