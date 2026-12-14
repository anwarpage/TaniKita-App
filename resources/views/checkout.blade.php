@extends('layouts.app')

@section('title', 'Checkout — TaniKita')

@push('head')
    @if($midtransConfigured)
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $zonesJs = $zones->map(fn ($z) => [
            'id' => $z->id,
            'name' => $z->name,
            'coverage_areas' => $z->coverage_areas,
            'distance' => $z->distanceLabel(),
            'delivery_fee' => (int) $z->delivery_fee,
            'instant_extra_fee' => (int) $z->instant_extra_fee,
            'estimated_minutes' => (int) $z->estimated_minutes,
        ])->values();

        $defaultZoneId = (int) ($zones->first()?->id ?? 0);

        $paymentMethodsMeta = collect($paymentMethods)->mapWithKeys(fn ($m, $code) => [
            $code => [
                'label' => $m['short_label'] ?? $m['label'],
                'logo' => ! empty($m['logo']) ? asset($m['logo']) : null,
            ],
        ])->all();

        $checkoutConfig = [
            'oldFulfillment' => old('fulfillment_type'),
            'defaultService' => $isInstantAvailable ? 'instant' : 'scheduled',
            'deliveryService' => old('delivery_service', $isInstantAvailable ? 'instant' : 'scheduled'),
            'zones' => $zonesJs,
            'zoneId' => (int) old('delivery_zone_id', $defaultZoneId),
            'slotsByService' => $slotsByService,
            'selectedSlot' => old('delivery_slot', ''),
            'paymentMethod' => old('payment_method', 'qris'),
            'paymentMethodsMeta' => $paymentMethodsMeta,
            'subtotal' => (int) $cart['subtotal'],
            'itemSavings' => (int) ($cart['savings'] ?? 0),
            'freeDeliveryMin' => (int) ($store->free_delivery_min ?? 100000),
            'instantFreeSurcharge' => (int) $instantFreeSurcharge,
            'fallbackFee' => (int) ($store->delivery_fee ?? 10000),
            'codMaxAmount' => (int) $codMaxAmount,
            'midtransConfigured' => (bool) $midtransConfigured,
        ];
    @endphp

    <script>
        window.tanikitaCheckout = function () {
            const cfg = @json($checkoutConfig);

            return {
                fulfillment: cfg.oldFulfillment || localStorage.getItem('tanikita_fulfillment') || 'delivery',
                deliveryService: cfg.deliveryService || cfg.defaultService,
                defaultService: cfg.defaultService,
                zones: cfg.zones || [],
                zoneId: Number(cfg.zoneId || 0),
                slotsByService: cfg.slotsByService || {},
                selectedSlot: cfg.selectedSlot || '',
                paymentMethod: cfg.paymentMethod || 'qris',
                paymentMethodsMeta: cfg.paymentMethodsMeta || {},
                submitting: false,
                showAllItems: false,
                errorMessage: '',
                subtotal: Number(cfg.subtotal || 0),
                itemSavings: Number(cfg.itemSavings || 0),
                freeDeliveryMin: Number(cfg.freeDeliveryMin || 100000),
                instantFreeSurcharge: Number(cfg.instantFreeSurcharge || 50000),
                fallbackFee: Number(cfg.fallbackFee || 10000),
                codMaxAmount: Number(cfg.codMaxAmount || 500000),
                midtransConfigured: Boolean(cfg.midtransConfigured),

                init() {
                    if (this.fulfillment !== 'pickup' && this.fulfillment !== 'delivery') {
                        this.fulfillment = 'delivery';
                    }
                    if (this.fulfillment === 'pickup') {
                        this.deliveryService = 'pickup';
                    } else if (this.deliveryService === 'pickup') {
                        this.deliveryService = this.defaultService;
                    }
                    this.ensureValidSlot();

                    this.$watch('fulfillment', (mode) => {
                        localStorage.setItem('tanikita_fulfillment', mode);
                        if (mode === 'pickup') {
                            this.deliveryService = 'pickup';
                        } else if (this.deliveryService === 'pickup') {
                            this.deliveryService = this.defaultService;
                        }
                        this.ensureValidSlot();
                    });

                    this.$watch('deliveryService', () => {
                        this.ensureValidSlot();
                    });

                    this.$watch('grandTotal', (val) => {
                        if (val > this.codMaxAmount && this.paymentMethod === 'cod') {
                            this.paymentMethod = 'qris';
                        }
                    });
                },

                get activeZone() {
                    return this.zones.find((z) => Number(z.id) === Number(this.zoneId)) || this.zones[0] || null;
                },

                get currentSlots() {
                    const key = this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService;
                    return this.slotsByService[key] || [];
                },

                ensureValidSlot() {
                    const slots = this.currentSlots;
                    if (!slots.length) {
                        this.selectedSlot = '';
                        return;
                    }
                    if (!slots.some((s) => s.value === this.selectedSlot)) {
                        this.selectedSlot = slots[0].value;
                    }
                },

                baseFeeFor(service) {
                    if (service === 'pickup') {
                        return 0;
                    }
                    const zoneFee = this.activeZone ? Number(this.activeZone.delivery_fee) : this.fallbackFee;
                    const extra = service === 'instant'
                        ? (this.activeZone ? Number(this.activeZone.instant_extra_fee) : 5000)
                        : 0;
                    return zoneFee + extra;
                },

                freeMinFor(service) {
                    if (service === 'pickup') {
                        return 0;
                    }
                    return service === 'instant'
                        ? this.freeDeliveryMin + this.instantFreeSurcharge
                        : this.freeDeliveryMin;
                },

                feeFor(service) {
                    if (service === 'pickup') {
                        return 0;
                    }
                    return this.subtotal >= this.freeMinFor(service) ? 0 : this.baseFeeFor(service);
                },

                get effectiveFreeMin() {
                    return this.freeMinFor(this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService);
                },

                get freeRemaining() {
                    if (this.fulfillment === 'pickup') {
                        return 0;
                    }
                    return Math.max(0, this.effectiveFreeMin - this.subtotal);
                },

                get freeProgress() {
                    if (this.fulfillment === 'pickup' || this.effectiveFreeMin <= 0) {
                        return 100;
                    }
                    return Math.min(100, Math.round((this.subtotal / this.effectiveFreeMin) * 100));
                },

                get baseDeliveryFee() {
                    return this.baseFeeFor(this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService);
                },

                get deliveryFee() {
                    return this.feeFor(this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService);
                },

                get deliverySavings() {
                    if (this.fulfillment === 'pickup') {
                        return 0;
                    }
                    return Math.max(0, this.baseDeliveryFee - this.deliveryFee);
                },

                get totalSavings() {
                    return this.itemSavings + this.deliverySavings;
                },

                get grandTotal() {
                    return this.subtotal + this.deliveryFee;
                },

                get codAllowed() {
                    return this.grandTotal <= this.codMaxAmount;
                },

                get selectedPaymentMeta() {
                    return this.paymentMethodsMeta[this.paymentMethod] || null;
                },

                rupiah(n) {
                    return window.formatRupiah(n);
                },

                async handleSubmit(event) {
                    if (!this.midtransConfigured || this.paymentMethod === 'cod' || typeof window.snap === 'undefined') {
                        if (this.submitting) {
                            event.preventDefault();
                            return;
                        }
                        this.submitting = true;
                        return;
                    }

                    event.preventDefault();
                    if (this.submitting) {
                        return;
                    }
                    this.submitting = true;
                    this.errorMessage = '';

                    try {
                        const formData = new FormData(event.target);
                        const res = await fetch(event.target.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: formData,
                        });
                        const data = await res.json();

                        if (!res.ok || !data.ok) {
                            const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                            this.errorMessage = firstError || data.message || 'Gagal memproses checkout. Periksa kembali isian Anda.';
                            this.submitting = false;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }

                        if (data.snap_token) {
                            window.openMidtransSnap(data.snap_token, data.sync_url, data.redirect_url);
                        } else {
                            window.location.href = data.redirect_url;
                        }
                    } catch (e) {
                        this.errorMessage = 'Terjadi gangguan jaringan saat membuat pesanan. Silakan coba lagi.';
                        this.submitting = false;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },
            };
        };
    </script>

    <section class="bg-[#F4F6F5] min-h-[82vh] py-6 sm:py-8 pb-28 lg:pb-12" x-data="tanikitaCheckout()">
        <div class="tk-wrap">
            {{-- Blibli-Style Focused Checkout Header & Stepper --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/10 px-4 sm:px-6 py-4 mb-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <ol class="flex items-center gap-2 text-xs font-bold text-[#58605B]">
                        <li class="inline-flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-[#EFF8F3] text-[#1B6B42] inline-flex items-center justify-center">
                                <x-lucide-check class="w-3 h-3 stroke-[2.8]" />
                            </span>
                            <a href="{{ route('cart.index') }}" class="hover:text-[#1B6B42] transition">Keranjang</a>
                        </li>
                        <li class="text-[#171A18]/30"><x-lucide-chevron-right class="w-3.5 h-3.5" /></li>
                        <li class="inline-flex items-center gap-1.5 text-[#1B6B42]">
                            <span class="w-5 h-5 rounded-full bg-[#1B6B42] text-white inline-flex items-center justify-center text-[11px] font-extrabold">2</span>
                            <span>Pengiriman &amp; Pembayaran</span>
                        </li>
                        <li class="text-[#171A18]/30"><x-lucide-chevron-right class="w-3.5 h-3.5" /></li>
                        <li class="inline-flex items-center gap-1.5 text-[#58605B]/75">
                            <span class="w-5 h-5 rounded-full bg-[#F4F6F5] text-[#58605B] inline-flex items-center justify-center text-[11px] font-extrabold">3</span>
                            <span>Selesai</span>
                        </li>
                    </ol>
                    <h1 class="text-lg sm:text-xl font-extrabold text-[#171A18] mt-1.5">
                        {{ ($checkoutMode ?? 'cart') === 'buy_now' ? 'Checkout Cepat (Beli Langsung)' : 'Checkout Pesanan' }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 text-xs font-bold text-[#135031]">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4M4 10h16v9a1 1 0 01-1 1H5a1 1 0 01-1-1v-9z"/></svg>
                        <span>Gerai: <strong>{{ $store->name }}</strong></span>
                    </div>
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F4F6F5] text-[11px] font-bold text-[#58605B]">
                        <svg class="w-3.5 h-3.5 text-[#1B6B42]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m5.25 2.25a8.25 8.25 0 11-16.5 0 8.25 8.25 0 0116.5 0z"/></svg>
                        Garansi Segar
                    </span>
                </div>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                    <div class="font-extrabold mb-1">Periksa kembali data checkout Anda:</div>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="errorMessage" x-cloak class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs font-bold text-rose-800" x-text="errorMessage"></div>

            <form id="checkout-form" action="{{ route('checkout.store') }}" method="POST" @submit="handleSubmit($event)" class="grid lg:grid-cols-12 gap-5 items-start">
                @csrf
                <input type="hidden" name="checkout_mode" value="{{ $checkoutMode ?? 'cart' }}">
                <input type="hidden" name="fulfillment_type" :value="fulfillment">
                <input type="hidden" name="delivery_service" :value="fulfillment === 'pickup' ? 'pickup' : deliveryService">

                {{-- LEFT COLUMN: 3 Structured Cards (Blibli x Alfagift x Indogrosir) --}}
                <div class="lg:col-span-8 space-y-4">

                    {{-- CARD 1: Metode Terima & Alamat Pengiriman (Blibli + Alfagift First) --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                        {{-- Mode Switcher Header --}}
                        <div class="px-5 py-4 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-[#1B6B42] text-white text-xs font-extrabold inline-flex items-center justify-center">1</span>
                                <div>
                                    <h2 class="text-sm sm:text-base font-extrabold text-[#171A18]">Alamat &amp; Cara Terima Pesanan</h2>
                                    <p class="text-[11px] text-[#58605B]">Pilih diantar kurir gerai atau ambil sendiri tanpa antre.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 rounded-xl bg-[#F4F6F5] p-1 border border-[#171A18]/10 text-xs font-extrabold w-full sm:w-auto">
                                <button
                                    type="button"
                                    @click="fulfillment = 'delivery'"
                                    :class="fulfillment === 'delivery' ? 'bg-[#1B6B42] text-white shadow-xs' : 'text-[#58605B] hover:text-[#171A18]'"
                                    class="px-3.5 py-2 rounded-lg transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                                    <span>Antar Alamat</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fulfillment = 'pickup'"
                                    :class="fulfillment === 'pickup' ? 'bg-[#1B6B42] text-white shadow-xs' : 'text-[#58605B] hover:text-[#171A18]'"
                                    class="px-3.5 py-2 rounded-lg transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614"/></svg>
                                    <span>Ambil di Gerai (Rp 0)</span>
                                </button>
                            </div>
                        </div>

                        <div class="p-5 space-y-5">
                            {{-- Pickup Info Banner (Fore x Alfagift Click & Collect) --}}
                            <div x-show="fulfillment === 'pickup'" x-cloak class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-[#1B6B42]">
                                        <span>Click &amp; Collect · Gratis Ongkir</span>
                                    </div>
                                    <div class="text-sm font-extrabold text-[#171A18]">{{ $store->name }}</div>
                                    <p class="text-xs text-[#58605B]">{{ $store->address }} · Buka {{ $store->opening_hours }}</p>
                                    <p class="text-[11px] font-semibold text-[#135031] pt-0.5">
                                        ✓ Tunjukkan <strong>Kode Ambil (PK-XXXX)</strong> ke kasir setelah bayar — pesanan disiapkan tanpa antre.
                                    </p>
                                </div>
                                <div class="shrink-0 px-3 py-2 rounded-xl bg-white border border-[#1B6B42]/20 text-center">
                                    <div class="text-[10px] font-bold uppercase text-[#58605B]">Estimasi Siap</div>
                                    <div class="text-sm font-extrabold text-[#1B6B42]">30–45 mnt</div>
                                </div>
                            </div>

                            {{-- Recipient Data --}}
                            <div class="grid sm:grid-cols-3 gap-3.5 text-xs">
                                <div>
                                    <label class="block font-bold text-[#171A18] mb-1">Nama Penerima</label>
                                    <input
                                        type="text"
                                        name="customer_name"
                                        required
                                        value="{{ old('customer_name', auth()->user()?->name) }}"
                                        class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition"
                                    >
                                </div>
                                <div>
                                    <label class="block font-bold text-[#171A18] mb-1">No. HP / WhatsApp</label>
                                    <input
                                        type="text"
                                        name="customer_phone"
                                        required
                                        value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                        class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition"
                                    >
                                </div>
                                <div>
                                    <label class="block font-bold text-[#171A18] mb-1">Email Nota Digital</label>
                                    <input
                                        type="email"
                                        name="customer_email"
                                        required
                                        value="{{ old('customer_email', auth()->user()?->email) }}"
                                        class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition"
                                    >
                                </div>
                            </div>

                            {{-- Delivery Address + Indogrosir Zone Selector --}}
                            <div x-show="fulfillment === 'delivery'" class="space-y-4">
                                <div class="text-xs">
                                    <label class="block font-bold text-[#171A18] mb-1">Alamat Lengkap Pengantaran</label>
                                    <textarea
                                        name="shipping_address"
                                        rows="2"
                                        :required="fulfillment === 'delivery'"
                                        placeholder="Nama jalan, nomor rumah, RT/RW, patokan pagar/warna rumah untuk kurir..."
                                        class="w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42] transition"
                                    >{{ old('shipping_address', auth()->user()?->address) }}</textarea>
                                </div>

                                @if($zones->isNotEmpty())
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="text-xs font-bold text-[#171A18]">Zona Jarak Pengiriman ({{ $store->city }})</label>
                                            <span class="text-[11px] text-[#58605B]">Tarif berbasis jarak gerai</span>
                                        </div>
                                        <div class="grid sm:grid-cols-3 gap-2.5">
                                            @foreach($zones as $z)
                                                <label
                                                    class="p-3 rounded-xl border-2 cursor-pointer transition block relative"
                                                    :class="Number(zoneId) === {{ $z->id }} ? 'border-[#1B6B42] bg-[#EFF8F3]/70' : 'border-[#171A18]/12 hover:border-[#1B6B42]/40 bg-white'"
                                                >
                                                    <input type="radio" name="delivery_zone_id" value="{{ $z->id }}" x-model.number="zoneId" class="sr-only">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span class="text-xs font-extrabold text-[#171A18]">{{ $z->name }}</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-white border border-[#171A18]/10 text-[10px] font-extrabold text-[#1B6B42]">{{ $z->distanceLabel() }}</span>
                                                    </div>
                                                    <div class="text-[11px] text-[#58605B] mt-1 line-clamp-1" title="{{ $z->coverage_areas }}">{{ $z->coverage_areas }}</div>
                                                    <div class="mt-2 flex items-center justify-between text-xs">
                                                        <span class="font-extrabold text-[#171A18]">Rp {{ number_format($z->delivery_fee, 0, ',', '.') }}</span>
                                                        <span class="text-[10px] font-semibold text-[#58605B]">~{{ $z->estimated_minutes }} mnt</span>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Alfagift-Style Free Shipping Progress Bar --}}
                                <div
                                    class="rounded-xl p-3.5 border text-xs transition"
                                    :class="freeRemaining === 0 ? 'bg-[#EFF8F3] border-[#1B6B42]/25 text-[#135031]' : 'bg-amber-50/80 border-amber-200 text-amber-950'"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <template x-if="freeRemaining === 0">
                                            <span class="font-extrabold">✓ Selamat! Pesanan ini sudah memenuhi syarat Gratis Ongkir.</span>
                                        </template>
                                        <template x-if="freeRemaining > 0">
                                            <span>
                                                Tambah belanja <strong x-text="rupiah(freeRemaining)"></strong> lagi untuk <strong>Gratis Ongkir</strong> (<span x-text="deliveryService === 'instant' ? 'Instan' : 'Reguler'"></span>)!
                                            </span>
                                        </template>
                                        <a x-show="freeRemaining > 0" href="{{ route('catalog') }}" class="font-extrabold text-[#1B6B42] hover:underline shrink-0">+ Tambah Produk</a>
                                    </div>
                                    <div class="mt-2 h-1.5 w-full rounded-full bg-black/10 overflow-hidden">
                                        <div class="h-full rounded-full bg-[#1B6B42] transition-all duration-300" :style="'width: ' + freeProgress + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- CARD 2: Daftar Pesanan, Kurir & Slot Waktu (Blibli Shipment Card + Alfagift Delivery Options) --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                        <div class="px-5 py-4 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-3 bg-[#FAFAFA]">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-[#1B6B42] text-white text-xs font-extrabold inline-flex items-center justify-center">2</span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-sm sm:text-base font-extrabold text-[#171A18]">Pesanan dari {{ $store->name }}</h2>
                                        <span class="hidden sm:inline-block px-2 py-0.5 rounded bg-emerald-100 text-[#135031] text-[10px] font-extrabold">{{ $cart['count'] }} item segar</span>
                                    </div>
                                    <p class="text-[11px] text-[#58605B]">Dikemas langsung oleh tim gerai dengan kontrol suhu segar.</p>
                                </div>
                            </div>
                            <a href="{{ route('cart.index') }}" class="text-xs font-extrabold text-[#1B6B42] hover:underline">Ubah Keranjang</a>
                        </div>

                        {{-- Product List Inside Shipment Card (Blibli / Indogrosir Style) --}}
                        @php
                            $itemCount = count($cart['items']);
                            $hasManyItems = $itemCount > 3;
                        @endphp
                        <div class="divide-y divide-[#171A18]/8 px-5" :class="showAllItems ? 'max-h-96 overflow-y-auto' : ''">
                            @foreach($cart['items'] as $idx => $item)
                                <div class="py-3.5 flex items-center gap-3.5" @if($idx >= 3) x-show="showAllItems" x-cloak @endif>
                                    <img
                                        src="{{ asset($item['product']->image ?? 'images/products/tomat.webp') }}"
                                        alt="{{ $item['product']->name }}"
                                        class="w-14 h-14 rounded-xl object-cover bg-[#F4F6F5] border border-[#171A18]/8 shrink-0"
                                    >
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs sm:text-sm font-extrabold text-[#171A18] truncate">{{ $item['product']->name }}</div>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px] text-[#58605B]">
                                            <span class="px-1.5 py-0.5 rounded bg-[#F4F6F5] font-bold text-[#171A18]">{{ $item['unit'] }}</span>
                                            <span>{{ $item['quantity'] }} × Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</span>
                                            @if(!empty($item['is_flash_sale']))
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-extrabold text-[10px]">Tebus Sore</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-xs sm:text-sm font-extrabold text-[#171A18] tabular-nums">
                                            Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($hasManyItems)
                            <div class="px-5 pb-3 pt-1">
                                <button
                                    type="button"
                                    @click="showAllItems = !showAllItems"
                                    class="w-full py-2 px-3 rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] hover:bg-[#F4F6F5] text-xs font-extrabold text-[#1B6B42] inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                                >
                                    <span x-text="showAllItems ? 'Sembunyikan sebagian' : 'Lihat semua ({{ $itemCount }} produk)'"></span>
                                    <x-lucide-chevron-down class="w-3.5 h-3.5 transition-transform duration-200" ::class="showAllItems ? 'rotate-180' : ''" />
                                </button>
                            </div>
                        @endif

                        <div class="p-5 pt-4 border-t border-[#171A18]/8 space-y-5 bg-[#FCFCFC]">
                            {{-- Service Tier Selection (Alfagift Style with Live Price) --}}
                            <div x-show="fulfillment === 'delivery'" class="space-y-2.5">
                                <label class="block text-xs font-extrabold text-[#171A18]">Pilih Layanan Pengiriman</label>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <button
                                        type="button"
                                        @click="deliveryService = 'instant'"
                                        :class="deliveryService === 'instant' ? 'border-[#1B6B42] bg-[#EFF8F3]/75 ring-1 ring-[#1B6B42]/20' : 'border-[#171A18]/12 bg-white hover:border-[#1B6B42]/40'"
                                        class="p-3.5 rounded-xl border-2 text-left transition cursor-pointer flex flex-col justify-between gap-2"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs font-extrabold text-[#171A18]">Pengiriman Instan</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-extrabold">60–90 mnt</span>
                                                </div>
                                                <p class="text-[11px] text-[#58605B] mt-1">Prioritas kurir langsung. Gratis ongkir min. <strong x-text="rupiah(freeMinFor('instant'))"></strong>.</p>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <template x-if="feeFor('instant') === 0">
                                                    <div>
                                                        <div class="text-[10px] line-through text-[#58605B]" x-text="rupiah(baseFeeFor('instant'))"></div>
                                                        <div class="text-xs font-extrabold text-[#1B6B42]">GRATIS</div>
                                                    </div>
                                                </template>
                                                <template x-if="feeFor('instant') > 0">
                                                    <div class="text-xs font-extrabold text-[#171A18] tabular-nums" x-text="rupiah(feeFor('instant'))"></div>
                                                </template>
                                            </div>
                                        </div>
                                    </button>

                                    <button
                                        type="button"
                                        @click="deliveryService = 'scheduled'"
                                        :class="deliveryService === 'scheduled' ? 'border-[#1B6B42] bg-[#EFF8F3]/75 ring-1 ring-[#1B6B42]/20' : 'border-[#171A18]/12 bg-white hover:border-[#1B6B42]/40'"
                                        class="p-3.5 rounded-xl border-2 text-left transition cursor-pointer flex flex-col justify-between gap-2"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs font-extrabold text-[#171A18]">Reguler / Terjadwal</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[10px] font-extrabold">Hemat</span>
                                                </div>
                                                <p class="text-[11px] text-[#58605B] mt-1">Slot Same-Day / Besok. Gratis ongkir min. <strong x-text="rupiah(freeMinFor('scheduled'))"></strong>.</p>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <template x-if="feeFor('scheduled') === 0">
                                                    <div>
                                                        <div class="text-[10px] line-through text-[#58605B]" x-text="rupiah(baseFeeFor('scheduled'))"></div>
                                                        <div class="text-xs font-extrabold text-[#1B6B42]">GRATIS</div>
                                                    </div>
                                                </template>
                                                <template x-if="feeFor('scheduled') > 0">
                                                    <div class="text-xs font-extrabold text-[#171A18] tabular-nums" x-text="rupiah(feeFor('scheduled'))"></div>
                                                </template>
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            {{-- Dynamic Time Slot Picker (WITA) --}}
                            <div>
                                <label class="block text-xs font-extrabold text-[#171A18] mb-2">
                                    <span x-text="fulfillment === 'pickup' ? 'Pilih Jam Ambil di Gerai (WITA)' : 'Pilih Jendela Waktu Pengantaran (WITA)'"></span>
                                </label>
                                <div class="grid sm:grid-cols-2 gap-2">
                                    <template x-for="slot in currentSlots" :key="slot.value">
                                        <label
                                            class="p-3 rounded-xl border-2 cursor-pointer transition flex items-center justify-between gap-2 text-xs bg-white"
                                            :class="selectedSlot === slot.value ? 'border-[#1B6B42] bg-[#EFF8F3] font-bold text-[#135031]' : 'border-[#171A18]/12 hover:border-[#1B6B42]/40 text-[#171A18]'"
                                        >
                                            <div class="flex items-center gap-2 min-w-0">
                                                <input type="radio" name="delivery_slot" :value="slot.value" x-model="selectedSlot" class="accent-[#1B6B42]" required>
                                                <span class="truncate" x-text="slot.label"></span>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-md bg-white border border-[#171A18]/10 text-[10px] font-extrabold shrink-0" x-text="slot.badge"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            {{-- Order Note --}}
                            <div class="text-xs">
                                <label class="block font-bold text-[#171A18] mb-1">Catatan untuk Tim Gerai / Kurir (Opsional)</label>
                                <input
                                    type="text"
                                    name="notes"
                                    value="{{ old('notes') }}"
                                    placeholder="Misal: pilih alpukat yang matang besok, titip di pos satpam"
                                    class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42] transition"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- CARD 3: Metode Pembayaran (Blibli x Alfagift Clean Radio List) --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                        <div class="px-5 py-4 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-[#1B6B42] text-white text-xs font-extrabold inline-flex items-center justify-center">3</span>
                                <div>
                                    <h2 class="text-sm sm:text-base font-extrabold text-[#171A18]">Metode Pembayaran</h2>
                                    <p class="text-[11px] text-[#58605B]">
                                        {{ $midtransConfigured ? 'Pembayaran aman via Midtrans Snap — popup terbuka langsung di halaman ini.' : 'Pilih metode pembayaran yang paling nyaman untuk Anda.' }}
                                    </p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-[#F4F6F5] text-[10px] font-extrabold text-[#58605B]">Verifikasi Otomatis</span>
                        </div>

                        <div class="p-5">
                            <x-payment-selector
                                :methods="$paymentMethods"
                                model="paymentMethod"
                                :include-cod="true"
                                :cod-max-amount="$codMaxAmount"
                                :midtrans-configured="$midtransConfigured"
                            />
                        </div>
                    </div>
                </div>

                {{-- RIGHT COLUMN: Sticky Ringkasan Belanja (Blibli x Indogrosir Style) --}}
                <div class="lg:col-span-4">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 lg:sticky lg:top-24 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-[#171A18]/8">
                            <h2 class="text-sm sm:text-base font-extrabold text-[#171A18]">Ringkasan Belanja</h2>
                            <span class="text-xs font-bold text-[#58605B]">{{ $cart['count'] }} barang</span>
                        </div>

                        {{-- Delivery & Payment Summary Pill --}}
                        <div class="rounded-xl bg-[#F4F6F5] px-3.5 py-2.5 text-[11px] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#58605B] font-semibold">Metode</span>
                                <span class="font-extrabold text-[#171A18]" x-text="fulfillment === 'pickup' ? 'Ambil di Gerai' : (deliveryService === 'instant' ? 'Antar Instan' : 'Antar Terjadwal')"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2" x-show="selectedSlot">
                                <span class="text-[#58605B] font-semibold">Jadwal</span>
                                <span class="font-bold text-[#135031] truncate max-w-[180px]" x-text="selectedSlot"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2" x-show="selectedPaymentMeta">
                                <span class="text-[#58605B] font-semibold">Pembayaran</span>
                                <span class="inline-flex items-center gap-1.5 font-extrabold text-[#171A18]">
                                    <template x-if="selectedPaymentMeta && selectedPaymentMeta.logo">
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-[#171A18]/10 inline-flex items-center justify-center">
                                            <img :src="selectedPaymentMeta.logo" :alt="selectedPaymentMeta.label" class="h-3 w-auto max-w-[36px] object-contain">
                                        </span>
                                    </template>
                                    <span x-text="selectedPaymentMeta ? selectedPaymentMeta.label : ''"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Cost Breakdown --}}
                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between text-[#58605B]">
                                <span>Total Harga ({{ $cart['count'] }} barang)</span>
                                <span class="font-bold text-[#171A18] tabular-nums" x-text="rupiah(subtotal)"></span>
                            </div>

                            @if($cart['savings'] > 0)
                                <div class="flex justify-between text-[#C8322B] font-semibold">
                                    <span>Diskon Tebus Sore</span>
                                    <span class="tabular-nums">− Rp {{ number_format($cart['savings'], 0, ',', '.') }}</span>
                                </div>
                            @endif

                            <div class="flex justify-between items-center text-[#58605B]">
                                <span x-text="fulfillment === 'pickup' ? 'Biaya Ambil di Gerai' : (deliveryService === 'instant' ? 'Ongkos Kirim Instan' : 'Ongkos Kirim Reguler')"></span>
                                <div class="flex items-center gap-1.5 tabular-nums">
                                    <span
                                        x-show="fulfillment === 'delivery' && deliveryFee === 0 && baseDeliveryFee > 0"
                                        class="text-[11px] line-through text-[#58605B]/70"
                                        x-text="rupiah(baseDeliveryFee)"
                                    ></span>
                                    <span
                                        class="font-extrabold"
                                        :class="deliveryFee === 0 ? 'text-[#1B6B42]' : 'text-[#171A18]'"
                                        x-text="deliveryFee === 0 ? 'GRATIS' : rupiah(deliveryFee)"
                                    ></span>
                                </div>
                            </div>
                        </div>

                        {{-- Total Tagihan --}}
                        <div class="pt-3.5 border-t border-[#171A18]/10">
                            <div class="flex items-baseline justify-between">
                                <span class="text-sm font-extrabold text-[#171A18]">Total Tagihan</span>
                                <span class="text-2xl font-extrabold text-[#D45218] tabular-nums" x-text="rupiah(grandTotal)"></span>
                            </div>

                            <div
                                x-show="totalSavings > 0"
                                x-cloak
                                class="mt-2 rounded-lg bg-[#EFF8F3] border border-[#1B6B42]/20 px-3 py-1.5 text-[11px] font-bold text-[#135031] flex items-center justify-between"
                            >
                                <span>Total Hemat Pesanan Ini</span>
                                <span class="font-extrabold tabular-nums" x-text="rupiah(totalSavings)"></span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:opacity-60 text-white font-extrabold text-sm shadow-xs transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <span x-text="submitting ? 'Memproses Pesanan...' : (paymentMethod === 'cod' ? 'Buat Pesanan COD' : 'Bayar Sekarang')"></span>
                        </button>

                        <p class="text-[11px] text-[#58605B] leading-relaxed text-center">
                            Dengan melanjutkan, Anda menyetujui ketentuan kesegaran &amp; pengiriman TaniKita. Garansi ganti baru jika produk diterima tidak segar.
                        </p>
                    </div>
                </div>
            </form>
        </div>

        {{-- Mobile Sticky Checkout Bar (Alfagift x Blibli Style) --}}
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#171A18]/12 px-4 py-3 shadow-lg">
            <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
                <div>
                    <div class="text-[11px] font-semibold text-[#58605B]">Total Tagihan</div>
                    <div class="text-lg font-extrabold text-[#D45218] tabular-nums leading-tight" x-text="rupiah(grandTotal)"></div>
                </div>
                <button
                    type="submit"
                    form="checkout-form"
                    :disabled="submitting"
                    class="h-11 px-6 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:opacity-60 text-white font-extrabold text-xs sm:text-sm shadow-xs transition cursor-pointer"
                >
                    <span x-text="submitting ? 'Memproses...' : (paymentMethod === 'cod' ? 'Pesan COD' : 'Bayar Sekarang')"></span>
                </button>
            </div>
        </div>
    </section>
@endsection
