@extends('layouts.admin')

@section('title', 'Langganan TaniBox — TaniKita OMS')
@section('page_title', 'Langganan Bulanan TaniBox')
@section('page_subtitle', 'Pantau pendapatan berulang (prepaid) dan eksekusi jadwal 4× pengiriman mingguan pelanggan.')

@section('admin_content')
    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-admin.stat-card label="Langganan Aktif" :value="$summary['active']" subtext="Siklus kirim berjalan" icon="lucide-package-check" tone="brand" />
        <x-admin.stat-card label="Menunggu Bayar" :value="$summary['awaiting_payment']" subtext="Belum lunas prepaid" icon="lucide-clock" :tone="$summary['awaiting_payment'] > 0 ? 'warn' : 'neutral'" />
        <x-admin.stat-card label="Dijeda Sementara" :value="$summary['paused']" subtext="Pengiriman ditunda" icon="lucide-pause-circle" tone="info" />
        <x-admin.stat-card label="Pendapatan TaniBox Lunas" :value="'Rp '.number_format($summary['monthly_revenue'], 0, ',', '.')" subtext="Total paket prepaid terbayar" icon="lucide-wallet" />
    </div>

    {{-- Status Tabs --}}
    <div class="oms-surface p-2 flex items-center gap-1 overflow-x-auto no-scrollbar">
        @foreach(['all' => 'Semua', 'active' => 'Aktif', 'awaiting_payment' => 'Menunggu Bayar', 'paused' => 'Dijeda', 'expired' => 'Periode Selesai', 'cancelled' => 'Dibatalkan'] as $k => $lbl)
            <a href="{{ route('admin.tanibox.index', ['status' => $k]) }}" class="oms-tab {{ $statusFilter === $k ? 'is-active' : '' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    {{-- Subscriptions List --}}
    <div class="space-y-4">
        @forelse($subscriptions as $sub)
            @php
                $completedDeliveries = $sub->deliveries->where('status', 'delivered')->count();
                $totalDeliveries = max(1, (int) $sub->deliveries_per_month);
                $subTone = match ($sub->status) {
                    'active' => 'success',
                    'awaiting_payment', 'pending' => 'warn',
                    'paused' => 'info',
                    'cancelled' => 'danger',
                    default => 'neutral',
                };
            @endphp
            <article class="oms-surface p-5 space-y-4 text-[13px]">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[15px] font-semibold text-[#141816]">{{ $sub->plan_name }}</h2>
                            <span class="font-mono text-[12px] text-[#58605b]">{{ $sub->subscription_code ?: '#'.$sub->id }}</span>
                            <x-admin.status-dot :tone="$subTone" :label="$sub->statusLabel()" />
                            <x-admin.status-dot :tone="$sub->isPaid() ? 'success' : 'warn'" :label="$sub->paymentStatusLabel()" />
                        </div>
                        <div class="text-[#2d3530]">
                            <span class="font-semibold">{{ $sub->customer_name }}</span> ({{ $sub->customer_phone }}) · {{ $sub->store?->name }}
                        </div>
                        <div class="text-[12px] text-[#58605b]">
                            Jadwal rutin: <strong class="text-[#141816]">{{ $sub->delivery_day }}</strong> ({{ $sub->delivery_slot }}) · {{ $sub->shipping_address }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="text-right tabular-nums">
                            <div class="text-[14px] font-semibold text-[#135031]">Rp {{ number_format($sub->monthlyPrice(), 0, ',', '.') }}/bln</div>
                            <div class="text-[11.5px] text-[#58605b]">Terkirim {{ $completedDeliveries }}/{{ $totalDeliveries }} · Sisa {{ $sub->deliveries_remaining }}</div>
                        </div>
                        <form action="{{ route('admin.tanibox.status', $sub) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="status" aria-label="Ubah status langganan" class="oms-input h-9 px-2.5 text-[12px] font-medium">
                                @foreach(['awaiting_payment' => 'Menunggu Bayar', 'active' => 'Aktif', 'paused' => 'Dijeda', 'expired' => 'Periode Selesai', 'cancelled' => 'Dibatalkan'] as $sk => $sl)
                                    <option value="{{ $sk }}" @selected($sub->status === $sk)>{{ $sl }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="oms-btn-secondary h-9 px-3 text-[12px]">Simpan</button>
                        </form>
                    </div>
                </div>

                @if($sub->deliveries->isNotEmpty())
                    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3 pt-4 border-t border-black/8">
                        @foreach($sub->deliveries as $del)
                            @php
                                $delTone = match ($del->status) {
                                    'delivered' => 'success',
                                    'out_for_delivery', 'preparing' => 'info',
                                    'skipped' => 'neutral',
                                    default => 'warn',
                                };
                                $nextDel = match ($del->status) {
                                    'scheduled' => ['status' => 'preparing', 'label' => 'Siapkan'],
                                    'preparing' => ['status' => 'out_for_delivery', 'label' => 'Kirim'],
                                    'out_for_delivery' => ['status' => 'delivered', 'label' => 'Terkirim'],
                                    default => null,
                                };
                            @endphp
                            <div class="rounded-xl border border-black/8 bg-[#f8f9f7] p-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[#141816] text-[12.5px]">Kirim #{{ $del->sequence_number }}</span>
                                    <span class="text-[11.5px] text-[#58605b] tabular-nums">{{ $del->scheduled_date->format('d M Y') }}</span>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <x-admin.status-dot :tone="$delTone" :label="$del->statusLabel()" />
                                    @if($nextDel && $sub->status === 'active')
                                        <form action="{{ route('admin.tanibox.deliveries.update', $del) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $nextDel['status'] }}">
                                            <button type="submit" class="oms-btn-primary h-7 px-2.5 text-[11.5px]">
                                                {{ $nextDel['label'] }}
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <form action="{{ route('admin.tanibox.deliveries.update', $del) }}" method="POST" class="flex items-center gap-1.5 pt-1 border-t border-black/6">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Status kirim #{{ $del->sequence_number }}" class="oms-input flex-1 h-7 px-2 text-[11.5px]">
                                        @foreach(['scheduled' => 'Terjadwal', 'preparing' => 'Disiapkan', 'out_for_delivery' => 'Diantar', 'delivered' => 'Terkirim', 'skipped' => 'Dilewati'] as $dk => $dl)
                                            <option value="{{ $dk }}" @selected($del->status === $dk)>{{ $dl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="oms-btn-secondary h-7 px-2 text-[11px]">OK</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="oms-surface">
                <x-admin.empty-state icon="lucide-package-check" title="Belum ada langganan TaniBox" description="Tidak ada data langganan yang cocok dengan status filter ini." />
            </div>
        @endforelse
    </div>

    <div>{{ $subscriptions->links() }}</div>
@endsection
