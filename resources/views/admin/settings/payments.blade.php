@extends('layouts.admin')

@section('title', 'Pembayaran & Webhook — TaniKita OMS')
@section('page_title', 'Integrasi Pembayaran Midtrans & Webhook')
@section('page_subtitle', 'Pantau kredensial Midtrans Snap, endpoint webhook SHA-512, dan kontribusi kanal pembayaran.')

@section('admin_content')
    <div class="grid lg:grid-cols-12 gap-5" x-data>
        <section class="lg:col-span-6 oms-surface p-5 space-y-4 text-[13px]">
            <div class="flex items-center justify-between">
                <h2 class="text-[14.5px] font-semibold text-[#141816]">Status Koneksi Gateway</h2>
                <x-admin.status-dot :tone="$midtransInfo['configured'] ? 'success' : 'warn'" :label="$midtransInfo['configured'] ? 'Midtrans Aktif' : 'Simulasi Lokal'" />
            </div>

            <dl class="divide-y divide-black/6 text-[12.5px]">
                <div class="py-2.5 flex justify-between">
                    <dt class="text-[#58605b]">Lingkungan</dt>
                    <dd class="font-semibold text-[#141816]">{{ $midtransInfo['is_production'] ? 'Production' : 'Sandbox' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-[#58605b]">Client Key</dt>
                    <dd class="font-mono text-[#141816]">{{ $midtransInfo['client_key_preview'] }}</dd>
                </div>
            </dl>

            <div class="pt-1">
                <label class="block text-[12px] font-semibold text-[#2d3530] mb-1.5">Endpoint Webhook (Order TK- &amp; TaniBox TBX-)</label>
                <div class="flex gap-2">
                    <input type="text" readonly value="{{ $midtransInfo['webhook_url'] }}" class="oms-input flex-1 h-9 px-3 bg-[#f8f9f7] font-mono text-[12px]">
                    <button type="button" @click="navigator.clipboard?.writeText(@js($midtransInfo['webhook_url'])); $store.toast.show('URL Webhook disalin')" class="oms-btn-primary h-9 px-3.5 text-[12.5px]">Salin</button>
                </div>
            </div>
        </section>

        <section class="lg:col-span-6 oms-surface p-5 text-[13px]">
            <h2 class="text-[14.5px] font-semibold text-[#141816] mb-3">Distribusi Kanal Pembayaran</h2>
            @php
                $grandPaid = max(1, (int) $paymentMethodBreakdown->sum('paid_total'));
            @endphp
            <div class="divide-y divide-black/6">
                @forelse($paymentMethodBreakdown as $row)
                    @php $sharePct = round(((int) $row->paid_total / $grandPaid) * 100, 1); @endphp
                    <div class="py-3 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-[#141816]">{{ \App\Services\MidtransService::paymentMethodLabel($row->payment_method) }}</div>
                                <div class="text-[11.5px] text-[#58605b] tabular-nums">{{ $row->total_orders }} transaksi · {{ $sharePct }}% omzet</div>
                            </div>
                            <div class="font-semibold text-[#135031] tabular-nums">Rp {{ number_format((int) $row->paid_total, 0, ',', '.') }}</div>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-[#eff1ee] overflow-hidden">
                            <div class="h-full bg-[#135031]" style="width: {{ $sharePct }}%"></div>
                        </div>
                    </div>
                @empty
                    <x-admin.empty-state icon="lucide-credit-card" title="Belum ada transaksi tercatat" description="Statistik kanal pembayaran akan muncul setelah transaksi masuk." />
                @endforelse
            </div>
        </section>
    </div>
@endsection
