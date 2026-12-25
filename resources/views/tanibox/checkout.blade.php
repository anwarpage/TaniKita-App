@extends('layouts.app')

@section('title', 'Checkout '.$selectedPlan['name'].' — TaniKita')

@section('content')
    @php
        $planHeroPhotos = [
            'starter' => 'images/products/bayam.webp',
            'keluarga' => 'images/products/brokoli.jpg',
            'komplit' => 'images/products/beras-sak.jpg',
        ];

        $plansPayload = collect($plans)->map(function (array $p) use ($planHeroPhotos): array {
            return [
                ...$p,
                'hero_url' => asset($planHeroPhotos[$p['slug']] ?? ($p['thumbs'][0] ?? 'images/products/tomat.webp')),
            ];
        })->all();

        $checkoutConfig = [
            'plans' => $plansPayload,
            'selectedPlan' => old('plan_slug', $selectedPlan['slug']),
            'deliveryDay' => old('delivery_day', $deliveryDays[0] ?? 'Setiap Senin'),
            'deliverySlot' => old('delivery_slot', $deliverySlots[0] ?? 'Pagi (08:00 - 11:00 WITA)'),
            'paymentMethod' => old('payment_method', 'qris'),
        ];
    @endphp

    <script>
        window.tanikitaTaniBoxCheckout = function () {
            const cfg = @json($checkoutConfig);
            return {
                plans: cfg.plans || {},
                selectedPlan: cfg.selectedPlan || 'keluarga',
                deliveryDay: cfg.deliveryDay || 'Setiap Senin',
                deliverySlot: cfg.deliverySlot || 'Pagi (08:00 - 11:00 WITA)',
                paymentMethod: cfg.paymentMethod || 'qris',
                changePlanOpen: false,

                get activePlan() {
                    return this.plans[this.selectedPlan] || Object.values(this.plans)[0];
                },

                selectPlan(slug) {
                    if (!this.plans[slug]) return;
                    this.selectedPlan = slug;
                    this.changePlanOpen = false;
                },

                rupiah(n) {
                    return window.formatRupiah(n);
                },
            };
        };
    </script>

    <section class="bg-[#F6F7F5] min-h-[82vh] py-6 sm:py-9" x-data="tanikitaTaniBoxCheckout()">
        <div class="tk-wrap">
            {{-- Top Back Link + Checkout Stepper --}}
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <a href="{{ route('tanibox.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#58605B] hover:text-[#1B6B42] transition-colors">
                    <x-lucide-arrow-left class="w-4 h-4" />
                    <span>Kembali ke Pilihan Paket</span>
                </a>

                <ol class="flex items-center gap-2 text-xs font-semibold text-[#58605B]">
                    <li class="inline-flex items-center gap-1.5 text-[#1B6B42] font-bold">
                        <span class="w-5 h-5 rounded-full bg-[#EFF8F3] text-[#1B6B42] inline-flex items-center justify-center">
                            <x-lucide-check class="w-3 h-3" />
                        </span>
                        <span>Pilih Paket</span>
                    </li>
                    <x-lucide-chevron-right class="w-3.5 h-3.5 text-[#58605B]/50" />
                    <li class="inline-flex items-center gap-1.5 text-[#171A18] font-bold">
                        <span class="w-5 h-5 rounded-full bg-[#1B6B42] text-white text-[11px] inline-flex items-center justify-center">2</span>
                        <span>Jadwal &amp; Pembayaran</span>
                    </li>
                    <x-lucide-chevron-right class="w-3.5 h-3.5 text-[#58605B]/50" />
                    <li class="hidden sm:inline-flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-[#171A18]/10 text-[#58605B] text-[11px] inline-flex items-center justify-center">3</span>
                        <span>Bayar Tagihan</span>
                    </li>
                </ol>
            </div>

            <div class="mb-5">
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">Checkout Langganan TaniBox</h1>
                <p class="text-xs sm:text-sm text-[#58605B] mt-0.5">Lengkapi alamat, jadwal kirim mingguan, dan metode pembayaran Anda.</p>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-xs text-rose-800">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('tanibox.store') }}" method="POST" class="grid lg:grid-cols-12 gap-6 items-start">
                @csrf
                <input type="hidden" name="plan_slug" :value="selectedPlan">
                <input type="hidden" name="delivery_day" :value="deliveryDay">
                <input type="hidden" name="delivery_slot" :value="deliverySlot">

                {{-- Left Column: Checkout Steps --}}
                <div class="lg:col-span-8 space-y-5">
                    {{-- Selected Package Card --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-4 min-w-0">
                                <img :src="activePlan.hero_url" :alt="activePlan.name" class="w-16 h-16 rounded-xl object-cover bg-[#F6F7F5] shrink-0">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-extrabold text-[#171A18]" x-text="activePlan.name"></h2>
                                        <span class="px-2 py-0.5 rounded-md bg-[#EFF8F3] text-[#135031] text-[11px] font-bold" x-text="activePlan.savings_label"></span>
                                    </div>
                                    <p class="text-xs text-[#58605B] mt-0.5" x-text="activePlan.serving_size + ' · 4× pengiriman per bulan'"></p>
                                    <div class="text-sm font-extrabold text-[#D45218] mt-1 tabular-nums">
                                        <span x-text="rupiah(activePlan.price)"></span>
                                        <span class="text-xs font-medium text-[#58605B]">/ bulan</span>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="changePlanOpen = !changePlanOpen"
                                class="px-3.5 h-9 rounded-xl border border-[#171A18]/15 hover:border-[#1B6B42] text-xs font-bold text-[#171A18] hover:text-[#1B6B42] transition-colors cursor-pointer"
                            >
                                <span x-text="changePlanOpen ? 'Tutup Pilihan' : 'Ganti Paket'"></span>
                            </button>
                        </div>

                        <div x-show="changePlanOpen" x-cloak class="mt-4 pt-4 border-t border-[#171A18]/8 grid sm:grid-cols-3 gap-2.5">
                            @foreach($plans as $p)
                                <button
                                    type="button"
                                    @click="selectPlan('{{ $p['slug'] }}')"
                                    :class="selectedPlan === '{{ $p['slug'] }}' ? 'border-[#1B6B42] bg-[#EFF8F3]/70' : 'border-[#171A18]/12 hover:border-[#1B6B42]/50 bg-white'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer"
                                >
                                    <div class="text-xs font-extrabold text-[#171A18]">{{ $p['name'] }}</div>
                                    <div class="text-xs font-bold text-[#1B6B42] mt-1 tabular-nums">Rp {{ number_format($p['price'], 0, ',', '.') }}/bln</div>
                                    <div class="text-[11px] text-[#58605B] mt-0.5">{{ $p['serving_size'] ?? '' }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Recipient & Address --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-extrabold text-[#171A18]">Alamat Pengiriman</h2>
                            <span class="text-xs text-[#58605B]">Gerai: <strong class="text-[#171A18]">{{ $activeStore?->name }}</strong></span>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="tbx-name" class="block text-xs font-bold text-[#171A18] mb-1.5">Nama Penerima</label>
                                <input
                                    id="tbx-name"
                                    type="text"
                                    name="customer_name"
                                    required
                                    value="{{ old('customer_name', auth()->user()->name) }}"
                                    class="w-full h-11 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42] transition"
                                >
                            </div>
                            <div>
                                <label for="tbx-phone" class="block text-xs font-bold text-[#171A18] mb-1.5">Nomor HP / WhatsApp</label>
                                <input
                                    id="tbx-phone"
                                    type="text"
                                    name="customer_phone"
                                    required
                                    value="{{ old('customer_phone', auth()->user()->phone) }}"
                                    class="w-full h-11 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42] transition"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="tbx-address" class="block text-xs font-bold text-[#171A18] mb-1.5">Alamat Lengkap</label>
                            <textarea
                                id="tbx-address"
                                name="shipping_address"
                                rows="3"
                                required
                                placeholder="Nama jalan, nomor rumah, RT/RW, patokan..."
                                class="w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42] transition"
                            >{{ old('shipping_address', auth()->user()->address) }}</textarea>
                        </div>
                    </div>

                    {{-- Delivery Schedule --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 space-y-5">
                        <div>
                            <h2 class="text-base font-extrabold text-[#171A18]">Jadwal Pengiriman Mingguan</h2>
                            <p class="text-xs text-[#58605B] mt-0.5">Paket akan dikirim rutin setiap minggu pada hari dan jam yang Anda pilih.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#171A18] mb-2">Hari Kirim</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                @foreach($deliveryDays as $day)
                                    <button
                                        type="button"
                                        @click="deliveryDay = '{{ $day }}'"
                                        :class="deliveryDay === '{{ $day }}' ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-extrabold' : 'border-[#171A18]/12 bg-white text-[#171A18] hover:border-[#171A18]/30 font-semibold'"
                                        class="h-11 rounded-xl border text-xs transition cursor-pointer"
                                    >{{ $day }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#171A18] mb-2">Slot Jam (WITA)</label>
                            <div class="grid sm:grid-cols-3 gap-2.5">
                                @foreach($deliverySlots as $slot)
                                    <button
                                        type="button"
                                        @click="deliverySlot = '{{ $slot }}'"
                                        :class="deliverySlot === '{{ $slot }}' ? 'border-[#1B6B42] bg-[#EFF8F3] text-[#135031] font-extrabold' : 'border-[#171A18]/12 bg-white text-[#171A18] hover:border-[#171A18]/30 font-semibold'"
                                        class="py-3 px-3 rounded-xl border text-xs transition cursor-pointer"
                                    >{{ $slot }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Online Payment Method --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 space-y-4">
                        <div>
                            <h2 class="text-base font-extrabold text-[#171A18]">Metode Pembayaran</h2>
                            <p class="text-xs text-[#58605B] mt-0.5">Langganan aktif otomatis setelah pembayaran terverifikasi.</p>
                        </div>
                        <x-payment-selector :methods="$onlinePaymentMethods" model="paymentMethod" :include-cod="false" />
                    </div>
                </div>

                {{-- Right Column: Sticky Order Summary --}}
                <aside class="lg:col-span-4 bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 lg:sticky lg:top-24 space-y-4">
                    <h2 class="text-base font-extrabold text-[#171A18]">Ringkasan Langganan</h2>

                    <div class="space-y-2.5 text-xs pb-4 border-b border-[#171A18]/8">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#58605B]">Paket</span>
                            <span class="font-bold text-[#171A18] text-right" x-text="activePlan.name"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#58605B]">Gerai</span>
                            <span class="font-bold text-[#171A18] text-right">{{ $activeStore?->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#58605B]">Frekuensi</span>
                            <span class="font-bold text-[#171A18]">4× kirim / bulan</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#58605B]">Jadwal</span>
                            <span class="font-bold text-[#135031] text-right" x-text="deliveryDay"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#58605B]">Slot Jam</span>
                            <span class="font-semibold text-[#171A18] text-right" x-text="deliverySlot"></span>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs pb-4 border-b border-[#171A18]/8">
                        <div class="flex items-center justify-between">
                            <span class="text-[#58605B]">Harga Paket</span>
                            <span class="font-bold text-[#171A18] tabular-nums" x-text="rupiah(activePlan.price)"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-[#58605B]">Ongkir TaniExpress (4×)</span>
                            <span class="font-bold text-[#1B6B42]">Gratis</span>
                        </div>
                    </div>

                    <div class="flex items-baseline justify-between">
                        <span class="text-sm font-extrabold text-[#171A18]">Total Pembayaran</span>
                        <span class="text-2xl font-extrabold text-[#D45218] tabular-nums" x-text="rupiah(activePlan.price)"></span>
                    </div>

                    <button
                        type="submit"
                        class="tk-btn w-full h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm transition inline-flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>Buat Tagihan &amp; Bayar</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </button>

                    <div class="flex items-center justify-center gap-1.5 text-[11px] text-[#58605B]">
                        <x-lucide-shield-check class="w-3.5 h-3.5 text-[#1B6B42]" />
                        <span>Pembayaran aman &amp; otomatis via Midtrans</span>
                    </div>
                </aside>
            </form>
        </div>
    </section>
@endsection
