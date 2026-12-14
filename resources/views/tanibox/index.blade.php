@extends('layouts.app')

@section('title', 'TaniBox — Langganan Bulanan Bahan Segar In-App · TaniKita')

@section('content')
    @php
        $plansPayload = collect($plans)->map(function (array $p): array {
            return [
                ...$p,
                'thumb_urls' => array_map(static fn (string $img): string => asset($img), $p['thumbs'] ?? []),
            ];
        })->all();

        $taniBoxConfig = [
            'plans' => $plansPayload,
            'selectedPlan' => old('plan_slug', 'keluarga'),
            'deliveryDay' => old('delivery_day', $deliveryDays[0] ?? 'Setiap Senin'),
            'deliverySlot' => old('delivery_slot', $deliverySlots[0] ?? 'Pagi (08:00 - 11:00 WITA)'),
            'paymentMethod' => old('payment_method', 'qris'),
        ];
    @endphp

    <script>
        window.tanikitaTaniBox = function () {
            const cfg = @json($taniBoxConfig);
            return {
                plans: cfg.plans || {},
                selectedPlan: cfg.selectedPlan || 'keluarga',
                deliveryDay: cfg.deliveryDay || 'Setiap Senin',
                deliverySlot: cfg.deliverySlot || 'Pagi (08:00 - 11:00 WITA)',
                paymentMethod: cfg.paymentMethod || 'qris',

                selectPlan(slug, scrollToForm = false) {
                    if (!this.plans[slug]) {
                        return;
                    }
                    this.selectedPlan = slug;
                    if (scrollToForm) {
                        const el = document.getElementById('tanibox-checkout-section');
                        if (el) {
                            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }
                },

                get activePlan() {
                    return this.plans[this.selectedPlan] || Object.values(this.plans)[0];
                },

                rupiah(n) {
                    return window.formatRupiah(n);
                },
            };
        };
    </script>

    <section class="bg-[#F4F6F5] py-7 sm:py-11" x-data="tanikitaTaniBox()">
        <div class="tk-wrap space-y-8">
            {{-- 1. Split Visual Hero (Sayurbox Box × HelloFresh Style) --}}
            <div class="rounded-3xl bg-gradient-to-br from-[#103E26] via-[#175B38] to-[#1F7347] text-white p-6 sm:p-10 grid lg:grid-cols-12 gap-8 items-center overflow-hidden relative shadow-sm">
                <div class="lg:col-span-7 relative z-10">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-emerald-100 text-[11px] font-extrabold tracking-wide uppercase">
                        TaniBox Bulanan · 100% Prepaid In-App
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight mt-3 leading-[1.15]">
                        4× Kirim Panen Pagi Sebulan Penuh, Sekali Bayar, Langsung Aktif.
                    </h1>
                    <p class="text-sm sm:text-[15px] text-emerald-50/90 mt-3 leading-relaxed max-w-xl">
                        Hemat waktu belanja mingguan tanpa order ulang atau konfirmasi manual via WhatsApp. Pilih ukuran kotak, tentukan hari kirim rutin, dan pantau 4 jadwal pengiriman dari <strong>{{ $activeStore?->name }}</strong> langsung di aplikasi.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-2.5 text-xs font-bold text-white">
                        <span class="px-3.5 py-2 rounded-xl bg-white/12 border border-white/15">✓ 4× Kirim / Bulan</span>
                        <span class="px-3.5 py-2 rounded-xl bg-white/12 border border-white/15">✓ Gratis Ongkir 100%</span>
                        <span class="px-3.5 py-2 rounded-xl bg-white/12 border border-white/15">✓ Bisa Jeda / Perpanjang di Akun</span>
                    </div>
                </div>

                {{-- Visual Fresh Box Preview Grid --}}
                <div class="lg:col-span-5 relative z-10">
                    <div class="rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 p-3.5">
                        <div class="grid grid-cols-3 gap-2">
                            <img src="{{ asset('images/products/brokoli.jpg') }}" alt="Sayuran Segar" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                            <img src="{{ asset('images/products/apel.webp') }}" alt="Buah Pilihan" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                            <img src="{{ asset('images/products/telur-omega.jpg') }}" alt="Telur Omega" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                            <img src="{{ asset('images/products/paket-sop.jpg') }}" alt="Siap Masak" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                            <img src="{{ asset('images/products/bayam.webp') }}" alt="Hidroponik" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                            <img src="{{ asset('images/products/beras-sak.jpg') }}" alt="Beras Pilihan" loading="lazy" decoding="async" class="aspect-square w-full rounded-xl object-cover">
                        </div>
                        <div class="mt-3 flex items-center justify-between px-1 text-xs">
                            <span class="font-bold text-emerald-100">Mulai dari</span>
                            <span class="font-extrabold text-base text-white">Rp 74.750 <span class="text-xs font-medium text-emerald-100">/ kirim</span></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Strip Cara Kerja 3 Langkah --}}
            <div class="grid sm:grid-cols-3 gap-3.5">
                <div class="bg-white rounded-2xl border border-[#171A18]/8 p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-[#EFF8F3] text-[#1B6B42] font-extrabold text-sm flex items-center justify-center shrink-0">1</span>
                    <div>
                        <div class="text-xs font-extrabold text-[#171A18]">Pilih Paket &amp; Hari Kirim</div>
                        <p class="text-[11px] text-[#58605B] mt-0.5 leading-relaxed">Sesuaikan ukuran kotak dengan jumlah anggota keluarga dan jadwal terima rutin Anda.</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-[#171A18]/8 p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-[#EFF8F3] text-[#1B6B42] font-extrabold text-sm flex items-center justify-center shrink-0">2</span>
                    <div>
                        <div class="text-xs font-extrabold text-[#171A18]">Bayar Prepaid 1 Bulan</div>
                        <p class="text-[11px] text-[#58605B] mt-0.5 leading-relaxed">Selesaikan pembayaran via QRIS, E-Wallet, atau Virtual Account langsung di aplikasi.</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-[#171A18]/8 p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-[#EFF8F3] text-[#1B6B42] font-extrabold text-sm flex items-center justify-center shrink-0">3</span>
                    <div>
                        <div class="text-xs font-extrabold text-[#171A18]">4× Panen Pagi Tiba Rutin</div>
                        <p class="text-[11px] text-[#58605B] mt-0.5 leading-relaxed">4 jadwal pengiriman otomatis dibuat dan dapat dipantau atau dijeda kapan saja di menu Akun.</p>
                    </div>
                </div>
            </div>

            {{-- 3. Step 1: Pilih Paket TaniBox (Interactive Cards) --}}
            <div>
                <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#1B6B42]">Langkah 1</span>
                        <h2 class="text-lg sm:text-2xl font-extrabold text-[#171A18] mt-0.5">Pilih Paket TaniBox Bulanan</h2>
                        <p class="text-xs sm:text-sm text-[#58605B]">Klik salah satu kotak di bawah ini — ringkasan &amp; total tagihan langsung menyesuaikan otomatis.</p>
                    </div>
                    <div class="text-xs font-bold text-[#135031] px-3 py-1.5 rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20">
                        Terpilih: <strong x-text="activePlan.name"></strong>
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-5 items-stretch">
                    @foreach($plans as $plan)
                        <div
                            role="button"
                            tabindex="0"
                            @click="selectPlan('{{ $plan['slug'] }}', false)"
                            @keydown.enter.prevent="selectPlan('{{ $plan['slug'] }}', false)"
                            class="rounded-2xl bg-white border-2 transition-all duration-200 cursor-pointer flex flex-col overflow-hidden relative"
                            :class="selectedPlan === '{{ $plan['slug'] }}'
                                ? 'border-[#1B6B42] shadow-lg ring-4 ring-[#1B6B42]/12 -translate-y-0.5'
                                : 'border-[#171A18]/10 hover:border-[#1B6B42]/45 hover:shadow-sm'"
                        >
                            {{-- Top Curated Photo Strip --}}
                            <div class="grid grid-cols-3 gap-0.5 bg-[#F4F6F5] h-28 relative">
                                @foreach($plan['thumbs'] ?? [] as $thumb)
                                    <img src="{{ asset($thumb) }}" alt="{{ $plan['name'] }}" class="w-full h-full object-cover">
                                @endforeach
                                <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-transparent"></div>
                                <div class="absolute top-2.5 left-3 flex items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ ! empty($plan['highlight']) ? 'bg-amber-400 text-slate-950' : 'bg-white/95 text-[#171A18]' }}">
                                        {{ $plan['badge'] }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#1B6B42] text-white text-[10px] font-extrabold">
                                        {{ $plan['savings_label'] ?? 'Hemat' }}
                                    </span>
                                </div>
                                <div
                                    x-show="selectedPlan === '{{ $plan['slug'] }}'"
                                    x-cloak
                                    class="absolute top-2.5 right-3 w-7 h-7 rounded-full bg-[#1B6B42] text-white flex items-center justify-center shadow-md"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="absolute bottom-2 left-3 text-[11px] font-extrabold text-white">
                                    {{ $plan['serving_size'] ?? '' }} · 4× Kirim/Bulan
                                </div>
                            </div>

                            <div class="p-5 flex-1 flex flex-col">
                                <h3 class="text-lg font-extrabold text-[#171A18]">{{ $plan['name'] }}</h3>
                                <p class="text-xs text-[#58605B] mt-1">{{ $plan['subtitle'] }}</p>

                                <div class="my-4 pb-4 border-b border-[#171A18]/8">
                                    <div class="flex items-baseline gap-1">
                                        <span class="text-2xl sm:text-3xl font-extrabold text-[#1B6B42] tabular-nums">Rp {{ number_format($plan['price'], 0, ',', '.') }}</span>
                                        <span class="text-xs font-semibold text-[#58605B]">/ bulan</span>
                                    </div>
                                    <div class="text-[11px] font-semibold text-[#58605B] mt-0.5">
                                        Hanya <strong class="text-[#171A18]">Rp {{ number_format($plan['per_delivery_price'], 0, ',', '.') }}</strong> per pengiriman · Gratis Ongkir
                                    </div>
                                </div>

                                <ul class="space-y-2 text-xs text-[#171A18] flex-1">
                                    @foreach($plan['items'] as $li)
                                        <li class="flex items-start gap-2">
                                            <span class="w-4 h-4 rounded-full bg-[#EFF8F3] text-[#1B6B42] font-extrabold text-[10px] flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                            <span class="leading-snug">{{ $li }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <button
                                    type="button"
                                    @click.stop="selectPlan('{{ $plan['slug'] }}', true)"
                                    class="mt-5 w-full h-11 rounded-xl font-extrabold text-xs sm:text-sm transition cursor-pointer flex items-center justify-center gap-1.5"
                                    :class="selectedPlan === '{{ $plan['slug'] }}'
                                        ? 'bg-[#1B6B42] text-white shadow-xs'
                                        : 'bg-[#F4F6F5] text-[#171A18] hover:bg-[#EFF8F3] hover:text-[#135031]'"
                                >
                                    <span x-text="selectedPlan === '{{ $plan['slug'] }}' ? '✓ Paket Ini Dipilih' : 'Pilih Paket Ini'"></span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 4. Step 2: Form Jadwal & Pembayaran In-App --}}
            <div id="tanibox-checkout-section" class="grid lg:grid-cols-12 gap-6 items-start scroll-mt-24">
                <div class="lg:col-span-8 bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                    <div class="px-6 py-5 border-b border-[#171A18]/8 bg-[#FAFAFA]">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#1B6B42]">Langkah 2</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-[#171A18] mt-0.5">Atur Jadwal Rutin &amp; Pembayaran In-App</h2>
                        <p class="text-xs text-[#58605B] mt-0.5">Langganan langsung aktif otomatis segera setelah pembayaran online terverifikasi.</p>
                    </div>

                    <div class="p-6 sm:p-7">
                        @if($errors->any())
                            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if(isset($isStaffPreview) && $isStaffPreview)
                            <div class="rounded-xl bg-slate-100 border border-slate-300 p-5 text-sm text-slate-800">
                                <strong class="block font-extrabold">Mode Pratinjau Tim Internal</strong>
                                <p class="text-xs text-slate-600 mt-1">Akun admin/staff tidak dapat mendaftar langganan TaniBox. Pengelolaan langganan dilakukan melalui menu <a href="{{ route('admin.tanibox.index') }}" class="font-bold text-emerald-700 underline">Langganan TaniBox di Admin OMS</a>.</p>
                            </div>
                        @elseif(! auth()->check())
                            <div class="rounded-2xl bg-[#EFF8F3] border border-[#1B6B42]/25 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="font-extrabold text-sm text-[#135031]">Masuk untuk Aktifkan <span x-text="activePlan.name"></span></div>
                                    <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Akun pelanggan diperlukan agar tagihan bulanan, 4 jadwal pengiriman, dan kontrol jeda/perpanjang tersimpan aman di aplikasi Anda.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold">Masuk</a>
                                    <a href="{{ route('register') }}" class="px-5 py-2.5 rounded-xl border border-[#1B6B42] bg-white text-[#1B6B42] text-xs font-extrabold">Daftar</a>
                                </div>
                            </div>
                        @else
                            <form action="{{ route('tanibox.store') }}" method="POST" class="space-y-6">
                                @csrf
                                <input type="hidden" name="plan_slug" :value="selectedPlan">
                                <input type="hidden" name="delivery_day" :value="deliveryDay">
                                <input type="hidden" name="delivery_slot" :value="deliverySlot">

                                {{-- Data Penerima --}}
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Penerima</label>
                                        <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()->name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nomor HP / WhatsApp Aktif</label>
                                        <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()->phone) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                </div>

                                {{-- Interactive Day Pills --}}
                                <div>
                                    <label class="block text-xs font-extrabold text-[#171A18] mb-2">Pilih Hari Kirim Rutin (1× Setiap Minggu)</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @foreach($deliveryDays as $day)
                                            <button
                                                type="button"
                                                @click="deliveryDay = '{{ $day }}'"
                                                :class="deliveryDay === '{{ $day }}' ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-extrabold' : 'border-[#171A18]/12 bg-white text-[#171A18] hover:border-[#1B6B42]/40 font-semibold'"
                                                class="h-10 rounded-xl border-2 text-xs transition cursor-pointer"
                                            >
                                                {{ $day }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Interactive Time Slot Pills --}}
                                <div>
                                    <label class="block text-xs font-extrabold text-[#171A18] mb-2">Pilih Slot Jam Pengantaran (WITA)</label>
                                    <div class="grid sm:grid-cols-3 gap-2">
                                        @foreach($deliverySlots as $slot)
                                            <button
                                                type="button"
                                                @click="deliverySlot = '{{ $slot }}'"
                                                :class="deliverySlot === '{{ $slot }}' ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-extrabold' : 'border-[#171A18]/12 bg-white text-[#171A18] hover:border-[#1B6B42]/40 font-semibold'"
                                                class="py-2.5 px-3 rounded-xl border-2 text-xs transition cursor-pointer"
                                            >
                                                {{ $slot }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Alamat --}}
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Alamat Pengiriman Rutin</label>
                                    <textarea name="shipping_address" rows="2" required placeholder="Nama jalan, nomor rumah, blok, patokan kurir..." class="w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">{{ old('shipping_address', auth()->user()->address) }}</textarea>
                                </div>

                                {{-- Redesigned E-Commerce Payment Selector (Online Only) --}}
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-xs font-extrabold text-[#171A18]">Metode Pembayaran Online (Prepaid Bulanan)</label>
                                        <span class="text-[11px] font-semibold text-[#58605B]">COD tidak tersedia untuk langganan</span>
                                    </div>
                                    <x-payment-selector
                                        :methods="$onlinePaymentMethods"
                                        model="paymentMethod"
                                        :include-cod="false"
                                    />
                                </div>

                                <button type="submit" class="w-full h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span>Lanjut ke Pembayaran <span x-text="activePlan.name"></span></span>
                                    <x-lucide-arrow-right class="w-4 h-4" />
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Sticky Subscription Summary Card --}}
                <div class="lg:col-span-4 bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 lg:sticky lg:top-24 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#58605B]">Ringkasan Langganan</span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-[#135031] text-[10px] font-extrabold" x-text="activePlan.savings_label"></span>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="grid grid-cols-3 gap-0.5 w-16 h-12 rounded-xl overflow-hidden bg-[#F4F6F5] shrink-0 border border-[#171A18]/10">
                            <template x-for="(img, i) in (activePlan.thumb_urls || [])" :key="i">
                                <img :src="img" alt="" class="w-full h-full object-cover">
                            </template>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-extrabold text-[#171A18] truncate" x-text="activePlan.name"></h3>
                            <p class="text-[11px] text-[#58605B] truncate">Gerai: <strong>{{ $activeStore?->name }}</strong></p>
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#F4F6F5] p-3.5 space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-[#58605B]">Siklus Tagihan</span>
                            <span class="font-bold text-[#171A18]">Bulanan (Prepaid)</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#58605B]">Kuota Kirim</span>
                            <span class="font-bold text-[#171A18]">4× kirim / bulan</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#58605B]">Hari Rutin</span>
                            <span class="font-bold text-[#135031]" x-text="deliveryDay"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#58605B]">Slot Jam</span>
                            <span class="font-bold text-[#171A18] text-right" x-text="deliverySlot"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#58605B]">Ongkos Kirim</span>
                            <span class="font-extrabold text-[#1B6B42]">GRATIS (Rp 0)</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#171A18]/10">
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-extrabold text-[#171A18]">Total Prepaid</span>
                            <span class="text-2xl font-extrabold text-[#D45218] tabular-nums" x-text="rupiah(activePlan.price)"></span>
                        </div>
                        <div class="text-[11px] text-[#58605B] text-right mt-0.5">
                            Setara <strong x-text="rupiah(activePlan.per_delivery_price)"></strong> / kirim
                        </div>
                    </div>

                    <p class="text-[11px] text-[#58605B] leading-relaxed">
                        Status langganan otomatis berubah menjadi <strong>Aktif</strong> begitu pembayaran lunas. Pantau 4 jadwal pengiriman di halaman <strong>Langganan TaniBox</strong> pada menu Akun.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
