@extends('layouts.app')

@section('title', 'Riwayat Pembelian & Status Pesanan — TaniKita')

@section('content')
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">Riwayat Pembelian &amp; Pelacakan</h1>
                <p class="text-sm text-gray-500 mt-0.5">Pantau status pembayaran, proses penyiapan toko, dan pengantaran kurir Anda.</p>
            </div>
            <a href="{{ route('account.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50">
                <x-lucide-arrow-left class="w-3.5 h-3.5" />
                <span>Pengaturan Akun</span>
            </a>
        </div>

        {{-- Tab Filter Status --}}
        <div class="flex flex-wrap items-center gap-2 mb-4">
            @php
                $tabs = [
                    'all' => 'Semua (' . ($counts['all'] ?? $orders->total()) . ')',
                    'unpaid' => 'Menunggu Pembayaran (' . ($counts['unpaid'] ?? 0) . ')',
                    'shipping' => 'Diproses & Pengantaran (' . ($counts['shipping'] ?? 0) . ')',
                    'completed' => 'Selesai (' . ($counts['completed'] ?? 0) . ')',
                    'cancelled' => 'Dibatalkan (' . ($counts['cancelled'] ?? 0) . ')',
                ];
                $activeTab = $tab ?? 'all';
            @endphp
            @foreach($tabs as $key => $label)
                <a
                    href="{{ route('orders.index', array_filter(['tab' => $key, 'q' => $search ?? null])) }}"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $activeTab === $key ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-gray-700 border-gray-200 hover:border-emerald-400' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Search & Payment Filter --}}
        <form action="{{ route('orders.index') }}" method="GET" class="mb-6 bg-white rounded-xl border border-gray-200 p-3 flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <input
                type="text"
                name="q"
                value="{{ $search ?? '' }}"
                placeholder="Cari nomor pesanan (TK-...) atau nama produk..."
                class="flex-1 min-w-[200px] rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-emerald-600"
            >
            <select name="payment" class="rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Status Bayar</option>
                <option value="unpaid" @selected(($paymentFilter ?? '') === 'unpaid')>Menunggu Pembayaran</option>
                <option value="paid" @selected(($paymentFilter ?? '') === 'paid')>Lunas</option>
                <option value="expired" @selected(($paymentFilter ?? '') === 'expired')>Kedaluwarsa</option>
                <option value="failed" @selected(($paymentFilter ?? '') === 'failed')>Gagal</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 text-white text-xs font-bold cursor-pointer">Filter</button>
            @if(! empty($search) || ! empty($paymentFilter))
                <a href="{{ route('orders.index', ['tab' => $activeTab]) }}" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-800">Reset</a>
            @endif
        </form>

        @if($orders->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-200 p-10 text-center">
                <p class="font-bold text-gray-800">Tidak ada pesanan pada filter ini.</p>
                <a href="{{ route('catalog') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold">Mulai Belanja</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($orders as $order)
                    <div class="bg-white rounded-2xl border border-gray-200 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="font-extrabold text-gray-900 hover:text-emerald-700">
                                        {{ $order->order_number }}
                                    </a>
                                    <span class="text-xs text-gray-400">·</span>
                                    <span class="text-xs font-semibold text-gray-500">{{ $order->displayInvoiceNumber() }}</span>
                                    <span class="text-xs text-gray-400">·</span>
                                    <span class="text-xs text-gray-600">{{ $order->created_at->format('d M Y, H:i') }} WITA</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ $order->store->name }} · {{ $order->fulfillment_type === 'pickup' ? 'Ambil di Toko' : 'Antar Kurir' }} ({{ $order->delivery_slot }}) · Metode: <strong>{{ $order->paymentMethodLabel() }}</strong>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->payment_status === 'unpaid' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                    Bayar: {{ $order->paymentStatusLabel() }}
                                </span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->order_status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($order->order_status === 'cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ $order->orderStatusLabel() }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-600">
                            {{ $order->items->take(3)->map(fn ($i) => $i->quantity . '× ' . $i->product_name)->implode(', ') }}
                            @if($order->items->count() > 3)
                                <span class="text-gray-400">+{{ $order->items->count() - 3 }} produk lainnya</span>
                            @endif
                        </div>

                        <div class="mt-3 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-sm">
                                <span class="text-gray-500">Total:</span>
                                <strong class="text-emerald-700 font-extrabold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50">
                                    Nota
                                </a>
                                @if($order->payment_status === 'unpaid' && $order->order_status !== 'cancelled' && $order->payment_method !== 'cod')
                                    <form action="{{ route('orders.sync_payment', $order->order_number) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50 cursor-pointer">
                                            Cek Status
                                        </button>
                                    </form>
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">
                                        Bayar Sekarang
                                    </a>
                                @else
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="px-3.5 py-1.5 rounded-lg border border-emerald-600 text-emerald-700 text-xs font-bold hover:bg-emerald-50">
                                        Detail &amp; Lacak Pesanan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
