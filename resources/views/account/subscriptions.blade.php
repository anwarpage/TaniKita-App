@extends('layouts.app')

@section('title', 'Langganan Kotak Panen Saya — TaniKita')

@section('content')
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">Langganan Kotak Panen Saya</h1>
                <p class="text-sm text-gray-500 mt-0.5">Kelola jadwal pengiriman paket sayur mingguan Anda.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('account.index') }}" class="px-3.5 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700 hover:bg-gray-50">← Pengaturan Akun</a>
                <a href="{{ route('subscriptions.index') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">+ Daftar Paket Baru</a>
            </div>
        </div>

        @if($subscriptions->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-200 p-10 text-center">
                <p class="font-bold text-gray-800">Anda belum memiliki langganan Kotak Panen.</p>
                <a href="{{ route('subscriptions.index') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold">Lihat Paket Kotak Panen</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($subscriptions as $sub)
                    <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-extrabold text-gray-900">{{ $sub->plan_name }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $sub->status === 'active' ? 'bg-emerald-100 text-emerald-800' : ($sub->status === 'paused' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                    {{ strtoupper($sub->status) }}
                                </span>
                            </div>
                            <div class="text-xs text-gray-600 mt-1">
                                Cabang: <strong>{{ $sub->store?->name }}</strong> · Jadwal kirim: <strong>Setiap {{ $sub->delivery_day }}</strong> · Rp {{ number_format($sub->price_per_week, 0, ',', '.') }}/minggu
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">Alamat: {{ $sub->shipping_address }}</div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if($sub->status !== 'active')
                                <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">Aktifkan</button>
                                </form>
                            @endif
                            @if($sub->status === 'active')
                                <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="paused">
                                    <button type="submit" class="px-3.5 py-2 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 text-xs font-bold cursor-pointer">Jeda</button>
                                </form>
                            @endif
                            @if($sub->status !== 'cancelled')
                                <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST" onsubmit="return confirm('Batalkan langganan ini?');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="px-3.5 py-2 rounded-lg border border-rose-200 text-rose-700 text-xs font-bold cursor-pointer">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
