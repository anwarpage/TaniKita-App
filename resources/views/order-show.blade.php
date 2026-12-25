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

        $steps = [
            [
                'label' => 'Dibuat',
                'time' => $order->created_at->format('d M, H:i'),
                'status_text' => "Pesanan {$order->order_number} diterima oleh {$order->store->name}.",
            ],
            [
                'label' => $isCod ? 'Dikonfirmasi' : ($isNetB2b ? "Tempo NET {$order->payment_term_days}" : 'Dibayar'),
                'time' => $order->paid_at ? $order->paid_at->format('d M, H:i') : ($currentRank >= 1 ? $order->created_at->format('d M, H:i') : ''),
                'status_text' => $isCod
                    ? 'Pesanan COD dikonfirmasi.'
                    : ($isNetB2b
                        ? 'PO B2B masuk antrean pasokan.'
                        : ($order->payment_status === 'paid'
                            ? 'Pembayaran via '.$order->paymentMethodLabel().' terverifikasi.'
                            : 'Menunggu pelunasan via '.$order->paymentMethodLabel().'.')),
            ],
            [
                'label' => 'Dikemas',
                'time' => $currentRank >= 2 ? $order->updated_at->format('d M, H:i') : '',
                'status_text' => "Tim {$order->store->name} sedang menyortir dan mengemas pesanan Anda.",
            ],
            [
                'label' => $isPickup ? 'Siap Diambil' : 'Dikirim',
                'time' => $currentRank >= 3 ? $order->updated_at->format('d M, H:i') : '',
                'status_text' => $isPickup
                    ? 'Pesanan siap di kasir gerai. Tunjukkan kode ambil saat mengambil.'
                    : "Pesanan sedang diantar oleh {$order->courierLabel()} ({$order->delivery_slot}).",
            ],
            [
                'label' => 'Selesai',
                'time' => $currentRank >= 4 ? $order->updated_at->format('d M, H:i') : '',
                'status_text' => 'Pesanan telah selesai.',
            ],
        ];

        $progressPercent = $isCancelled ? 0 : (int) round(($currentRank / 4) * 100);
        $activeStep = $steps[$currentRank] ?? $steps[0];
    @endphp

    <section class="bg-[#F5F6F5] min-h-[82vh] py-6 sm:py-9">
        <div class="tk-wrap max-w-4xl space-y-4">
            {{-- Top Back & Invoice Action Row --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ $order->isB2b() ? route('b2b.portal') : route('orders.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#58605B] hover:text-[#1B6B42] transition-colors">
                    <x-lucide-arrow-left class="w-4 h-4" />
                    <span>{{ $order->isB2b() ? 'Portal B2B' : 'Pesanan Saya' }}</span>
                </a>
                <a
                    href="{{ route('orders.invoice', $order->order_number) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 h-9 rounded-xl border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] hover:text-[#1B6B42] transition-colors"
                >
                    <x-lucide-file-text class="w-3.5 h-3.5" />
                    <span>Lihat &amp; Unduh Nota</span>
                </a>
            </div>

            {{-- Card 1: Order Header + Single Clean Big-Tech Timeline --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/8 overflow-hidden">
                <div class="p-5 sm:p-6 flex flex-wrap items-start justify-between gap-4 border-b border-[#171A18]/8">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg sm:text-xl font-extrabold tracking-[-0.02em] text-[#171A18]">{{ $order->order_number }}</h1>
                            @if($order->po_number)
                                <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[11px] font-bold">PO {{ $order->po_number }}</span>
                            @endif
                        </div>
                        <div class="text-xs text-[#58605B] mt-1">
                            {{ $order->created_at->format('d M Y, H:i') }} WITA · {{ $order->store->name }} · {{ $order->displayInvoiceNumber() }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isCancelled ? 'bg-rose-100 text-rose-800' : ($order->payment_status === 'paid' ? 'bg-[#EFF8F3] text-[#135031]' : 'bg-amber-100 text-amber-900') }}">
                            {{ $order->orderStatusLabel() }}
                        </span>
                    </div>
                </div>

                @if(! $isCancelled)
                    <div class="p-5 sm:p-6 space-y-5">
                        {{-- Desktop Horizontal Stepper --}}
                        <div class="hidden sm:block relative pt-1">
                            <div class="absolute top-4 left-[10%] right-[10%] h-[2px] bg-[#171A18]/10">
                                <div class="h-full bg-[#1B6B42] transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
                            </div>

                            <ol class="relative grid grid-cols-5 gap-2">
                                @foreach($steps as $idx => $step)
                                    @php
                                        $isDone = $idx < $currentRank;
                                        $isCurrent = $idx === $currentRank;
                                    @endphp
                                    <li class="flex flex-col items-center text-center">
                                        <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold border-2 {{ $isDone ? 'bg-[#1B6B42] border-[#1B6B42] text-white' : ($isCurrent ? 'bg-white border-[#1B6B42] text-[#1B6B42] ring-4 ring-[#1B6B42]/12' : 'bg-white border-[#171A18]/15 text-[#58605B]') }}">
                                            @if($isDone)
                                                <x-lucide-check class="w-3.5 h-3.5 stroke-[2.8]" />
                                            @else
                                                {{ $idx + 1 }}
                                            @endif
                                        </span>
                                        <span class="mt-2 text-xs font-bold {{ $idx <= $currentRank ? 'text-[#171A18]' : 'text-[#58605B]/70' }}">{{ $step['label'] }}</span>
                                        @if($step['time'])
                                            <span class="text-[11px] text-[#58605B] mt-0.5 tabular-nums">{{ $step['time'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Mobile Compact Vertical Stepper --}}
                        <ol class="sm:hidden relative border-l-2 border-[#171A18]/10 ml-2.5 space-y-3.5">
                            @foreach($steps as $idx => $step)
                                @php
                                    $isDone = $idx < $currentRank;
                                    $isCurrent = $idx === $currentRank;
                                @endphp
                                <li class="pl-5 relative flex items-center justify-between gap-2 text-xs">
                                    <span class="absolute -left-[7px] w-3 h-3 rounded-full border-2 {{ $isDone ? 'bg-[#1B6B42] border-[#1B6B42]' : ($isCurrent ? 'bg-white border-[#1B6B42] ring-3 ring-[#1B6B42]/15' : 'bg-white border-[#171A18]/20') }}"></span>
                                    <span class="{{ $idx <= $currentRank ? 'font-bold text-[#171A18]' : 'text-[#58605B]/70' }}">{{ $step['label'] }}</span>
                                    <span class="text-[11px] text-[#58605B] tabular-nums">{{ $step['time'] }}</span>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Concise Current Status Line --}}
                        <div class="rounded-xl bg-[#F6F7F5] px-4 py-3 text-xs text-[#171A18] flex flex-wrap items-center justify-between gap-2">
                            <span>{{ $activeStep['status_text'] }}</span>
                            @if($order->paid_at && $order->payment_status === 'paid')
                                <span class="text-[#1B6B42] font-semibold">Lunas · {{ $order->paymentMethodLabel() }}</span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="p-5 sm:p-6 bg-rose-50/70 text-xs text-rose-900">
                        <span class="font-bold">Pesanan dibatalkan</span> ({{ $order->paymentStatusLabel() }}). Stok di {{ $order->store->name }} telah dikembalikan.
                    </div>
                @endif

                {{-- Pickup PIN Bar --}}
                @if($isPickup && ! $isCancelled && $order->pickup_code)
                    <div class="px-5 sm:px-6 py-4 border-t border-[#171A18]/8 bg-[#EFF8F3]/60 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-[#135031]">Kode Ambil di Gerai</div>
                            <div class="text-2xl font-extrabold tracking-widest text-[#171A18] font-mono mt-0.5">{{ $order->pickup_code }}</div>
                        </div>
                        <div class="text-xs text-[#58605B] sm:text-right">
                            <div class="font-bold text-[#171A18]">{{ $order->store->name }}</div>
                            <div>{{ $order->delivery_slot }} · {{ $order->store->opening_hours }}</div>
                        </div>
                    </div>
                @endif

                {{-- Contextual Payment / Confirmation Action Strip --}}
                @if(! $isCancelled && $order->payment_status === 'unpaid')
                    <div class="px-5 sm:px-6 py-4 border-t border-[#171A18]/8 bg-[#FAFBF9]">
                        @if($isNetB2b)
                            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                                <span class="text-[#171A18]">Faktur tempo NET {{ $order->payment_term_days }} · Jatuh tempo <strong>{{ $order->payment_due_at?->format('d M Y') }}</strong></span>
                                <a href="{{ route('orders.invoice', $order->order_number) }}" class="px-4 h-9 inline-flex items-center rounded-xl bg-[#171A18] text-white font-bold">Lihat Faktur</a>
                            </div>
                        @elseif($isCod)
                            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                                <span class="text-[#171A18]">Bayar tunai <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> saat {{ $isPickup ? 'ambil di kasir' : 'kurir tiba' }}.</span>
                                @if(in_array($order->order_status, ['pending', 'confirmed'], true))
                                    <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                        @csrf
                                        <button type="submit" class="px-3.5 h-9 rounded-xl border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 font-bold cursor-pointer">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="text-xs">
                                        <span class="text-[#58605B]">Menunggu pembayaran via</span>
                                        <strong class="text-[#171A18]">{{ $order->paymentMethodLabel() }}</strong>
                                    </div>
                                    <div class="text-lg font-extrabold text-[#171A18] tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                </div>

                                @if($midtransConfigured && $order->snap_token)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" id="pay-button" class="tk-btn px-5 h-10 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-bold text-xs sm:text-sm cursor-pointer">
                                            Bayar Sekarang
                                        </button>
                                        <form action="{{ route('orders.sync_payment', $order->order_number) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-4 h-10 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18] cursor-pointer">Cek Status</button>
                                        </form>
                                        <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                            @csrf
                                            <button type="submit" class="px-4 h-10 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-700 cursor-pointer">Batalkan</button>
                                        </form>
                                    </div>
                                @elseif($midtransConfigured)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('orders.show', $order->order_number) }}" class="px-4 h-10 inline-flex items-center rounded-xl bg-[#1B6B42] text-white font-bold text-xs">Muat Ulang Token</a>
                                        <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                            @csrf
                                            <button type="submit" class="px-4 h-10 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-700 cursor-pointer">Batalkan</button>
                                        </form>
                                    </div>
                                @elseif(! app()->isProduction() || config('app.demo_mode'))
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form action="{{ route('orders.simulate', $order->order_number) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <select name="payment_method" class="h-9 rounded-xl border border-[#171A18]/15 bg-white px-3 text-xs font-semibold">
                                                @foreach(\App\Services\MidtransService::onlinePaymentMethods() as $m)
                                                    <option value="{{ $m['code'] }}" @selected($order->payment_method === $m['code'])>{{ $m['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-4 h-9 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-bold text-xs cursor-pointer">
                                                Simulasikan Bayar Lunas
                                            </button>
                                        </form>
                                        <form action="{{ route('orders.cancel', $order->order_number) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?');">
                                            @csrf
                                            <button type="submit" class="px-3.5 h-9 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-700 cursor-pointer">Batalkan</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="text-xs text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                        Pembayaran online sedang dalam pemeliharaan. Silakan hubungi layanan pelanggan atau batalkan pesanan.
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Confirm Received Action Strip --}}
                @if(! $isCancelled && in_array($order->order_status, ['out_for_delivery', 'ready_for_pickup'], true))
                    <div class="px-5 sm:px-6 py-4 border-t border-[#171A18]/8 bg-[#EFF8F3]/60 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-[#135031]">Pesanan sudah Anda terima dengan baik?</span>
                        <form action="{{ route('orders.confirm_received', $order->order_number) }}" method="POST" onsubmit="return confirm('Konfirmasi pesanan sudah diterima?');">
                            @csrf
                            <button type="submit" class="tk-btn px-4 h-9 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold cursor-pointer">
                                Konfirmasi Diterima
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Card 2: Rincian Produk & Pembayaran --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6 space-y-5">
                <h2 class="text-base font-extrabold text-[#171A18]">Rincian Pesanan</h2>

                <div class="divide-y divide-[#171A18]/8 border-y border-[#171A18]/8">
                    @foreach($order->items as $item)
                        <div class="py-3 flex items-center justify-between gap-4 text-xs sm:text-sm">
                            <div>
                                <div class="font-bold text-[#171A18]">{{ $item->product_name }}</div>
                                <div class="text-xs text-[#58605B]">{{ $item->quantity }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }} ({{ $item->unit }})</div>
                            </div>
                            <div class="font-bold text-[#171A18] tabular-nums shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-2 text-xs sm:text-sm max-w-xs ml-auto">
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-[#58605B]">
                            <span>Total Harga Produk</span>
                            <span class="tabular-nums">Rp {{ number_format($order->grossSubtotal(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#C8322B] font-semibold">
                            <span>{{ $order->isB2b() ? 'Diskon Grosir B2B' : 'Diskon Promo Katalog' }}</span>
                            <span class="tabular-nums">− Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @else
                        <div class="flex justify-between text-[#58605B]">
                            <span>Subtotal Produk</span>
                            <span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-[#58605B]">
                        <span>Ongkos Kirim</span>
                        <span class="tabular-nums">{{ $order->delivery_fee === 0 ? 'Gratis' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span>
                    </div>
                    @if($order->voucher_discount > 0)
                        <div class="flex justify-between text-[#1B6B42] font-semibold">
                            <span>Voucher ({{ $order->voucher_code }})</span>
                            <span class="tabular-nums">− Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between font-extrabold text-base text-[#171A18] pt-2.5 border-t border-[#171A18]/10">
                        <span>Total</span>
                        <span class="tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Card 3: Info Pengiriman & Penerima --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6">
                <h2 class="text-base font-extrabold text-[#171A18] mb-4">Info Pengiriman</h2>
                <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-4 text-xs">
                    <div>
                        <dt class="text-[#58605B]">Penerima</dt>
                        <dd class="font-bold text-[#171A18] mt-0.5">{{ $order->customer_name }}</dd>
                        <dd class="text-[#58605B] mt-0.5">{{ $order->customer_phone }} · {{ $order->customer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#58605B]">Kurir &amp; Jadwal</dt>
                        <dd class="font-bold text-[#171A18] mt-0.5">
                            {{ $order->courierLabel() }}
                            @if($order->estimated_eta_minutes && ! $isPickup)
                                · ~{{ $order->estimated_eta_minutes }} mnt
                            @endif
                        </dd>
                        <dd class="text-[#58605B] mt-0.5">
                            {{ $order->delivery_slot }}@if($order->deliveryZone) · {{ $order->deliveryZone->name }}@endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#58605B]">{{ $isPickup ? 'Lokasi Gerai' : 'Alamat Pengantaran' }}</dt>
                        <dd class="font-medium text-[#171A18] mt-0.5 leading-relaxed">{{ $order->shipping_address }}</dd>
                        @if($order->notes)
                            <dd class="text-[#58605B] mt-1">Catatan: {{ $order->notes }}</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-[#58605B]">Metode Pembayaran</dt>
                        <dd class="font-bold text-[#171A18] mt-0.5">{{ $order->paymentMethodLabel() }}</dd>
                        <dd class="text-[#58605B] mt-0.5">Status: {{ $order->paymentStatusLabel() }}</dd>
                    </div>
                </dl>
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
