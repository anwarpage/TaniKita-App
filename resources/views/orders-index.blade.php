@extends('layouts.app')

@section('title', 'Pesanan Saya — TaniKita')

@section('content')
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-6">Riwayat Pesanan Saya</h1>

        @if($orders->isEmpty())
            <div class="bg-white rounded-3xl border border-gray-100 p-10 text-center">
                <p class="font-bold text-gray-800">Belum ada pesanan</p>
                <a href="{{ route('catalog') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold">Mulai Belanja</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($orders as $order)
                    <a href="{{ route('orders.show', $order->order_number) }}" class="block bg-white rounded-2xl border border-gray-100 hover:border-emerald-300 p-5 shadow-xs transition">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-extrabold text-gray-900">{{ $order->order_number }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $order->created_at->format('d M Y, H:i') }} · {{ $order->store->name }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $order->paymentStatusLabel() }}
                                </span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-700">
                                    {{ $order->orderStatusLabel() }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between text-sm">
                            <span class="text-gray-600">{{ $order->items->count() }} jenis produk</span>
                            <span class="font-extrabold text-emerald-700">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
