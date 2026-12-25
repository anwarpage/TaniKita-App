<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->displayInvoiceNumber() }} — PT TaniKita Hasil Nusantara</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" crossorigin="anonymous">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .tk-action-btn {
            transition: transform 140ms ease, background-color 140ms ease, border-color 140ms ease;
        }
        .tk-action-btn:hover {
            transform: translateY(-1px);
        }
        .tk-action-btn:active {
            transform: translateY(0);
        }
        @page {
            size: A4;
            margin: 14mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-sheet {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-[#F3F4F2] text-[#171A18] antialiased py-6 sm:py-10 px-4">
    @php
        $issuedAt = $order->invoice_issued_at ?? $order->created_at;
        $dueAt = $order->payment_due_at ?? $issuedAt->copy()->addDay();
        $isPaid = $order->payment_status === 'paid';
        $isCancelled = $order->order_status === 'cancelled';
        $isCod = $order->payment_method === 'cod';
        $isNet = $order->isNetTerm();

        $pillText = match (true) {
            $isCancelled => 'Status: Dibatalkan',
            $isPaid => 'Paid on: '.($order->paid_at ?? $issuedAt)->format('d F Y'),
            $isNet => "B2B NET {$order->payment_term_days} · Due: ".$dueAt->format('d F Y'),
            $isCod => 'Bayar di Tempat (COD) · '.$order->delivery_slot,
            default => 'Due date: '.$dueAt->format('d F Y'),
        };

        $pillClass = match (true) {
            $isCancelled => 'bg-[#FEECEC] text-[#9B1C1C]',
            $isPaid => 'bg-[#E8F6EE] text-[#135031]',
            $isCod => 'bg-[#EAF2FE] text-[#1D4ED8]',
            default => 'bg-[#FEF3DC] text-[#7A4B00]',
        };

        $totalLabel = $isPaid ? 'Total paid' : 'Total amount due';
    @endphp

    {{-- Top Utility Bar (Screen Only) --}}
    <div class="no-print max-w-[820px] mx-auto mb-5 flex flex-wrap items-center justify-between gap-3">
        <a
            href="{{ route('orders.show', $order->order_number) }}"
            class="tk-action-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-[#171A18]/12 hover:border-[#171A18]/25 text-xs font-semibold text-[#171A18]"
        >
            <x-lucide-arrow-left class="w-3.5 h-3.5" />
            <span>Kembali ke Detail Pesanan</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if(! $isPaid && ! $isCancelled && ! $isCod)
                <a
                    href="{{ route('orders.show', $order->order_number) }}"
                    class="tk-action-btn inline-flex items-center px-3.5 py-2 rounded-lg bg-white border border-[#1B6B42] text-[#1B6B42] hover:bg-[#EFF8F3] text-xs font-bold"
                >
                    Lanjutkan Pembayaran
                </a>
            @endif
            @if($order->midtrans_invoice_pdf_url)
                <a
                    href="{{ $order->midtrans_invoice_pdf_url }}"
                    target="_blank"
                    rel="noopener"
                    class="tk-action-btn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-[#171A18]/15 hover:border-[#171A18]/30 text-xs font-bold text-[#171A18]"
                >
                    <x-lucide-external-link class="w-3.5 h-3.5" />
                    <span>PDF Midtrans</span>
                </a>
            @endif
            <button
                type="button"
                onclick="window.downloadInvoiceElementAsJpg('#invoice-sheet', 'Invoice-{{ $order->order_number }}.jpg', this)"
                class="tk-action-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#171A18] hover:bg-[#2C312E] text-white text-xs font-bold cursor-pointer"
            >
                <x-lucide-download class="w-3.5 h-3.5" />
                <span>Unduh Nota (JPG)</span>
            </button>
        </div>
    </div>

    {{-- Midtrans-Standard Invoice Sheet --}}
    <main id="invoice-sheet" class="invoice-sheet max-w-[820px] mx-auto bg-white rounded-xl border border-[#171A18]/10 shadow-sm p-7 sm:p-11">
        {{-- Top Header: Brand + INVOICE Title --}}
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-5 pb-7 border-b border-[#171A18]/10">
            <div class="space-y-3">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-8 h-8 rounded-lg object-contain">
                    <div>
                        <div class="text-[19px] font-extrabold tracking-[-0.03em] leading-none text-[#171A18]">
                            Tani<span class="text-[#1B6B42]">Kita</span>
                        </div>
                        <div class="text-[11px] font-medium text-[#58605B] mt-0.5">PT TaniKita Hasil Nusantara</div>
                    </div>
                </div>

                <div>
                    <span class="inline-block px-3 py-1.5 rounded-md text-xs font-bold {{ $pillClass }}">
                        {{ $pillText }}
                    </span>
                </div>
            </div>

            <div class="text-left sm:text-right">
                <div class="text-2xl font-extrabold tracking-[0.04em] text-[#171A18] uppercase">
                    INVOICE
                </div>
                <div class="text-xs font-mono font-semibold text-[#58605B] mt-1">
                    {{ $order->displayInvoiceNumber() }}
                </div>
                <div class="text-xs text-[#58605B] mt-0.5">
                    Invoice date: <span class="font-semibold text-[#171A18]">{{ $issuedAt->format('d/m/Y') }}</span>
                </div>
            </div>
        </div>

        {{-- 3-Column Metadata: From / Bill to / Pay via (Midtrans Standard) --}}
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 py-7 border-b border-[#171A18]/10 text-[12px] leading-[1.6]">
            {{-- From --}}
            <div class="sm:col-span-4 space-y-0.5">
                <div class="text-[11px] font-bold text-[#58605B] mb-1">From:</div>
                <div class="font-bold text-[#171A18]">PT TaniKita Hasil Nusantara</div>
                <div class="text-[#3A403C]">
                    TaniKita Hub, Jl. A. Yani KM 4,5 No. 88, Kel. Kebun Bunga, Kec. Banjarmasin Timur, Kota Banjarmasin, Kalimantan Selatan 70235, Indonesia
                </div>
                <div class="text-[#3A403C] pt-1">{{ $order->store?->phone ?? '0511-3250-888' }}</div>
                <div class="text-[#3A403C]">{{ config('app.url') }}</div>
                <div class="text-[#3A403C]">{{ config('mail.from.address', 'cs@tanikita.id') }}</div>
                @if($order->store)
                    <div class="text-[11px] text-[#58605B] pt-1.5">
                        Gerai Pengirim: <span class="font-semibold text-[#171A18]">{{ $order->store->name }}</span>
                    </div>
                @endif
            </div>

            {{-- Bill to --}}
            <div class="sm:col-span-4 space-y-0.5">
                <div class="text-[11px] font-bold text-[#58605B] mb-1">Bill to:</div>
                <div class="font-bold text-[#171A18]">{{ $order->customer_name }}</div>
                <div class="text-[#3A403C]">{{ $order->shipping_address }}</div>
                <div class="text-[#3A403C] pt-1">{{ $order->customer_phone }}</div>
                <div class="text-[#3A403C]">{{ $order->customer_email }}</div>
                <div class="text-[11px] text-[#58605B] pt-1.5">
                    {{ $order->courierLabel() }} &middot; {{ $order->delivery_slot }}
                </div>
            </div>

            {{-- Pay via (Midtrans Neutral Box) --}}
            <div class="sm:col-span-4">
                <div class="rounded-lg bg-[#F4F5F6] border border-[#171A18]/8 p-4 space-y-2">
                    <div class="text-[11px] font-bold text-[#58605B]">Pay via:</div>
                    <div class="text-[13px] font-extrabold text-[#171A18]">
                        {{ $order->paymentMethodLabel() }}
                    </div>
                    <div class="text-[11px] text-[#3A403C]">
                        Status:
                        <span class="font-bold {{ $isPaid ? 'text-[#135031]' : ($isCancelled ? 'text-[#9B1C1C]' : 'text-[#7A4B00]') }}">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </div>
                    @if($order->paid_at)
                        <div class="text-[11px] text-[#58605B]">
                            Waktu bayar: {{ $order->paid_at->format('d/m/Y H:i') }} WITA
                        </div>
                    @endif
                    @if($order->midtrans_transaction_id)
                        <div class="text-[11px] text-[#58605B] break-all">
                            Ref Midtrans: <span class="font-mono text-[#171A18]">{{ $order->midtrans_transaction_id }}</span>
                        </div>
                    @endif
                    @if(! $isPaid && ! $isCancelled && ! $isCod)
                        <div class="no-print pt-1">
                            <a href="{{ route('orders.show', $order->order_number) }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1B6B42] hover:underline">
                                <span>Buka halaman pembayaran</span>
                                <x-lucide-arrow-right class="w-3 h-3" />
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Total Amount Due & Order ID Banner (Midtrans Signature Row) --}}
        <div class="py-6 flex flex-wrap items-baseline justify-between gap-3">
            <div>
                <div class="text-[15px] font-extrabold text-[#171A18] tabular-nums">
                    {{ $totalLabel }}:
                    <span class="ml-1 {{ $isPaid ? 'text-[#135031]' : 'text-[#171A18]' }}">
                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                    </span>
                </div>
                <div class="text-xs text-[#58605B] mt-1">
                    <span class="font-bold text-[#171A18]">Order ID:</span>
                    <span class="font-mono">{{ $order->order_number }}</span>
                    @if($order->po_number)
                        <span class="mx-1.5">&middot;</span>
                        <span class="font-bold text-[#171A18]">PO:</span>
                        <span class="font-mono">{{ $order->po_number }}</span>
                    @endif
                    @if($order->pickup_code)
                        <span class="mx-1.5">&middot;</span>
                        <span class="font-bold text-[#1B6B42]">Pick Up PIN: {{ $order->pickup_code }}</span>
                    @endif
                </div>
            </div>

            <div class="text-xs text-[#58605B]">
                Status Pesanan: <span class="font-bold text-[#171A18]">{{ $order->orderStatusLabel() }}</span>
            </div>
        </div>

        {{-- Itemized Table (Midtrans 5-Column Standard) --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="border-t border-b border-[#171A18]/15 text-[#58605B]">
                        <th class="text-left py-2.5 pr-4 font-bold">Description</th>
                        <th class="text-right py-2.5 px-3 font-bold w-16 whitespace-nowrap">Qty</th>
                        <th class="text-right py-2.5 px-3 font-bold w-28 whitespace-nowrap">Price (Rp)</th>
                        <th class="text-right py-2.5 px-3 font-bold w-20 whitespace-nowrap">Disc</th>
                        <th class="text-right py-2.5 pl-3 font-bold w-32 whitespace-nowrap">Total (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#171A18]/8">
                    @foreach($order->items as $item)
                        <tr>
                            <td class="py-3 pr-4 align-top">
                                <div class="font-semibold text-[#171A18]">{{ $item->product_name }}</div>
                                <div class="text-[11px] text-[#58605B] mt-0.5">{{ $item->unit }}</div>
                            </td>
                            <td class="py-3 px-3 text-right align-top tabular-nums text-[#171A18]">
                                {{ $item->quantity }}
                            </td>
                            <td class="py-3 px-3 text-right align-top tabular-nums text-[#3A403C]">
                                {{ number_format($item->unit_price, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-right align-top tabular-nums text-[#58605B]">
                                -
                            </td>
                            <td class="py-3 pl-3 text-right align-top tabular-nums font-semibold text-[#171A18]">
                                {{ number_format($item->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Right-Aligned Totals Summary --}}
        <div class="mt-4 pt-4 border-t border-[#171A18]/15 flex flex-col sm:flex-row justify-between gap-6">
            <div class="text-xs text-[#58605B] max-w-sm space-y-2">
                @if($order->notes)
                    <div>
                        <div class="font-bold text-[#171A18] mb-0.5">Catatan Pesanan</div>
                        <p class="text-[#3A403C]">{{ $order->notes }}</p>
                    </div>
                @endif
                <div>
                    <div class="font-bold text-[#171A18] mb-0.5">Keterangan</div>
                    <p class="leading-relaxed">
                        Terima kasih telah berbelanja di TaniKita. Invoice ini diterbitkan secara elektronik oleh
                        <strong>PT TaniKita Hasil Nusantara</strong> dan berlaku sebagai bukti transaksi yang sah.
                    </p>
                </div>
            </div>

            <div class="w-full sm:w-72 space-y-2 text-xs tabular-nums">
                @if($order->discount_amount > 0)
                    <div class="flex justify-between gap-4 text-[#58605B]">
                        <span>Total Harga Produk</span>
                        <span class="font-semibold text-[#171A18] whitespace-nowrap">Rp {{ number_format($order->grossSubtotal(), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between gap-4 text-[#C8322B]">
                        <span>{{ $order->isB2b() ? 'Diskon Grosir B2B' : 'Diskon Promo Katalog' }}</span>
                        <span class="font-semibold whitespace-nowrap">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @else
                    <div class="flex justify-between gap-4 text-[#58605B]">
                        <span>Subtotal</span>
                        <span class="font-semibold text-[#171A18] whitespace-nowrap">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between gap-4 text-[#58605B]">
                    <span>Ongkos Kirim</span>
                    <span class="font-semibold text-[#171A18] whitespace-nowrap">
                        {{ $order->delivery_fee === 0 ? 'Rp 0 (Gratis)' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}
                    </span>
                </div>
                @if($order->voucher_discount > 0)
                    <div class="flex justify-between gap-4 text-[#135031]">
                        <span>Kode Voucher ({{ $order->voucher_code }})</span>
                        <span class="font-semibold whitespace-nowrap">- Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between items-baseline gap-4 pt-3 mt-2 border-t-2 border-[#171A18] text-sm font-extrabold text-[#171A18]">
                    <span class="whitespace-nowrap">{{ $totalLabel }}</span>
                    <span class="whitespace-nowrap {{ $isPaid ? 'text-[#135031]' : 'text-[#171A18]' }}">
                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Minimal Footer Line --}}
        <div class="mt-9 pt-4 border-t border-[#171A18]/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#58605B]">
            <span>PT TaniKita Hasil Nusantara &middot; {{ config('app.url') }}</span>
            <span>Bantuan: {{ $order->store?->phone ?? '0511-3250-888' }} &middot; {{ config('mail.from.address', 'cs@tanikita.id') }}</span>
        </div>
    </main>
</body>
</html>
