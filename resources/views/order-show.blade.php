@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' — TaniKita')

@push('head')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid' && $order->payment_method !== 'cod')
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $isCod = $order->payment_method === 'cod';
        $isPickup = $order->fulfillment_type === 'pickup';
        $isCancelled = $order->order_status === 'cancelled';

        $steps = $isPickup
            ? [
                ['key' => 'pending', 'label' => 'Pesanan Dibuat'],
                ['key' => 'confirmed', 'label' => $isCod ? 'Dikonfirmasi (COD)' : 'Pembayaran Lunas'],
                ['key' => 'preparing', 'label' => 'Disiapkan Toko'],
                ['key' => 'ready_for_pickup', 'label' => 'Siap Diambil'],
                ['key' => 'completed', 'label' => 'Selesai'],
            ]
            : [
                ['key' => 'pending', 'label' => 'Pesanan Dibuat'],
                ['key' => 'confirmed', 'label' => $isCod ? 'Dikonfirmasi (COD)' : 'Pembayaran Lunas'],
                ['key' => 'preparing', 'label' => 'Disiapkan Toko'],
                ['key' => 'out_for_delivery', 'label' => 'Diantar Kurir'],
                ['key' => 'completed', 'label' => 'Selesai'],
            ];

        $statusRank = [
            'pending' => 0,
            'confirmed' => 1,
            'preparing' => 2,
            'ready_for_pickup' => 3,
            'out_for_delivery' => 3,
            'completed' => 4,
        ];
        $currentRank = $statusRank[$order->order_status] ?? 0;
    @endphp

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
            {{-- Header --}}
            <div class="p-6 {{ $order->payment_status === 'paid' ? 'bg-emerald-700 text-white' : ($isCancelled ? 'bg-rose-800 text-white' : 'bg-gray-900 text-white') }}">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider opacity-80">Nomor Pesanan · Nota {{ $order->displayInvoiceNumber() }}</span>
                        <h1 class="text-2xl font-extrabold mt-0.5">{{ $order->order_number }}</h1>
                        <p class="text-xs opacity-85 mt-1">
                            {{ $order->created_at->format('d M Y, H:i') }} WITA · {{ $order->store->name }} · {{ $isPickup ? 'Ambil di Toko' : 'Antar ke Rumah' }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-extrabold {{ $order->payment_status === 'paid' ? 'bg-white text-emerald-800' : 'bg-amber-400 text-gray-950' }}">
                            Pembayaran: {{ $order->paymentStatusLabel() }}
                        </span>
                        <div class="text-xs opacity-90 mt-1.5">
                            Pengantaran: <strong>{{ $order->orderStatusLabel() }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-6">
                {{-- Timeline Status Pengantaran --}}
                @if(! $isCancelled)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="text-xs font-bold uppercase text-gray-500 mb-3">Status Pengantaran &amp; Proses Pesanan</div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach($steps as $idx => $step)
                                @php $done = $idx <= $currentRank; @endphp
                                <div class="p-2.5 rounded-lg border text-xs {{ $done ? 'bg-emerald-50 border-emerald-400 text-emerald-900 font-bold' : 'bg-white border-gray-200 text-gray-400' }}">
                                    <div class="text-[10px] uppercase mb-0.5">Tahap {{ $idx + 1 }}</div>
                                    <div>{{ $step['label'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-800">
                        Pesanan dibatalkan ({{ $order->paymentStatusLabel() }}). Stok produk di cabang telah dikembalikan.
                    </div>
                @endif

                {{-- Payment Action Box --}}
                @if(! $isCancelled && $order->payment_status === 'unpaid')
                    @if($isCod)
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h2 class="text-base font-extrabold text-emerald-900">Bayar di Tempat (COD / Tunai)</h2>
                                <p class="text-xs text-emerald-800 mt-1">
                                    Pesanan sudah dikonfirmasi. Siapkan uang tunai <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> saat {{ $isPickup ? 'pengambilan di kasir toko' : 'kurir tiba di alamat Anda' }}.
                                </p>
                            </div>
                            <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg border border-rose-300 bg-white text-rose-700 hover:bg-rose-50 text-xs font-bold cursor-pointer">
                                    Batalkan Pesanan
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-xl border-2 border-emerald-200 bg-emerald-50/70 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <h2 class="text-base font-extrabold text-gray-900">Selesaikan Pembayaran</h2>
                                    <p class="text-xs text-gray-600 mt-0.5">
                                        Metode dipilih: <strong class="text-gray-900">{{ $order->paymentMethodLabel() }}</strong>
                                    </p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <div class="text-xs text-gray-500">Total Tagihan</div>
                                    <div class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                </div>
                            </div>

                            @if($midtransConfigured && $order->snap_token)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                    <button
                                        type="button"
                                        id="pay-button"
                                        class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm transition cursor-pointer"
                                    >
                                        Bayar via {{ $order->paymentMethodLabel() }}
                                    </button>

                                    <form action="{{ route('orders.sync_payment', $order->order_number) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-4 py-3 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-800 font-bold text-xs cursor-pointer">
                                            Cek Status Pembayaran
                                        </button>
                                    </form>

                                    <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                        @csrf
                                        <button type="submit" class="px-4 py-3 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 font-bold text-xs cursor-pointer">
                                            Batalkan Pesanan
                                        </button>
                                    </form>
                                </div>
                                <p id="sync-status-note" class="text-xs text-gray-600 mt-3 hidden">Menyinkronkan status pembayaran dari Midtrans...</p>
                            @else
                                {{-- Sandbox Simulation Panel when Midtrans keys are not set yet --}}
                                <div class="mt-4 pt-4 border-t border-emerald-200/80">
                                    <div class="text-xs font-bold text-amber-800 bg-amber-100/80 border border-amber-200 rounded-xl px-3.5 py-2.5 mb-3">
                                        <strong>Mode Simulasi Midtrans Aktif:</strong> Isi <code>MIDTRANS_CLIENT_KEY</code> &amp; <code>MIDTRANS_SERVER_KEY</code> di file <code>.env</code> untuk menampilkan popup Midtrans Snap sungguhan.
                                    </div>
                                    <form action="{{ route('orders.simulate', $order->order_number) }}" method="POST" class="flex flex-wrap items-center gap-3">
                                        @csrf
                                        <select name="payment_method" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-semibold">
                                            <option value="qris">QRIS</option>
                                            <option value="gopay">GoPay</option>
                                            <option value="bca_va">BCA Virtual Account</option>
                                            <option value="bni_va">BNI Virtual Account</option>
                                            <option value="bri_va">BRI Virtual Account</option>
                                        </select>
                                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm cursor-pointer">
                                            Simulasikan Bayar Lunas
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif
                @elseif($order->payment_status === 'paid')
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div class="text-emerald-900">
                            <span class="font-bold">Pembayaran Lunas</span> via <strong>{{ $order->paymentMethodLabel() }}</strong>
                            @if($order->paid_at)
                                · {{ $order->paid_at->format('d M Y, H:i') }} WITA
                            @endif
                            @if($order->midtrans_transaction_id)
                                <div class="text-xs text-emerald-700 mt-0.5">ID Transaksi Midtrans: <code>{{ $order->midtrans_transaction_id }}</code></div>
                            @endif
                        </div>
                        @if(in_array($order->order_status, ['out_for_delivery', 'ready_for_pickup'], true))
                            <form action="{{ route('orders.confirm_received', $order->order_number) }}" method="POST" onsubmit="return confirm('Konfirmasi pesanan sudah diterima?');">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                    Konfirmasi Pesanan Diterima
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- Confirm Received for COD when out_for_delivery / ready_for_pickup --}}
                @if($isCod && ! $isCancelled && $order->payment_status === 'unpaid' && in_array($order->order_status, ['out_for_delivery', 'ready_for_pickup'], true))
                    <div class="rounded-xl bg-blue-50 border border-blue-200 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <span class="text-blue-900 font-semibold">Pesanan sudah sampai / diambil dan sudah dibayar tunai?</span>
                        <form action="{{ route('orders.confirm_received', $order->order_number) }}" method="POST" onsubmit="return confirm('Konfirmasi pesanan sudah diterima & dibayar?');">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold cursor-pointer">
                                Konfirmasi Diterima &amp; Lunas
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Info Pemesan & Pengiriman --}}
                <div class="grid sm:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                        <div class="text-xs font-bold uppercase text-gray-500 mb-1">Pemesan &amp; Pembayaran</div>
                        <div class="font-bold text-gray-900">{{ $order->customer_name }}</div>
                        <div class="text-xs text-gray-600 mt-0.5">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                        <div class="text-xs text-gray-700 mt-2">Metode: <strong>{{ $order->paymentMethodLabel() }}</strong></div>
                    </div>
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                        <div class="text-xs font-bold uppercase text-gray-500 mb-1">{{ $isPickup ? 'Lokasi Ambil di Toko' : 'Alamat Pengiriman' }}</div>
                        <div class="font-semibold text-gray-900 text-xs leading-relaxed">{{ $order->shipping_address }}</div>
                        <div class="text-xs font-bold text-emerald-700 mt-1">Slot: {{ $order->delivery_slot }}</div>
                        @if($order->notes)
                            <div class="text-xs text-gray-600 mt-1">Catatan: {{ $order->notes }}</div>
                        @endif
                    </div>
                </div>

                {{-- Rincian Produk --}}
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 mb-2.5">Rincian Produk</h3>
                    <div class="divide-y divide-gray-100 border border-gray-200 rounded-xl overflow-hidden">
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
                        <div class="flex justify-between font-extrabold text-base text-gray-900 pt-2 border-t border-gray-200">
                            <span>Total</span>
                            <span class="text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('orders.index') }}" class="text-sm font-bold text-emerald-700 hover:underline">← Kembali ke Riwayat Pembelian</a>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold">
                            Lihat &amp; Cetak Nota ({{ $order->displayInvoiceNumber() }})
                        </a>
                        <a href="{{ route('account.index') }}" class="px-3 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900">Pengaturan Akun</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid' && $order->payment_method !== 'cod')
        <script>
            async function syncOrderPaymentStatus() {
                const note = document.getElementById('sync-status-note');
                if (note) note.classList.remove('hidden');

                try {
                    const token = document.querySelector('meta[name="csrf-token"]').content;
                    await fetch(@json(route('orders.sync_payment', $order->order_number)), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                    });
                } catch (e) {
                    // fallback to reload
                }

                window.location.reload();
            }

            document.getElementById('pay-button')?.addEventListener('click', function () {
                window.snap.pay(@json($order->snap_token), {
                    onSuccess: function () { syncOrderPaymentStatus(); },
                    onPending: function () { syncOrderPaymentStatus(); },
                    onClose: function () { syncOrderPaymentStatus(); },
                    onError: function () { alert('Pembayaran gagal, silakan coba lagi.'); },
                });
            });
        </script>
    @endif
@endpush
