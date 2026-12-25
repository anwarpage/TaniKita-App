@extends('layouts.app')

@section('title', 'Tagihan TaniBox '.$subscription->subscription_code.' — TaniKita')

@push('head')
    @if($midtransConfigured && $subscription->snap_token && $subscription->payment_status === 'unpaid')
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    <section class="bg-[#F6F7F5] min-h-[82vh] py-6 sm:py-10">
        <div class="tk-wrap max-w-3xl">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('account.subscriptions') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#58605B] hover:text-[#1B6B42] transition-colors">
                    <x-lucide-arrow-left class="w-4 h-4" />
                    <span>Langganan TaniBox Saya</span>
                </a>
                <span class="text-xs font-mono font-semibold text-[#58605B]">{{ $subscription->subscription_code }}</span>
            </div>

            <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                <div class="p-6 border-b border-[#171A18]/8 {{ $subscription->isPaid() ? 'bg-[#EFF8F3]' : ($subscription->status === 'cancelled' ? 'bg-rose-50' : 'bg-white') }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $subscription->isPaid() ? 'bg-[#1B6B42] text-white' : ($subscription->status === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-900') }}">
                                    {{ $subscription->statusLabel() }} · {{ $subscription->paymentStatusLabel() }}
                                </span>
                            </div>
                            <h1 class="text-xl sm:text-2xl font-extrabold text-[#171A18] mt-2">{{ $subscription->plan_name }}</h1>
                            <p class="text-xs text-[#58605B] mt-1">Kode tagihan {{ $subscription->subscription_code }} · {{ $subscription->store?->name }}</p>
                        </div>
                        <div class="text-left sm:text-right">
                            <div class="text-xs text-[#58605B]">Total Tagihan</div>
                            <div class="text-2xl font-extrabold text-[#D45218] tabular-nums mt-0.5">Rp {{ number_format($subscription->monthlyPrice(), 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    @if(! $subscription->isPaid() && $subscription->status !== 'cancelled')
                        <div class="rounded-2xl border border-[#1B6B42]/25 bg-[#EFF8F3]/60 p-5">
                            <h2 class="text-base font-extrabold text-[#171A18]">Selesaikan Pembayaran</h2>
                            <p class="text-xs text-[#58605B] mt-1 leading-relaxed">
                                Metode dipilih: <strong class="text-[#171A18]">{{ $subscription->paymentMethodLabel() }}</strong>. Setelah lunas, 4 jadwal pengiriman TaniBox langsung aktif otomatis.
                            </p>

                            @if($midtransConfigured && $subscription->snap_token)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                    <button type="button" id="tbx-pay-btn" class="tk-btn px-6 h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm cursor-pointer">
                                        Bayar via {{ $subscription->paymentMethodLabel() }}
                                    </button>
                                    <form action="{{ route('tanibox.sync_payment', $subscription->subscription_code) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-4 h-11 rounded-xl border border-[#171A18]/15 bg-white hover:border-[#171A18]/35 text-xs font-bold text-[#171A18] cursor-pointer">
                                            Cek Status
                                        </button>
                                    </form>
                                    <form action="{{ route('tanibox.cancel_unpaid', $subscription->subscription_code) }}" method="POST" onsubmit="return confirm('Batalkan tagihan langganan TaniBox ini?');">
                                        @csrf
                                        <button type="submit" class="px-4 h-11 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            Batalkan
                                        </button>
                                    </form>
                                </div>
                            @elseif($midtransConfigured)
                                <div class="mt-4 space-y-3">
                                    <div class="text-xs font-semibold text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                        Token pembayaran sedang dimuat ulang. Klik tombol di bawah untuk melanjutkan.
                                    </div>
                                    <a href="{{ route('tanibox.payment', $subscription->subscription_code) }}" class="inline-flex items-center px-5 h-10 rounded-xl bg-[#1B6B42] text-white text-xs font-bold">
                                        Muat Ulang Token
                                    </a>
                                </div>
                            @elseif(! app()->isProduction() || config('app.demo_mode'))
                                <div class="mt-4 pt-4 border-t border-[#1B6B42]/15">
                                    <div class="text-xs text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5 mb-3">
                                        <strong>Mode Simulasi Demo:</strong> Aktifkan <code>MIDTRANS_CLIENT_KEY</code> &amp; <code>MIDTRANS_SERVER_KEY</code> untuk pembayaran Midtrans Snap nyata.
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <form action="{{ route('tanibox.simulate', $subscription->subscription_code) }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                                            @csrf
                                            <select name="payment_method" class="h-10 rounded-xl border border-[#171A18]/15 bg-white px-3 text-xs font-bold">
                                                @foreach($onlinePaymentMethods as $m)
                                                    <option value="{{ $m['code'] }}" @selected($subscription->payment_method === $m['code'])>{{ $m['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-5 h-10 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold cursor-pointer">
                                                Simulasikan Bayar Lunas
                                            </button>
                                        </form>
                                        <form action="{{ route('tanibox.cancel_unpaid', $subscription->subscription_code) }}" method="POST" onsubmit="return confirm('Batalkan tagihan ini?');">
                                            @csrf
                                            <button type="submit" class="px-4 h-10 rounded-xl border border-rose-200 bg-white text-xs font-bold text-rose-700 cursor-pointer">
                                                Batalkan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <div class="mt-4 text-xs text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                    Gateway pembayaran belum dikonfigurasi pada server ini.
                                </div>
                            @endif
                        </div>
                    @elseif($subscription->isPaid())
                        <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 p-4 text-xs sm:text-sm text-[#135031]">
                            <div class="font-extrabold">Langganan TaniBox Aktif</div>
                            <p class="mt-1">
                                Periode berlaku: <strong>{{ $subscription->current_period_start?->format('d M Y') }} – {{ $subscription->current_period_end?->format('d M Y') }}</strong> ·
                                Sisa kuota: <strong>{{ $subscription->deliveries_remaining }}/{{ $subscription->deliveries_per_month }} pengiriman</strong>.
                            </p>
                        </div>
                    @endif

                    <div class="grid sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-[#F6F7F5] space-y-1">
                            <div class="font-bold text-[#58605B]">Penerima</div>
                            <div class="font-extrabold text-[#171A18] text-sm">{{ $subscription->customer_name }}</div>
                            <div class="text-[#58605B]">{{ $subscription->customer_phone }}</div>
                            <div class="text-[#171A18] pt-1 leading-relaxed">{{ $subscription->shipping_address }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-[#F6F7F5] space-y-1">
                            <div class="font-bold text-[#58605B]">Jadwal Rutin</div>
                            <div class="font-extrabold text-[#171A18] text-sm">{{ $subscription->delivery_day }}</div>
                            <div class="text-[#1B6B42] font-bold">{{ $subscription->delivery_slot }}</div>
                            <div class="text-[#58605B] pt-1">Gerai pengirim: {{ $subscription->store?->name }}</div>
                        </div>
                    </div>

                    @if($subscription->deliveries->isNotEmpty())
                        <div>
                            <h3 class="text-sm font-extrabold text-[#171A18] mb-2.5">Jadwal 4× Pengiriman Bulan Ini</h3>
                            <div class="divide-y divide-[#171A18]/8 border border-[#171A18]/10 rounded-xl overflow-hidden">
                                @foreach($subscription->deliveries as $del)
                                    <div class="px-4 py-3 flex items-center justify-between text-xs bg-white">
                                        <div>
                                            <span class="font-bold text-[#171A18]">Pengiriman ke-{{ $del->sequence_number }}</span>
                                            <span class="text-[#58605B] ml-2">{{ $del->scheduled_date->translatedFormat('l, d M Y') }}</span>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full font-bold {{ $del->status === 'delivered' ? 'bg-[#EFF8F3] text-[#135031]' : 'bg-[#F6F7F5] text-[#58605B]' }}">
                                            {{ $del->statusLabel() }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-[#171A18]/8 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <a href="{{ route('account.subscriptions') }}" class="font-bold text-[#1B6B42] hover:underline">
                            Kelola Semua Langganan
                        </a>
                        <a href="{{ route('tanibox.index') }}" class="font-semibold text-[#58605B] hover:text-[#171A18]">
                            Lihat Paket Lainnya
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if($midtransConfigured && $subscription->snap_token && $subscription->payment_status === 'unpaid')
        <script>
            document.getElementById('tbx-pay-btn')?.addEventListener('click', function () {
                window.openMidtransSnap(@json($subscription->snap_token), @json(route('tanibox.sync_payment', $subscription->subscription_code)));
            });
        </script>
    @endif
@endpush
