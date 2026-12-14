@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' — TaniKita')

@push('head')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid' && ! in_array($order->payment_method, ['cod', 'b2b_invoice'], true))
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $isCod = $order->payment_method === 'cod';
        $isNetB2b = $order->isNetTerm();
        $isPickup = $order->isPickup();
        $isCancelled = $order->order_status === 'cancelled';

        $statusRank = [
            'pending' => 0,
            'confirmed' => 1,
            'preparing' => 2,
            'ready_for_pickup' => 3,
            'out_for_delivery' => 3,
            'completed' => 4,
        ];
        $currentRank = $statusRank[$order->order_status] ?? 0;

        $milestones = [
            [
                'key' => 'pending',
                'title' => 'Pesanan Dibuat',
                'desc' => "Order {$order->order_number} diterima oleh sistem gerai {$order->store->name}.",
                'time' => $order->created_at->format('d M Y, H:i').' WITA',
                'icon' => 'receipt',
            ],
            [
                'key' => 'confirmed',
                'title' => $isCod ? 'Dikonfirmasi (COD)' : ($isNetB2b ? "PO Dikonfirmasi (NET {$order->payment_term_days})" : 'Pembayaran Terverifikasi'),
                'desc' => $isCod
                    ? 'Pesanan COD dikonfirmasi. Siapkan uang pas saat barang tiba.'
                    : ($isNetB2b
                        ? 'Purchase Order B2B masuk antrean pasokan cabang dengan faktur tempo.'
                        : ($order->payment_status === 'paid'
                            ? 'Pembayaran via '.$order->paymentMethodLabel().' telah lunas diverifikasi.'
                            : 'Menunggu pelunasan via '.$order->paymentMethodLabel().'.')),
                'time' => $order->paid_at ? $order->paid_at->format('d M Y, H:i').' WITA' : ($currentRank >= 1 ? $order->created_at->format('d M Y, H:i').' WITA' : 'Menunggu'),
                'icon' => 'check',
            ],
            [
                'key' => 'preparing',
                'title' => 'Disortir & Dikemas Gerai',
                'desc' => "Tim {$order->store->name} memilih produk panen segar terbaik dan mengemas dalam rantai dingin.",
                'time' => $currentRank >= 2 ? $order->updated_at->format('d M Y, H:i').' WITA' : 'Estimasi segera',
                'icon' => 'box',
            ],
            [
                'key' => $isPickup ? 'ready_for_pickup' : 'out_for_delivery',
                'title' => $isPickup ? 'Siap Diambil di Gerai' : 'Kurir Menuju Lokasi',
                'desc' => $isPickup
                    ? 'Pesanan siap di meja Click & Collect. Tunjukkan Kode Ambil '.($order->pickup_code ?? '').' ke kasir.'
                    : "Kurir TaniKita sedang mengantar sesuai jadwal {$order->delivery_slot}.",
                'time' => $currentRank >= 3 ? $order->updated_at->format('d M Y, H:i').' WITA' : $order->delivery_slot,
                'icon' => $isPickup ? 'store' : 'truck',
            ],
            [
                'key' => 'completed',
                'title' => $isPickup ? 'Pesanan Diambil' : 'Pesanan Diterima',
                'desc' => 'Transaksi selesai. Terima kasih telah berbelanja bahan segar di TaniKita!',
                'time' => $currentRank >= 4 ? $order->updated_at->format('d M Y, H:i').' WITA' : '—',
                'icon' => 'star',
            ],
        ];

        $progressPercent = $isCancelled ? 0 : (int) round(($currentRank / 4) * 100);
    @endphp

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="bg-white rounded-3xl border border-[#171A18]/10 overflow-hidden shadow-xs">
            {{-- Header --}}
            <div class="p-6 sm:p-7 {{ $order->payment_status === 'paid' ? 'bg-gradient-to-r from-[#103E26] to-[#1B6B42] text-white' : ($isCancelled ? 'bg-rose-800 text-white' : 'bg-[#171A18] text-white') }}">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-wider opacity-85">
                            <span>{{ $order->isB2b() ? 'Purchase Order B2B' : 'Pelacakan Pesanan' }}</span>
                            <span>·</span>
                            <span>Nota {{ $order->displayInvoiceNumber() }}</span>
                            @if($order->po_number)
                                <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 text-[10px]">PO {{ $order->po_number }}</span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold mt-1 tracking-tight">{{ $order->order_number }}</h1>
                        <p class="text-xs opacity-85 mt-1">
                            {{ $order->created_at->format('d M Y, H:i') }} WITA · {{ $order->store->name }} · {{ $order->deliveryServiceLabel() }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold {{ $order->payment_status === 'paid' ? 'bg-white text-[#135031]' : ($isCancelled ? 'bg-rose-100 text-rose-900' : 'bg-amber-400 text-slate-950') }}">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                        <div class="text-xs opacity-90 mt-1.5">
                            Status: <strong>{{ $order->orderStatusLabel() }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-7 space-y-6">
                {{-- Fore Coffee Style Pickup Code Card --}}
                @if($isPickup && ! $isCancelled && $order->pickup_code)
                    <div class="rounded-2xl border-2 border-[#1B6B42] bg-[#EFF8F3] p-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-wider text-[#1B6B42]">Kode Ambil di Gerai (Pick Up PIN)</div>
                            <div class="text-3xl font-extrabold tracking-widest text-[#135031] mt-1 font-mono">{{ $order->pickup_code }}</div>
                            <p class="text-xs text-[#58605B] mt-1">Tunjukkan kode ini ke kasir <strong>{{ $order->store->name }}</strong> saat status pesanan <strong>Siap Diambil</strong>.</p>
                        </div>
                        <div class="text-xs sm:text-right text-[#135031] bg-white/80 rounded-xl px-4 py-2.5 border border-[#1B6B42]/20">
                            <div class="font-extrabold">{{ $order->delivery_slot }}</div>
                            <div class="text-[#58605B] mt-0.5">{{ $order->store->opening_hours }}</div>
                        </div>
                    </div>
                @endif

                {{-- Enterprise Visual Tracking Timeline --}}
                @if(! $isCancelled)
                    <div class="rounded-2xl border border-[#171A18]/10 bg-[#FAFBF9] p-5 sm:p-6 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#1B6B42]">Linimasa Pelacakan Langsung</div>
                                <h2 class="text-sm sm:text-base font-extrabold text-[#171A18] mt-0.5">
                                    {{ $milestones[$currentRank]['title'] ?? $order->orderStatusLabel() }}
                                </h2>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#EFF8F3] text-[#135031] text-xs font-extrabold">
                                Tahap {{ $currentRank + 1 }} dari 5
                            </span>
                        </div>

                        {{-- Horizontal Connected Milestone Stepper (Desktop/Tablet) --}}
                        <div class="hidden sm:block relative pt-1 pb-2">
                            <div class="absolute top-6 left-6 right-6 h-1 bg-[#E5EAE7] rounded-full">
                                <div
                                    class="h-full bg-[#1B6B42] rounded-full transition-all duration-500"
                                    style="width: {{ $progressPercent }}%"
                                ></div>
                            </div>

                            <div class="relative grid grid-cols-5 gap-2">
                                @foreach($milestones as $idx => $ms)
                                    @php
                                        $isDone = $idx < $currentRank;
                                        $isCurrent = $idx === $currentRank;
                                    @endphp
                                    <div class="flex flex-col items-center text-center">
                                        <div class="relative">
                                            @if($isCurrent && $currentRank < 4)
                                                <span class="absolute -inset-1.5 rounded-full bg-[#1B6B42]/20 animate-ping"></span>
                                            @endif
                                            <div
                                                class="relative w-10 h-10 rounded-full flex items-center justify-center border-2 transition-all {{ $isDone ? 'bg-[#1B6B42] border-[#1B6B42] text-white' : ($isCurrent ? 'bg-white border-[#1B6B42] text-[#1B6B42] ring-4 ring-[#1B6B42]/15' : 'bg-white border-[#D6DDD9] text-slate-400') }}"
                                            >
                                                @if($isDone)
                                                    <x-lucide-check class="w-4 h-4 stroke-[2.8]" />
                                                @elseif($ms['icon'] === 'receipt')
                                                    <x-lucide-receipt class="w-4 h-4" />
                                                @elseif($ms['icon'] === 'check')
                                                    <x-lucide-badge-check class="w-4 h-4" />
                                                @elseif($ms['icon'] === 'box')
                                                    <x-lucide-package class="w-4 h-4" />
                                                @elseif($ms['icon'] === 'store')
                                                    <x-lucide-store class="w-4 h-4" />
                                                @elseif($ms['icon'] === 'truck')
                                                    <x-lucide-truck class="w-4 h-4" />
                                                @else
                                                    <x-lucide-star class="w-4 h-4" />
                                                @endif
                                            </div>
                                        </div>
                                        <div class="mt-2.5 text-[11px] font-extrabold leading-tight {{ $idx <= $currentRank ? 'text-[#171A18]' : 'text-slate-400' }}">
                                            {{ $ms['title'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Detailed Vertical Activity Log --}}
                        <div class="pt-2 border-t border-[#171A18]/8">
                            <ol class="relative border-l-2 border-[#DCE5DF] ml-3 space-y-4">
                                @foreach($milestones as $idx => $ms)
                                    @php
                                        $isDone = $idx < $currentRank;
                                        $isCurrent = $idx === $currentRank;
                                    @endphp
                                    <li class="pl-6 relative">
                                        <span
                                            class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 flex items-center justify-center {{ $isDone ? 'bg-[#1B6B42] border-[#1B6B42]' : ($isCurrent ? 'bg-white border-[#1B6B42] ring-4 ring-[#1B6B42]/20' : 'bg-white border-[#D1D9D4]') }}"
                                        >
                                            @if($isDone)
                                                <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                            @elseif($isCurrent)
                                                <span class="w-2 h-2 rounded-full bg-[#1B6B42]"></span>
                                            @endif
                                        </span>

                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs sm:text-[13px] font-extrabold {{ $idx <= $currentRank ? 'text-[#171A18]' : 'text-slate-400' }}">
                                                    {{ $ms['title'] }}
                                                </span>
                                                @if($isCurrent)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#1B6B42] text-white text-[10px] font-extrabold">Saat Ini</span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] font-semibold {{ $idx <= $currentRank ? 'text-[#58605B]' : 'text-slate-400' }}">
                                                {{ $ms['time'] }}
                                            </span>
                                        </div>
                                        <p class="text-xs mt-0.5 leading-relaxed {{ $idx <= $currentRank ? 'text-[#58605B]' : 'text-slate-400' }}">
                                            {{ $ms['desc'] }}
                                        </p>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-5 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                            <x-lucide-x class="w-4 h-4 stroke-[2.5]" />
                        </span>
                        <div>
                            <div class="text-sm font-extrabold text-rose-900">Pesanan Dibatalkan ({{ $order->paymentStatusLabel() }})</div>
                            <p class="text-xs text-rose-800 mt-1">Stok produk di gerai {{ $order->store->name }} telah dikembalikan secara otomatis ke sistem inventori.</p>
                        </div>
                    </div>
                @endif

                {{-- Payment / Action Panel --}}
                @if(! $isCancelled && $order->payment_status === 'unpaid')
                    @if($isNetB2b)
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-extrabold text-amber-950">Faktur Tempo B2B (NET {{ $order->payment_term_days }} Hari)</h2>
                                <p class="text-xs text-amber-900 mt-1">
                                    PO Anda sudah terkonfirmasi dan segera diproses cabang. Jatuh tempo pelunasan faktur: <strong>{{ $order->payment_due_at?->format('d M Y') }}</strong>.
                                </p>
                            </div>
                            <a
                                href="{{ route('orders.invoice', $order->order_number) }}"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-900 hover:bg-amber-950 text-white text-xs font-extrabold transition"
                            >
                                <x-lucide-file-text class="w-4 h-4" />
                                <span>Lihat &amp; Unduh Faktur</span>
                            </a>
                        </div>
                    @elseif($isCod)
                        <div class="rounded-2xl border border-[#1B6B42]/25 bg-[#EFF8F3] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-extrabold text-[#135031]">Bayar di Tempat (COD / Tunai)</h2>
                                <p class="text-xs text-[#135031]/85 mt-1">
                                    Pesanan dikonfirmasi. Siapkan uang tunai <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> saat {{ $isPickup ? 'pengambilan di kasir gerai' : 'kurir tiba di alamat Anda' }}.
                                </p>
                            </div>
                            @if(in_array($order->order_status, ['pending', 'confirmed'], true))
                                <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-lg border border-rose-300 bg-white text-rose-700 hover:bg-rose-50 text-xs font-bold cursor-pointer">
                                        Batalkan Pesanan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        <div class="rounded-2xl border-2 border-[#1B6B42]/25 bg-[#EFF8F3]/70 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <h2 class="text-sm font-extrabold text-[#171A18]">Menunggu Penyelesaian Pembayaran</h2>
                                    <p class="text-xs text-[#58605B] mt-0.5">Metode dipilih: <strong class="text-[#171A18]">{{ $order->paymentMethodLabel() }}</strong></p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <div class="text-[11px] text-[#58605B]">Total Tagihan</div>
                                    <div class="text-2xl font-extrabold text-[#D45218] tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                </div>
                            </div>

                            @if($midtransConfigured && $order->snap_token)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                    <button type="button" id="pay-button" class="px-5 py-2.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-xs sm:text-sm cursor-pointer">
                                        Lanjutkan Bayar ({{ $order->paymentMethodLabel() }})
                                    </button>
                                    <form action="{{ route('orders.sync_payment', $order->order_number) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-800 font-bold text-xs cursor-pointer">Cek Status</button>
                                    </form>
                                    <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                        @csrf
                                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-700 font-bold text-xs cursor-pointer">Batalkan</button>
                                    </form>
                                </div>
                            @elseif($midtransConfigured)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="px-4 py-2.5 rounded-xl bg-[#1B6B42] text-white font-extrabold text-xs">Muat Ulang Token</a>
                                    <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                        @csrf
                                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-700 font-bold text-xs cursor-pointer">Batalkan</button>
                                    </form>
                                </div>
                            @else
                                <div class="mt-4 pt-4 border-t border-[#1B6B42]/20">
                                    <div class="text-xs font-semibold text-amber-900 bg-amber-100/80 border border-amber-200 rounded-xl px-3.5 py-2 mb-3">
                                        <strong>Mode Simulasi Lokal:</strong> Set <code>MIDTRANS_CLIENT_KEY</code> &amp; <code>MIDTRANS_SERVER_KEY</code> di <code>.env</code> untuk popup Snap langsung dari checkout.
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <form action="{{ route('orders.simulate', $order->order_number) }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                                            @csrf
                                            <select name="payment_method" class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold">
                                                @foreach(\App\Services\MidtransService::onlinePaymentMethods() as $m)
                                                    <option value="{{ $m['code'] }}" @selected($order->payment_method === $m['code'])>{{ $m['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-xs cursor-pointer">
                                                Simulasikan Bayar Lunas
                                            </button>
                                        </form>
                                        <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                            @csrf
                                            <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-700 font-bold text-xs cursor-pointer">Batalkan</button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                @elseif($order->payment_status === 'paid')
                    <div class="rounded-2xl bg-[#EFF8F3] border border-[#1B6B42]/25 p-4 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                        <div class="text-[#135031]">
                            <span class="font-extrabold">Pembayaran Lunas</span> via <strong>{{ $order->paymentMethodLabel() }}</strong>
                            @if($order->paid_at)
                                · {{ $order->paid_at->format('d M Y, H:i') }} WITA
                            @endif
                        </div>
                        @if(in_array($order->order_status, ['out_for_delivery', 'ready_for_pickup'], true))
                            <form action="{{ route('orders.confirm_received', $order->order_number) }}" method="POST" onsubmit="return confirm('Konfirmasi pesanan sudah diterima?');">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold cursor-pointer">
                                    Konfirmasi Pesanan Diterima
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- Confirm Received for COD / NET --}}
                @if(($isCod || $isNetB2b) && ! $isCancelled && $order->payment_status === 'unpaid' && in_array($order->order_status, ['out_for_delivery', 'ready_for_pickup'], true))
                    <div class="rounded-2xl bg-blue-50 border border-blue-200 p-4 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                        <span class="text-blue-900 font-semibold">Barang sudah diterima dengan baik?</span>
                        <form action="{{ route('orders.confirm_received', $order->order_number) }}" method="POST" onsubmit="return confirm('Konfirmasi barang sudah diterima?');">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-extrabold cursor-pointer">
                                Konfirmasi Diterima
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Detail Pemesan & Pengiriman --}}
                <div class="grid sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-[#F6F7F5] border border-[#171A18]/8">
                        <div class="text-[11px] font-bold uppercase text-[#58605B] mb-1">Pemesan &amp; Pembayaran</div>
                        <div class="font-extrabold text-[#171A18] text-sm">{{ $order->customer_name }}</div>
                        <div class="text-[#58605B] mt-0.5">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                        <div class="text-[#171A18] mt-2">Metode: <strong>{{ $order->paymentMethodLabel() }}</strong></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#F6F7F5] border border-[#171A18]/8">
                        <div class="text-[11px] font-bold uppercase text-[#58605B] mb-1">{{ $isPickup ? 'Lokasi Ambil di Gerai' : 'Alamat & Zona Pengiriman' }}</div>
                        <div class="font-semibold text-[#171A18] leading-relaxed">{{ $order->shipping_address }}</div>
                        <div class="font-bold text-[#1B6B42] mt-1">
                            {{ $order->delivery_slot }}
                            @if($order->deliveryZone)
                                · {{ $order->deliveryZone->name }}
                            @endif
                        </div>
                        @if($order->notes)
                            <div class="text-[#58605B] mt-1">Catatan: {{ $order->notes }}</div>
                        @endif
                    </div>
                </div>

                {{-- Rincian Produk --}}
                <div>
                    <h3 class="text-sm font-extrabold text-[#171A18] mb-2.5">Rincian Item</h3>
                    <div class="divide-y divide-[#171A18]/8 border border-[#171A18]/10 rounded-2xl overflow-hidden">
                        @foreach($order->items as $item)
                            <div class="px-4 py-3 flex items-center justify-between text-xs sm:text-sm bg-white">
                                <div>
                                    <div class="font-bold text-[#171A18]">{{ $item->product_name }}</div>
                                    <div class="text-xs text-[#58605B]">{{ $item->quantity }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }} ({{ $item->unit }})</div>
                                </div>
                                <div class="font-extrabold text-[#171A18] tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 space-y-1.5 text-xs sm:text-sm max-w-xs ml-auto">
                        <div class="flex justify-between text-[#58605B]"><span>Subtotal</span><span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                        @if($order->discount_amount > 0)
                            <div class="flex justify-between text-[#C8322B] font-semibold"><span>Diskon / Hemat</span><span class="tabular-nums">− Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span></div>
                        @endif
                        <div class="flex justify-between text-[#58605B]"><span>Ongkos Kirim</span><span class="tabular-nums">{{ $order->delivery_fee === 0 ? 'GRATIS' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between font-extrabold text-base text-[#171A18] pt-2 border-t border-[#171A18]/10">
                            <span>Total</span>
                            <span class="text-[#1B6B42] tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Footer Actions: Single Unified Invoice & Download Button --}}
                <div class="pt-4 border-t border-[#171A18]/10 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ $order->isB2b() ? route('b2b.portal') : route('orders.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#1B6B42] hover:underline">
                        <x-lucide-arrow-left class="w-4 h-4" />
                        <span>Kembali ke {{ $order->isB2b() ? 'Portal B2B' : 'Pesanan Saya' }}</span>
                    </a>
                    <a
                        href="{{ route('orders.invoice', $order->order_number) }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#171A18] hover:bg-black text-white text-xs font-extrabold shadow-xs transition"
                    >
                        <x-lucide-file-text class="w-4 h-4" />
                        <span>Lihat &amp; Unduh Nota</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if($midtransConfigured && $order->snap_token && $order->payment_status === 'unpaid' && ! in_array($order->payment_method, ['cod', 'b2b_invoice'], true))
        <script>
            document.getElementById('pay-button')?.addEventListener('click', function () {
                window.openMidtransSnap(@json($order->snap_token), @json(route('orders.sync_payment', $order->order_number)));
            });
        </script>
    @endif
@endpush
