<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota {{ $order->displayInvoiceNumber() }} — TaniKita</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .invoice-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                max-width: 100% !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 antialiased py-6 px-4">
    @php
        $statusLabel = match (true) {
            $order->order_status === 'cancelled' => 'DIBATALKAN',
            $order->payment_status === 'paid' => 'LUNAS',
            $order->payment_method === 'cod' => 'BAYAR DI TEMPAT (COD)',
            default => 'MENUNGGU PEMBAYARAN',
        };
        $statusClass = match (true) {
            $order->order_status === 'cancelled' => 'border-rose-500 text-rose-700 bg-rose-50',
            $order->payment_status === 'paid' => 'border-emerald-600 text-emerald-800 bg-emerald-50',
            $order->payment_method === 'cod' => 'border-blue-600 text-blue-800 bg-blue-50',
            default => 'border-amber-500 text-amber-800 bg-amber-50',
        };
    @endphp

    {{-- Action Bar (disembunyikan saat print) --}}
    <div class="no-print max-w-3xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('orders.show', $order->order_number) }}" class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700">
            ← Kembali ke Detail Pesanan
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if($order->midtrans_invoice_pdf_url)
                <a href="{{ $order->midtrans_invoice_pdf_url }}" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-lg border border-emerald-600 bg-white text-emerald-700 hover:bg-emerald-50 text-xs font-bold">
                    PDF Invoice Midtrans
                </a>
            @endif
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- Lembar Nota / Invoice --}}
    <div class="invoice-sheet max-w-3xl mx-auto bg-white rounded-xl border border-gray-200 shadow-xs p-6 sm:p-8">
        {{-- Kop Nota --}}
        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-gray-200">
            <div>
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-7 h-7 rounded">
                    <span class="text-xl font-extrabold tracking-tight text-gray-900">Tani<span class="text-emerald-700">Kita</span></span>
                </div>
                <div class="text-xs text-gray-600 mt-1.5 font-semibold">{{ $order->store?->name }}</div>
                <div class="text-xs text-gray-500 max-w-sm">{{ $order->store?->address }}</div>
                @if($order->store?->phone)
                    <div class="text-xs text-gray-500">Telp: {{ $order->store->phone }}</div>
                @endif
            </div>

            <div class="text-left sm:text-right">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Nota Pembelian / Invoice</div>
                <div class="text-lg font-extrabold text-gray-900 mt-0.5">{{ $order->displayInvoiceNumber() }}</div>
                <div class="text-xs text-gray-500 mt-0.5">No. Pesanan: {{ $order->order_number }}</div>
                <div class="text-xs text-gray-500">
                    Tanggal: {{ ($order->invoice_issued_at ?? $order->created_at)->format('d M Y, H:i') }} WITA
                </div>
                <div class="mt-2">
                    <span class="inline-block px-3 py-1 rounded border-2 text-[11px] font-extrabold tracking-wide {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Info Pembeli & Pembayaran --}}
        <div class="grid sm:grid-cols-2 gap-4 py-5 border-b border-gray-200 text-xs">
            <div class="space-y-1">
                <div class="font-bold uppercase text-gray-400 text-[10px]">Diterbitkan Untuk</div>
                <div class="font-bold text-sm text-gray-900">{{ $order->customer_name }}</div>
                <div class="text-gray-600">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                <div class="text-gray-600 leading-relaxed">{{ $order->shipping_address }}</div>
            </div>
            <div class="space-y-1 sm:text-right">
                <div class="font-bold uppercase text-gray-400 text-[10px]">Detail Pembayaran &amp; Pengiriman</div>
                <div class="text-gray-700">Metode: <strong>{{ $order->paymentMethodLabel() }}</strong></div>
                <div class="text-gray-700">Layanan: <strong>{{ $order->fulfillment_type === 'pickup' ? 'Ambil di Toko (Click & Collect)' : 'Antar Kurir (Delivery)' }}</strong></div>
                <div class="text-gray-700">Slot: <strong>{{ $order->delivery_slot }}</strong></div>
                @if($order->paid_at)
                    <div class="text-emerald-700 font-semibold">Dibayar: {{ $order->paid_at->format('d M Y, H:i') }} WITA</div>
                @endif
                @if($order->midtrans_transaction_id)
                    <div class="text-gray-500">ID Midtrans: <code class="font-mono">{{ $order->midtrans_transaction_id }}</code></div>
                @endif
            </div>
        </div>

        {{-- Tabel Produk --}}
        <div class="py-5">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b-2 border-gray-200 text-gray-500 uppercase text-[10px]">
                        <th class="text-left py-2">Produk</th>
                        <th class="text-left py-2">Satuan</th>
                        <th class="text-right py-2">Harga</th>
                        <th class="text-right py-2">Qty</th>
                        <th class="text-right py-2">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($order->items as $item)
                        <tr>
                            <td class="py-2.5 font-semibold text-gray-900">{{ $item->product_name }}</td>
                            <td class="py-2.5 text-gray-600">{{ $item->unit }}</td>
                            <td class="py-2.5 text-right text-gray-700">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right font-semibold text-gray-900">{{ $item->quantity }}</td>
                            <td class="py-2.5 text-right font-bold text-gray-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Ringkasan Total --}}
        <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="text-xs text-gray-500 max-w-sm">
                @if($order->notes)
                    <div class="mb-1.5 text-gray-700"><strong>Catatan:</strong> {{ $order->notes }}</div>
                @endif
                <p>Nota ini diterbitkan secara otomatis oleh sistem TaniKita Store dan sah sebagai bukti transaksi pembelian.</p>
            </div>

            <div class="w-full sm:w-64 space-y-1.5 text-xs">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Hemat Promo</span>
                        <span>- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-gray-600">
                    <span>Ongkos Kirim</span>
                    <span>{{ $order->delivery_fee === 0 ? 'GRATIS' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t-2 border-gray-900 text-sm font-extrabold text-gray-900">
                    <span>Total Bayar</span>
                    <span class="text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
