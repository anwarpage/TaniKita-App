@extends('layouts.app')

@section('title', 'Checkout Omnichannel — TaniKita')

@section('content')
    <section
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10"
        x-data="{
            fulfillment: @json(old('fulfillment_type')) || localStorage.getItem('tanikita_fulfillment') || 'delivery',
            submitting: false,
            subtotal: {{ $cart['subtotal'] }},
            baseDeliveryFee: {{ $cart['subtotal'] >= ($store->free_delivery_min ?? 100000) ? 0 : ($store->delivery_fee ?? 10000) }},
            get deliveryFee() { return this.fulfillment === 'pickup' ? 0 : this.baseDeliveryFee; },
            get grandTotal() { return this.subtotal + this.deliveryFee; },
            rupiah(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); }
        }"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900">
                {{ ($checkoutMode ?? 'cart') === 'buy_now' ? 'Checkout Beli Langsung' : 'Checkout Pesanan' }}
            </h1>
            @if(($checkoutMode ?? 'cart') === 'buy_now')
                <span class="px-3 py-1 rounded-full bg-[#EFFDF5] border border-emerald-200 text-xs font-bold text-[#0B5D39]">
                    Mode Beli Langsung · Isi keranjang Anda tetap tersimpan
                </span>
            @endif
        </div>

        @if($errors->any())
            <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('checkout.store') }}" method="POST" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;" class="grid lg:grid-cols-12 gap-6">
            @csrf
            <input type="hidden" name="checkout_mode" value="{{ $checkoutMode ?? 'cart' }}">
            <div class="lg:col-span-8 space-y-6">
                {{-- 1. Omnichannel Fulfillment Selector --}}
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">1. Pilih Cara Pengambilan (Omnichannel)</h2>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="p-4 rounded-2xl border-2 cursor-pointer transition flex items-start gap-3" :class="fulfillment === 'delivery' ? 'border-emerald-600 bg-emerald-50/70' : 'border-gray-200 hover:border-emerald-300'">
                            <input type="radio" name="fulfillment_type" value="delivery" x-model="fulfillment" class="mt-1 accent-emerald-600">
                            <div>
                                <div class="font-extrabold text-sm text-gray-900">Antar ke Rumah (Delivery)</div>
                                <p class="text-xs text-gray-500 mt-0.5">Dikirim kurir cabang {{ $store->name }}.</p>
                                <span class="inline-block mt-2 text-xs font-bold text-emerald-700" x-text="baseDeliveryFee === 0 ? 'GRATIS ONGKIR' : 'Ongkir ' + rupiah(baseDeliveryFee)"></span>
                            </div>
                        </label>

                        <label class="p-4 rounded-2xl border-2 cursor-pointer transition flex items-start gap-3" :class="fulfillment === 'pickup' ? 'border-emerald-600 bg-emerald-50/70' : 'border-gray-200 hover:border-emerald-300'">
                            <input type="radio" name="fulfillment_type" value="pickup" x-model="fulfillment" class="mt-1 accent-emerald-600">
                            <div>
                                <div class="font-extrabold text-sm text-gray-900">Ambil di Toko (Click &amp; Collect)</div>
                                <p class="text-xs text-gray-500 mt-0.5">Siap diambil di {{ $store->name }} tanpa antre.</p>
                                <span class="inline-block mt-2 text-xs font-bold text-emerald-700">Rp 0 (Gratis)</span>
                            </div>
                        </label>
                    </div>

                    <div class="mt-4">
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Slot Waktu Pengiriman / Pengambilan</label>
                        <select name="delivery_slot" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-medium focus:border-emerald-500 outline-none">
                            @foreach($slots as $slot)
                                <option value="{{ $slot }}" @selected(old('delivery_slot') === $slot)>{{ $slot }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- 2. Data Penerima & Alamat --}}
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-extrabold text-gray-900">2. Data Pemesan</h2>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name) }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">No. WhatsApp / HP</label>
                            <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()?->phone) }}" placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Email (untuk bukti transaksi Midtrans)</label>
                        <input type="email" name="customer_email" required value="{{ old('customer_email', auth()->user()?->email) }}" placeholder="nama@email.com" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                    </div>

                    <div x-show="fulfillment === 'delivery'" x-cloak>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Lengkap Pengiriman</label>
                        <textarea name="shipping_address" rows="3" placeholder="Nama jalan, nomor rumah, patokan..." class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">{{ old('shipping_address', auth()->user()?->address) }}</textarea>
                    </div>

                    <div x-show="fulfillment === 'pickup'" x-cloak class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                        <strong class="block text-sm mb-0.5">Lokasi Pengambilan: {{ $store->name }}</strong>
                        {{ $store->address }} ({{ $store->opening_hours }})
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Catatan untuk Tim Toko (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Misal: pilih buah yang tidak terlalu matang" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                    </div>
                </div>
            </div>

            {{-- Summary & Pay CTA --}}
            <div class="lg:col-span-4">
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs sticky top-24">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">Ringkasan Pesanan</h2>
                    <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1 border-b border-gray-100 pb-4">
                        @foreach($cart['items'] as $item)
                            <div class="flex justify-between gap-2 text-xs">
                                <div class="text-gray-700">
                                    <div>{{ $item['quantity'] }}× {{ $item['product']->name }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $item['unit'] }} · Total {{ $item['total_measurement'] }}</div>
                                </div>
                                <span class="font-bold text-gray-900 shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-2 text-sm py-4 border-b border-gray-100">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span class="font-semibold text-gray-900" x-text="rupiah(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Ongkos Kirim</span>
                            <span class="font-semibold text-emerald-700" x-text="deliveryFee === 0 ? 'GRATIS' : rupiah(deliveryFee)"></span>
                        </div>
                    </div>

                    <div class="flex justify-between items-baseline py-4">
                        <span class="font-extrabold text-gray-900">Total Bayar</span>
                        <span class="text-2xl font-extrabold text-emerald-700" x-text="rupiah(grandTotal)"></span>
                    </div>

                    <div class="mb-4 p-3 rounded-xl bg-gray-50 border border-gray-100">
                        <p class="text-[11px] font-bold text-gray-600 mb-2">Mendukung QRIS, E-Wallet &amp; Virtual Account (Midtrans):</p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach(['qris.png', 'gopay.png', 'bca.png', 'bni.png', 'bri.png'] as $logo)
                                <img src="{{ asset('images/payments/'.$logo) }}" alt="" class="h-4 object-contain bg-white px-1.5 py-0.5 rounded border border-gray-200">
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" :disabled="submitting" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-extrabold text-sm shadow-sm transition cursor-pointer">
                        <span x-text="submitting ? 'Memproses Pesanan...' : 'Buat Pesanan & Pilih Pembayaran'">Buat Pesanan &amp; Pilih Pembayaran</span>
                    </button>
                </div>
            </div>
        </form>
    </section>
@endsection
