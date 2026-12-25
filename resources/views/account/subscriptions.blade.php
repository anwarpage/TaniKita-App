@extends('layouts.app')

@section('title', 'Langganan TaniBox Saya — TaniKita')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[78vh] py-6 sm:py-9">
        <div class="tk-wrap">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">Langganan TaniBox Saya</h1>
                    <p class="text-xs sm:text-sm text-[#58605B] mt-0.5">Pantau status pembayaran, kuota 4× pengiriman, atau jeda jadwal Anda.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('tanibox.index') }}" class="px-4 h-9 inline-flex items-center rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold">+ Paket Baru</a>
                    <a href="{{ route('account.index') }}" class="inline-flex items-center gap-1.5 px-4 h-9 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18] hover:border-[#1B6B42]">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" />
                        <span>Akun</span>
                    </a>
                </div>
            </div>

            @if($subscriptions->isEmpty())
                <div class="bg-white rounded-2xl border border-[#171A18]/10 p-12 text-center">
                    <p class="text-base font-extrabold text-[#171A18]">Belum ada langganan TaniBox</p>
                    <p class="text-xs text-[#58605B] mt-1">Pilih paket bulanan untuk 4× pengiriman sayur dan buah segar otomatis setiap minggu.</p>
                    <a href="{{ route('tanibox.index') }}" class="tk-btn inline-flex items-center mt-4 px-5 h-10 rounded-xl bg-[#1B6B42] text-white text-xs font-bold">Lihat Paket TaniBox</a>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($subscriptions as $sub)
                        @php
                            $badgeMap = [
                                'awaiting_payment' => ['bg-amber-100 text-amber-900', 'Menunggu Pembayaran'],
                                'pending' => ['bg-amber-100 text-amber-900', 'Menunggu Pembayaran'],
                                'active' => ['bg-[#EFF8F3] text-[#135031]', 'Aktif'],
                                'paused' => ['bg-blue-100 text-blue-800', 'Dijeda'],
                                'expired' => ['bg-[#F6F7F5] text-[#58605B]', 'Periode Selesai'],
                                'cancelled' => ['bg-rose-100 text-rose-800', 'Dibatalkan'],
                            ];
                            [$badgeClass, $badgeText] = $badgeMap[$sub->status] ?? ['bg-[#F6F7F5] text-[#58605B]', ucfirst($sub->status)];
                        @endphp
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-extrabold text-[#171A18]">{{ $sub->plan_name }}</h2>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $badgeClass }}">{{ $badgeText }}</span>
                                        @if($sub->subscription_code)
                                            <span class="text-xs font-mono text-[#58605B]">{{ $sub->subscription_code }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#58605B] mt-1">
                                        Gerai: <strong class="text-[#171A18]">{{ $sub->store?->name }}</strong> · {{ $sub->delivery_day }} ({{ $sub->delivery_slot }})
                                    </div>
                                    <div class="text-xs text-[#58605B] mt-0.5">{{ $sub->shipping_address }}</div>
                                </div>

                                <div class="text-left sm:text-right">
                                    <div class="text-base font-extrabold text-[#D45218] tabular-nums">
                                        Rp {{ number_format($sub->monthlyPrice(), 0, ',', '.') }}
                                        <span class="text-xs font-normal text-[#58605B]">/ bulan</span>
                                    </div>
                                    <div class="text-xs text-[#58605B] mt-0.5">
                                        Sisa kuota: <strong class="text-[#171A18]">{{ $sub->deliveries_remaining }}/{{ $sub->deliveries_per_month }}</strong>
                                        @if($sub->next_delivery_date)
                                            · Berikutnya: <strong class="text-[#171A18]">{{ $sub->next_delivery_date->format('d M Y') }}</strong>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if($sub->deliveries->isNotEmpty())
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-3 border-t border-[#171A18]/8">
                                    @foreach($sub->deliveries as $del)
                                        <div class="rounded-xl border px-3 py-2 text-xs {{ $del->status === 'delivered' ? 'bg-[#EFF8F3] border-[#1B6B42]/20 text-[#135031]' : 'bg-[#F6F7F5] border-[#171A18]/8 text-[#171A18]' }}">
                                            <div class="font-bold">Kirim #{{ $del->sequence_number }}</div>
                                            <div class="text-[11px] text-[#58605B]">{{ $del->scheduled_date->format('d M Y') }}</div>
                                            <div class="text-[11px] font-bold mt-0.5">{{ $del->statusLabel() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-[#171A18]/8">
                                <div class="text-xs text-[#58605B]">
                                    Pembayaran: <strong class="text-[#171A18]">{{ $sub->paymentStatusLabel() }}</strong>
                                    @if($sub->current_period_end)
                                        · Berlaku s/d {{ $sub->current_period_end->format('d M Y') }}
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if(! $sub->isPaid() && in_array($sub->status, ['awaiting_payment', 'pending'], true) && $sub->subscription_code)
                                        <a href="{{ route('tanibox.payment', $sub->subscription_code) }}" class="inline-flex items-center gap-1 px-4 h-8 rounded-lg bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold">
                                            <span>Bayar Sekarang</span>
                                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                        </a>
                                    @endif

                                    @if($sub->status === 'active')
                                        <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="paused">
                                            <button type="submit" class="px-3 h-8 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-xs font-bold cursor-pointer">Jeda</button>
                                        </form>
                                    @elseif($sub->status === 'paused' && $sub->isPaid())
                                        <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="px-3 h-8 rounded-lg border border-[#1B6B42]/30 bg-[#EFF8F3] text-[#135031] text-xs font-bold cursor-pointer">Lanjutkan</button>
                                        </form>
                                    @endif

                                    @if(in_array($sub->status, ['active', 'expired'], true) && $sub->isPaid())
                                        <form action="{{ route('tanibox.renew', $sub) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3 h-8 rounded-lg bg-[#171A18] hover:bg-black text-white text-xs font-bold cursor-pointer">
                                                Perpanjang
                                            </button>
                                        </form>
                                    @endif

                                    @if(in_array($sub->status, ['awaiting_payment', 'pending', 'active', 'paused'], true))
                                        <form action="{{ route('account.subscriptions.status', $sub) }}" method="POST" onsubmit="return confirm('Batalkan langganan TaniBox ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="px-3 h-8 rounded-lg border border-rose-200 bg-white text-rose-700 text-xs font-bold cursor-pointer">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
