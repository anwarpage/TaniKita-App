@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' — TaniKita')

@push('head')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid')
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-xs overflow-hidden">
            {{-- Header Banner --}}
            <div class="p-6 sm:p-8 {{ $order->payment_status === 'paid' ? 'bg-emerald-700 text-white' : 'bg-gray-900 text-white' }}">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider opacity-80">Nomor Pesanan</span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold mt-0.5">{{ $order->order_number }}</h1>
                        <p class="text-xs opacity-80 mt-1">{{ $order->store->name }} · {{ $order->fulfillment_type === 'pickup' ? 'Click & Collect (Ambil di Toko)' : 'Antar ke Rumah' }}</p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-3.5 py-1.5 rounded-full text-xs font-extrabold {{ $order->payment_status === 'paid' ? 'bg-white text-emerald-800' : 'bg-amber-400 text-gray-950' }}">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                        <div class="text-xs opacity-85 mt-1.5">Status: <strong>{{ $order->orderStatusLabel() }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                {{-- Payment Action Box (if unpaid) --}}
                @if($order->payment_status === 'unpaid')
                    <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50/70 p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h2 class="text-base font-extrabold text-gray-900">Selesaikan Pembayaran via Midtrans</h2>
                                <p class="text-xs text-gray-600 mt-0.5">Mendukung scan <strong>QRIS</strong> (semua bank &amp; e-wallet), GoPay, ShopeePay, dan Virtual Account.</p>
                            </div>
                            <div class="text-left sm:text-right">
                                <div class="text-xs text-gray-500">Total Tagihan</div>
                                <div class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                            </div>
                        </div>

                        @if($midtransConfigured && $order->snap_token)
                            <div class="mt-5">
                                <button
                                    type="button"
                                    id="pay-button"
                                    class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow-sm transition cursor-pointer"
                                >
                                    Bayar Sekarang (QRIS / GoPay / VA)
                                </button>
                            </div>
                        @else
                            {{-- Sandbox Simulation Panel when Midtrans keys are not set yet --}}
                            <div class="mt-5 pt-5 border-t border-emerald-200/80">
                                <div class="text-xs font-bold text-amber-800 bg-amber-100/80 border border-amber-200 rounded-xl px-3.5 py-2.5 mb-4">
                                    <strong>Mode Simulasi Midtrans Aktif:</strong> Isi <code>MIDTRANS_CLIENT_KEY</code> &amp; <code>MIDTRANS_SERVER_KEY</code> di file <code>.env</code> untuk menampilkan popup Midtrans Snap sungguhan. Sementara, Anda bisa uji alur pembayaran QRIS/VA di bawah ini:
                                </div>
                                <form action="{{ route('orders.simulate', $order->order_number) }}" method="POST" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    <select name="payment_method" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-semibold">
                                        <option value="qris">QRIS (Semua E-Wallet &amp; Mobile Banking)</option>
                                        <option value="gopay">GoPay</option>
                                        <option value="bca_va">BCA Virtual Account</option>
                                        <option value="bni_va">BNI Virtual Account</option>
                                        <option value="bri_va">BRI Virtual Account</option>
                                    </select>
                                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow-xs transition cursor-pointer">
                                        Simulasikan Bayar Lunas (QRIS/VA)
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @elseif($order->payment_status === 'paid')
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-center justify-between text-sm">
                        <span class="font-semibold text-emerald-900">
                            Pembayaran diterima via <strong class="uppercase">{{ $order->payment_method ?? 'Midtrans' }}</strong>
                            @if($order->paid_at)
                                pada {{ $order->paid_at->format('d M Y, H:i') }} WITA
                            @endif
                        </span>
                    </div>
                @else
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-800">
                        Status pembayaran: <strong>{{ $order->paymentStatusLabel() }}</strong>. Pesanan tidak diproses dan stok cabang telah dikembalikan.
                    </div>
                @endif

                {{-- Delivery / Pickup Info --}}
                <div class="grid sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                        <div class="text-xs font-bold uppercase text-gray-400 mb-1">Pemesan</div>
                        <div class="font-bold text-gray-900">{{ $order->customer_name }}</div>
                        <div class="text-xs text-gray-600 mt-0.5">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                        <div class="text-xs font-bold uppercase text-gray-400 mb-1">{{ $order->fulfillment_type === 'pickup' ? 'Ambil di Toko' : 'Alamat Pengiriman' }}</div>
                        <div class="font-semibold text-gray-900 text-xs leading-relaxed">{{ $order->shipping_address }}</div>
                        <div class="text-xs font-bold text-emerald-700 mt-1">Slot: {{ $order->delivery_slot }}</div>
                    </div>
                </div>

                {{-- Order Items --}}
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 mb-3">Rincian Produk</h3>
                    <div class="divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden">
                        @foreach($order->items as $item)
                            <div class="px-4 py-3 flex items-center justify-between text-sm bg-white">
                                <div>
                                    <div class="font-bold text-gray-900">{{ $item->product_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $item->quantity }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }} ({{ $item->unit }})</div>
                                </div>
                                <div class="font-extrabold text-gray-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 space-y-1.5 text-sm max-w-xs ml-auto">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Ongkos Kirim</span>
                            <span>{{ $order->delivery_fee === 0 ? 'GRATIS' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-base text-gray-900 pt-2 border-t border-gray-100">
                            <span>Total</span>
                            <span class="text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('catalog') }}" class="text-sm font-bold text-emerald-700 hover:underline">← Kembali Belanja</a>
                    @auth
                        <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-900">Lihat Semua Pesanan Saya</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid')
        <script>
            document.getElementById('pay-button')?.addEventListener('click', function () {
                window.snap.pay(@json($order->snap_token), {
                    onSuccess: function () { window.location.reload(); },
                    onPending: function () { window.location.reload(); },
                    onError: function () { alert('Pembayaran gagal, silakan coba lagi.'); },
                });
            });
        </script>
    @endif
@endpush
