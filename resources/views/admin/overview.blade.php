@extends('layouts.admin')

@section('title', 'Ringkasan Eksekutif — TaniKita OMS')
@section('page_title', 'Panel Admin TaniKita')
@section('page_subtitle', 'Ringkasan performa Retail, B2B HORECA, Langganan TaniBox, dan kesehatan stok cabang.')

@section('topbar_actions')
    <form action="{{ route('admin.dashboard') }}" method="GET" class="hidden md:block">
        <select name="store_id" onchange="this.form.submit()" class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800">
            <option value="">Semua Cabang</option>
            @foreach($stores as $st)
                <option value="{{ $st->id }}" @selected($selectedStoreId === $st->id)>{{ $st->name }}</option>
            @endforeach
        </select>
    </form>
    @if(auth()->user()->hasPermission('orders'))
        <a href="{{ route('admin.orders.export') }}" class="px-3 h-9 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800">
            Export CSV
        </a>
    @endif
@endsection

@section('admin_content')
    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-bold text-slate-500">Total GMV Lunas (All-Channel)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">Rp {{ number_format($stats['gmv_total'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-emerald-700 font-semibold mt-1">
                Hari ini: Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-bold text-slate-500">Pesanan Perlu Disiapkan</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1 tabular-nums">{{ $stats['orders_to_process'] }}</div>
            <div class="text-[11px] text-slate-500 mt-1">
                Diantar/Siap Ambil: <strong>{{ $stats['orders_in_delivery'] }}</strong> · Belum bayar: {{ $stats['orders_unpaid'] }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-bold text-slate-500">B2B &amp; TaniBox Aktif</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1 tabular-nums">{{ $stats['active_tanibox'] }} <span class="text-xs font-semibold text-slate-500">TaniBox</span></div>
            <div class="text-[11px] text-slate-500 mt-1">
                B2B Pending: <strong class="text-amber-700">{{ $stats['pending_b2b'] }}</strong> · RFQ Baru: <strong>{{ $stats['new_rfq'] }}</strong>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-bold text-slate-500">Peringatan Stok Menipis (&le;10)</div>
            <div class="text-2xl font-extrabold text-rose-600 mt-1 tabular-nums">{{ $stats['low_stock_count'] }} SKU</div>
            <div class="text-[11px] text-slate-500 mt-1">
                Total Produk: {{ $stats['products_count'] }} · Pelanggan: {{ $stats['customers_count'] }}
            </div>
        </div>
    </div>

    {{-- Channel Breakdown + 7-Day Revenue Chart --}}
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Tren Omzet Lunas 7 Hari Terakhir</h2>
                    <p class="text-[11px] text-slate-500">Berdasarkan tanggal pembayaran lunas (Retail + B2B)</p>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-2 items-end h-44 pt-4">
                @foreach($trend as $point)
                    @php
                        $pct = $maxTrend > 0 ? max(6, (int) round(($point['amount'] / $maxTrend) * 100)) : 6;
                    @endphp
                    <div class="flex flex-col items-center gap-1.5 h-full justify-end">
                        <div class="text-[10px] font-bold text-slate-600 tabular-nums">
                            {{ $point['amount'] > 0 ? number_format($point['amount'] / 1000, 0).'rb' : '0' }}
                        </div>
                        <div class="w-full max-w-[36px] rounded-t-lg {{ $point['amount'] > 0 ? 'bg-emerald-600' : 'bg-slate-200' }}" style="height: {{ $pct }}%"></div>
                        <div class="text-[10px] font-semibold text-slate-500">{{ $point['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900">Komposisi Pendapatan &amp; Cabang</h2>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                    <div class="text-[10px] font-bold text-slate-500">Retail</div>
                    <div class="text-xs font-extrabold text-slate-900 mt-0.5 tabular-nums">Rp {{ number_format($stats['retail_paid'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                    <div class="text-[10px] font-bold text-slate-500">B2B Lunas</div>
                    <div class="text-xs font-extrabold text-emerald-700 mt-0.5 tabular-nums">Rp {{ number_format($stats['b2b_paid'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                    <div class="text-[10px] font-bold text-slate-500">TaniBox</div>
                    <div class="text-xs font-extrabold text-blue-700 mt-0.5 tabular-nums">Rp {{ number_format($stats['tanibox_paid'], 0, ',', '.') }}</div>
                </div>
            </div>

            @if($stats['b2b_outstanding'] > 0)
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 flex items-center justify-between text-xs">
                    <span class="font-semibold text-amber-900">Piutang Faktur Tempo B2B (NET)</span>
                    <strong class="font-extrabold text-amber-900 tabular-nums">Rp {{ number_format($stats['b2b_outstanding'], 0, ',', '.') }}</strong>
                </div>
            @endif

            <div class="divide-y divide-slate-100 text-xs">
                @foreach($branchPerformance as $branch)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-900">{{ $branch->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $branch->orders_count }} pesanan</div>
                        </div>
                        <div class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format((int) $branch->paid_revenue, 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Priority Operational Queues --}}
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-900">Antrean Pesanan Aktif</h2>
                @if(auth()->user()->hasPermission('orders'))
                    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline">
                        <span>Kelola semua</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($priorityOrders as $order)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-slate-900">{{ $order->order_number }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold {{ $order->isB2b() ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">
                                    {{ strtoupper($order->order_channel) }}
                                </span>
                                @if($order->pickup_code)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">{{ $order->pickup_code }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                {{ $order->customer_name }} · {{ $order->store?->name }} · {{ $order->delivery_slot }}
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                                <span>{{ $order->orderStatusLabel() }}</span>
                                <x-lucide-arrow-right class="w-3 h-3" />
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-slate-500">Semua pesanan aktif sudah diproses.</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-900">SKU Perlu Restock Segera</h2>
                @if(auth()->user()->hasPermission('inventory'))
                    <a href="{{ route('admin.inventory.index', ['stock_filter' => 'low']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline">
                        <span>Buka stok</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($lowStockItems as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">{{ $row->product?->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $row->store?->name }} · {{ $row->product?->sku }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $row->stock <= 0 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                            Sisa {{ $row->stock }}
                        </span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-emerald-700 font-semibold">Seluruh stok cabang dalam kondisi aman (&gt;10 unit).</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
