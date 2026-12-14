@extends('layouts.app')

@section('title', 'Langganan TaniBox Saya — TaniKita')

@section('content')
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-[#171A18]">Langganan TaniBox Bulanan</h1>
                <p class="text-xs text-[#58605B] mt-0.5">Pantau status pembayaran, sisa kuota 4× pengiriman bulanan, atau jeda/perpanjang langsung di aplikasi.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('tanibox.index') }}" class="px-4 py-2 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold">+ Paket TaniBox Baru</a>
                <a href="{{ route('account.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18]">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Akun</span>
                </a>
            </div>
        </div>

        @if($subscriptions->isEmpty())
            <div class="bg-white rounded-2xl border border-[#171A18]/10 p-10 text-center">
                <p class="text-sm font-extrabold text-[#171A18]">Belum ada langganan TaniBox</p>
                <p class="text-xs text-[#58605B] mt-1">Berlangganan TaniBox bulanan untuk 4× pengiriman sayur &amp; buah segar otomatis setiap pekan.</p>
                <a href="{{ route('tanibox.index') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-[#1B6B42] text-white text-xs font-extrabold">Lihat Paket TaniBox</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($subscriptions as $sub)
                    @php
                        $badgeMap = [
                            'awaiting_payment' => ['bg-amber-100 text-amber-900', 'MENUNGGU PEMBAYARAN'],
                            'pending' => ['bg-amber-100 text-amber-900', 'MENUNGGU PEMBAYARAN'],
                            'active' => ['bg-emerald-100 text-emerald-800', 'AKTIF'],
                            'paused' => ['bg-blue-100 text-blue-800', 'DIJEDA'],
                            'expired' => ['bg-slate-200 text-slate-700', 'PERIODE SELESAI'],
                            'cancelled' => ['bg-rose-100 text-rose-800', 'DIBATALKAN'],
                        ];
                        [$badgeClass, $badgeText] = $badgeMap[$sub->status] ?? ['bg-gray-100 text-gray-700', strtoupper($sub->status)];
                    @endphp
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-extrabold text-[#171A18]">{{ $sub->plan_name }}</h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $badgeClass }}">{{ $badgeText }}</span>
                                    @if($sub->subscription_code)
                                        <span class="text-[11px] font-mono text-[#58605B]">{{ $sub->subscription_code }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-[#58605B] mt-1">
                                    Cabang: <strong>{{ $sub->store?->name }}</strong> · Jadwal: <strong>{{ $sub->delivery_day }}</strong> ({{ $sub->delivery_slot }})
                                </div>
                                <div class="text-xs text-[#58605B] mt-0.5">Alamat: {{ $sub->shipping_address }}</div>
                            </div>

                            <div class="text-left sm:text-right">
                                <div class="text-base font-extrabold text-[#1B6B42] tabular-nums">
                                    Rp {{ number_format($sub->monthlyPrice(), 0, ',', '.') }}
                                    <span class="text-xs font-normal text-[#58605B]">/ bulan</span>
                                </div>
                                <div class="text-[11px] text-[#58605B] mt-0.5">
                                    Sisa pengiriman: <strong>{{ $sub->deliveries_remaining }}/{{ $sub->deliveries_per_month }}</strong>
                                    @if($sub->next_delivery_date)
                                        · Kirim berikut: <strong>{{ $sub->next_delivery_date->format('d M Y') }}</strong>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($sub->deliveries->isNotEmpty())
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-[#171A18]/8">
                                @foreach($sub->deliveries as $del)
                                    <div class="rounded-xl border px-3 py-2 text-[11px] {{ $del->status === 'delivered' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-[#F6F7F5] border-[#171A18]/10 text-[#171A18]' }}">
                                        <div class="font-extrabold">Kirim #{{ $del->sequence_number }}</div>
                                        <div class="text-[#58605B]">{{ $del->scheduled_date->format('d M Y') }}</div>
                                        <div class="font-bold mt-0.5">{{ $del->statusLabel() }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#171A18]/8">
                            <div class="text-[11px] text-[#58605B]">
                                Pembayaran: <strong>{{ $sub->paymentStatusLabel() }}</strong>
                                @if($sub->current_period_end)
                                    · Berlaku s/d {{ $sub->current_period_end->format('d M Y') }}
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if(! $sub->isPaid() && in_array($sub->status, ['awaiting_payment', 'pending'], true) && $sub->subscription_code)
                                    <a href="{{ route('tanibox.payment', $sub->subscription_code) }}" class="inline-flex items-center gap-1 px-4 py-1.5 rounded-lg bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold">
                                        <span>Bayar Sekarang</span>
                                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                    </a>
                                @endif

                                @if($sub->status === 'active')
                                    <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="paused">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 text-xs font-bold cursor-pointer">Jeda</button>
                                    </form>
                                @elseif($sub->status === 'paused' && $sub->isPaid())
                                    <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-800 text-xs font-bold cursor-pointer">Lanjutkan</button>
                                    </form>
                                @endif

                                @if(in_array($sub->status, ['active', 'expired'], true) && $sub->isPaid())
                                    <form action="{{ route('tanibox.renew', $sub) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#171A18] hover:bg-black text-white text-xs font-bold cursor-pointer">
                                            Perpanjang Bulan Berikutnya
                                        </button>
                                    </form>
                                @endif

                                @if(in_array($sub->status, ['awaiting_payment', 'pending', 'active', 'paused'], true))
                                    <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST" onsubmit="return confirm('Batalkan langganan TaniBox ini?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-white text-rose-700 text-xs font-bold cursor-pointer">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
