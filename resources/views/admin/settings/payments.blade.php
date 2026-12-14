@extends('layouts.admin')

@section('title', 'Midtrans & Webhook — TaniKita OMS')
@section('page_title', 'Integrasi Pembayaran Midtrans & Webhook')
@section('page_subtitle', 'Monitor status kredensial Midtrans Snap untuk pesanan Retail, B2B Prepaid, dan TaniBox Bulanan.')

@section('admin_content')
    <div class="grid lg:grid-cols-12 gap-5" x-data>
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
            <h2 class="text-sm font-extrabold text-slate-900">Status Koneksi Gateway</h2>
            <dl class="divide-y divide-slate-100">
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Status Konfigurasi</dt>
                    <dd class="font-extrabold {{ $midtransInfo['configured'] ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $midtransInfo['configured'] ? 'Aktif (Midtrans Snap)' : 'Mode Simulasi Lokal' }}
                    </dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Lingkungan</dt>
                    <dd class="font-bold">{{ $midtransInfo['is_production'] ? 'Production' : 'Sandbox' }}</dd>
                </div>
                <div class="py-2.5 flex justify-between">
                    <dt class="text-slate-500">Client Key</dt>
                    <dd class="font-mono">{{ $midtransInfo['client_key_preview'] }}</dd>
                </div>
            </dl>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Endpoint Webhook (Order `TK-` &amp; TaniBox `TBX-`)</label>
                <div class="flex gap-2">
                    <input type="text" readonly value="{{ $midtransInfo['webhook_url'] }}" class="flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-mono text-[11px]">
                    <button type="button" @click="navigator.clipboard?.writeText(@js($midtransInfo['webhook_url'])); $store.toast.show('URL Webhook disalin')" class="px-3 py-2 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Salin</button>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5 text-xs">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Distribusi Kanal Pembayaran</h2>
            <div class="divide-y divide-slate-100">
                @forelse($paymentMethodBreakdown as $row)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-900">{{ \App\Services\MidtransService::paymentMethodLabel($row->payment_method) }}</div>
                            <div class="text-[11px] text-slate-500">{{ $row->total_orders }} transaksi</div>
                        </div>
                        <div class="font-extrabold text-emerald-700 tabular-nums">Rp {{ number_format((int) $row->paid_total, 0, ',', '.') }}</div>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-500">Belum ada transaksi tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
