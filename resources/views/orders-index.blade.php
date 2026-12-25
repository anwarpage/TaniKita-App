@extends('layouts.app')

@section('title', 'Pesanan Saya — TaniKita')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[78vh] py-6 sm:py-9">
        <div class="tk-wrap">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">Pesanan Saya</h1>
                    <p class="text-xs sm:text-sm text-[#58605B] mt-0.5">Pantau pembayaran, penyiapan toko, dan pengantaran kurir Anda.</p>
                </div>
                <a href="{{ route('account.index') }}" class="inline-flex items-center gap-1.5 px-4 h-9 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18] hover:border-[#1B6B42]">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Akun Saya</span>
                </a>
            </div>

            {{-- Status Filter Tabs --}}
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-2 mb-4">
                @php
                    $tabs = [
                        'all' => 'Semua (' . ($counts['all'] ?? $orders->total()) . ')',
                        'unpaid' => 'Menunggu Bayar (' . ($counts['unpaid'] ?? 0) . ')',
                        'shipping' => 'Diproses & Diantar (' . ($counts['shipping'] ?? 0) . ')',
                        'completed' => 'Selesai (' . ($counts['completed'] ?? 0) . ')',
                        'cancelled' => 'Dibatalkan (' . ($counts['cancelled'] ?? 0) . ')',
                    ];
                    $activeTab = $tab ?? 'all';
                @endphp
                @foreach($tabs as $key => $label)
                    <a
                        href="{{ route('orders.index', array_filter(['tab' => $key, 'q' => $search ?? null])) }}"
                        class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-xl text-xs font-bold border transition {{ $activeTab === $key ? 'bg-[#1B6B42] text-white border-[#1B6B42]' : 'bg-white text-[#171A18] border-[#171A18]/12 hover:border-[#1B6B42]/50' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Search & Payment Filter --}}
            <form action="{{ route('orders.index') }}" method="GET" class="mb-5 bg-white rounded-2xl border border-[#171A18]/10 p-3 flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input
                    type="text"
                    name="q"
                    value="{{ $search ?? '' }}"
                    placeholder="Cari nomor pesanan (TK-...) atau nama produk..."
                    class="flex-1 min-w-[200px] h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]"
                >
                <select name="payment" class="h-10 rounded-xl border border-[#171A18]/15 px-3 text-xs font-semibold bg-white outline-none focus:border-[#1B6B42]">
                    <option value="">Semua Status Bayar</option>
                    <option value="unpaid" @selected(($paymentFilter ?? '') === 'unpaid')>Menunggu Pembayaran</option>
                    <option value="paid" @selected(($paymentFilter ?? '') === 'paid')>Lunas</option>
                    <option value="expired" @selected(($paymentFilter ?? '') === 'expired')>Kedaluwarsa</option>
                    <option value="failed" @selected(($paymentFilter ?? '') === 'failed')>Gagal</option>
                </select>
                <button type="submit" class="px-4 h-10 rounded-xl bg-[#171A18] hover:bg-black text-white text-xs font-bold cursor-pointer">Filter</button>
                @if(! empty($search) || ! empty($paymentFilter))
                    <a href="{{ route('orders.index', ['tab' => $activeTab]) }}" class="px-2 text-xs font-semibold text-[#58605B] hover:text-[#171A18]">Reset</a>
                @endif
            </form>

            @if($orders->isEmpty())
                <div class="bg-white rounded-2xl border border-[#171A18]/10 p-12 text-center">
                    <p class="font-bold text-[#171A18]">Belum ada pesanan pada filter ini</p>
                    <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center mt-4 px-5 h-10 rounded-xl bg-[#1B6B42] text-white text-sm font-bold">Mulai Belanja</a>
                </div>
            @else
                <div class="space-y-3.5">
                    @foreach($orders as $order)
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('orders.show', $order->order_number) }}" class="font-extrabold text-[#171A18] hover:text-[#1B6B42]">
                                            {{ $order->order_number }}
                                        </a>
                                        <span class="text-xs text-[#58605B]">·</span>
                                        <span class="text-xs font-medium text-[#58605B]">{{ $order->displayInvoiceNumber() }}</span>
                                        <span class="text-xs text-[#58605B]">·</span>
                                        <span class="text-xs text-[#58605B]">{{ $order->created_at->format('d M Y, H:i') }} WITA</span>
                                    </div>
                                    <div class="text-xs text-[#58605B] mt-1">
                                        {{ $order->store->name }} · {{ $order->fulfillment_type === 'pickup' ? 'Ambil di Gerai' : 'Antar Kurir' }} ({{ $order->delivery_slot }}) · <strong class="text-[#171A18]">{{ $order->paymentMethodLabel() }}</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $order->payment_status === 'paid' ? 'bg-[#EFF8F3] text-[#135031]' : ($order->payment_status === 'unpaid' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $order->paymentStatusLabel() }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $order->order_status === 'completed' ? 'bg-[#EFF8F3] text-[#135031]' : ($order->order_status === 'cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ $order->orderStatusLabel() }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-t border-[#171A18]/8 text-xs text-[#58605B]">
                                {{ $order->items->take(3)->map(fn ($i) => $i->quantity . '× ' . $i->product_name)->implode(', ') }}
                                @if($order->items->count() > 3)
                                    <span class="text-[#58605B]/75">+{{ $order->items->count() - 3 }} produk lainnya</span>
                                @endif
                            </div>

                            <div class="mt-3 pt-3 border-t border-[#171A18]/8 flex flex-wrap items-center justify-between gap-3">
                                <div class="text-sm">
                                    <span class="text-[#58605B]">Total:</span>
                                    <strong class="text-[#D45218] font-extrabold tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" rel="noopener" class="px-3 h-8 inline-flex items-center rounded-lg border border-[#171A18]/15 text-xs font-bold text-[#171A18] hover:bg-[#F6F7F5]">
                                        Nota
                                    </a>
                                    @if($order->payment_status === 'unpaid' && $order->order_status !== 'cancelled' && $order->payment_method !== 'cod')
                                        <form action="{{ route('orders.sync_payment', $order->order_number) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3 h-8 rounded-lg border border-[#171A18]/15 text-xs font-bold text-[#171A18] hover:bg-[#F6F7F5] cursor-pointer">
                                                Cek Status
                                            </button>
                                        </form>
                                        <a href="{{ route('orders.show', $order->order_number) }}" class="px-3.5 h-8 inline-flex items-center rounded-lg bg-[#1B6B42] text-white text-xs font-bold hover:bg-[#135031]">
                                            Bayar Sekarang
                                        </a>
                                    @else
                                        <a href="{{ route('orders.show', $order->order_number) }}" class="px-3.5 h-8 inline-flex items-center rounded-lg border border-[#1B6B42] text-[#1B6B42] text-xs font-bold hover:bg-[#EFF8F3]">
                                            Detail &amp; Lacak
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6">{{ $orders->links() }}</div>
            @endif
        </div>
    </section>
@endsection
