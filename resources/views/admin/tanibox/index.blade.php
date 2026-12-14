@extends('layouts.admin')

@section('title', 'Manajemen Langganan TaniBox — TaniKita OMS')
@section('page_title', 'Langganan Bulanan TaniBox')
@section('page_subtitle', 'Pantau pembayaran prepaid bulanan dan kelola jadwal 4× pengiriman mingguan pelanggan.')

@section('admin_content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Langganan Aktif</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-0.5">{{ $summary['active'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Menunggu Pembayaran</div>
            <div class="text-xl font-extrabold text-amber-600 mt-0.5">{{ $summary['awaiting_payment'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Dijeda</div>
            <div class="text-xl font-extrabold text-blue-700 mt-0.5">{{ $summary['paused'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Pendapatan TaniBox Lunas</div>
            <div class="text-xl font-extrabold text-slate-900 mt-0.5 tabular-nums">Rp {{ number_format($summary['monthly_revenue'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="flex flex-wrap gap-1.5 text-xs font-bold">
        @foreach(['all' => 'Semua', 'active' => 'Aktif', 'awaiting_payment' => 'Menunggu Bayar', 'paused' => 'Dijeda', 'expired' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $lbl)
            <a href="{{ route('admin.tanibox.index', ['status' => $k]) }}" class="px-3 py-1.5 rounded-lg border {{ $statusFilter === $k ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-200 text-slate-700' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse($subscriptions as $sub)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-extrabold text-sm text-slate-900">{{ $sub->plan_name }}</span>
                            <span class="font-mono text-[11px] text-slate-500">{{ $sub->subscription_code ?: '#'.$sub->id }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $sub->isPaid() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                                {{ $sub->paymentStatusLabel() }}
                            </span>
                        </div>
                        <div class="text-slate-600 mt-1">
                            <strong>{{ $sub->customer_name }}</strong> ({{ $sub->customer_phone }}) · {{ $sub->store?->name }}
                        </div>
                        <div class="text-slate-500 mt-0.5">{{ $sub->delivery_day }} ({{ $sub->delivery_slot }}) · {{ $sub->shipping_address }}</div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="text-right mr-2">
                            <div class="font-extrabold text-emerald-700 tabular-nums">Rp {{ number_format($sub->monthlyPrice(), 0, ',', '.') }}/bln</div>
                            <div class="text-[11px] text-slate-500">Sisa {{ $sub->deliveries_remaining }}/{{ $sub->deliveries_per_month }} kirim</div>
                        </div>
                        <form action="{{ route('admin.tanibox.status', $sub) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1.5 text-[11px] font-bold">
                                @foreach(['awaiting_payment' => 'Menunggu Bayar', 'active' => 'Aktif', 'paused' => 'Dijeda', 'expired' => 'Periode Selesai', 'cancelled' => 'Dibatalkan'] as $sk => $sl)
                                    <option value="{{ $sk }}" @selected($sub->status === $sk)>{{ $sl }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white font-bold cursor-pointer">Ubah</button>
                        </form>
                    </div>
                </div>

                @if($sub->deliveries->isNotEmpty())
                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-3 border-t border-slate-100">
                        @foreach($sub->deliveries as $del)
                            <form action="{{ route('admin.tanibox.deliveries.update', $del) }}" method="POST" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                                @csrf
                                @method('PATCH')
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-slate-900">Kirim #{{ $del->sequence_number }}</span>
                                    <span class="text-[10px] font-semibold text-slate-500">{{ $del->scheduled_date->format('d M Y') }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <select name="status" class="flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold">
                                        @foreach(['scheduled' => 'Terjadwal', 'preparing' => 'Disiapkan', 'out_for_delivery' => 'Diantar', 'delivered' => 'Terkirim', 'skipped' => 'Dilewati'] as $dk => $dl)
                                            <option value="{{ $dk }}" @selected($del->status === $dk)>{{ $dl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-700 text-white text-[10px] font-bold cursor-pointer">OK</button>
                                </div>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-500">
                Belum ada langganan TaniBox untuk filter ini.
            </div>
        @endforelse
    </div>

    <div>{{ $subscriptions->links() }}</div>
@endsection
