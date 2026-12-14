@extends('layouts.admin')

@section('title', 'Manajemen Pesanan & Pembelian — TaniKita OMS')
@section('page_title', 'Manajemen Pesanan & Pembelian')
@section('page_subtitle', 'Kelola seluruh pesanan Retail & Purchase Order B2B lintas cabang secara real-time.')

@section('topbar_actions')
    <a href="{{ route('admin.orders.export') }}" class="px-3 h-9 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800">
        Export CSV
    </a>
@endsection

@section('admin_content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Total Pesanan</div>
            <div class="text-xl font-extrabold text-slate-900 mt-0.5">{{ $summary['all'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Perlu Disiapkan</div>
            <div class="text-xl font-extrabold text-amber-600 mt-0.5">{{ $summary['to_process'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Diantar / Siap Ambil</div>
            <div class="text-xl font-extrabold text-blue-700 mt-0.5">{{ $summary['in_transit'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Purchase Order B2B</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-0.5">{{ $summary['b2b_count'] }}</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form action="{{ route('admin.orders.index') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-2 md:grid-cols-6 gap-2.5 text-xs">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari order / PO / kode ambil / nama..." class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-emerald-600">
        <select name="channel" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
            <option value="all" @selected($channel === 'all')>Semua Channel</option>
            <option value="retail" @selected($channel === 'retail')>Retail</option>
            <option value="b2b" @selected($channel === 'b2b')>B2B (PO)</option>
        </select>
        <select name="store_id" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
            <option value="">Semua Cabang</option>
            @foreach($stores as $st)
                <option value="{{ $st->id }}" @selected($storeId === $st->id)>{{ $st->name }}</option>
            @endforeach
        </select>
        <select name="order_status" class="rounded-lg border border-slate-300 px-2.5 py-2 font-semibold">
            <option value="all">Semua Status</option>
            @foreach(['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap Diambil', 'out_for_delivery' => 'Diantar Kurir', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $lbl)
                <option value="{{ $k }}" @selected($orderStatus === $k)>{{ $lbl }}</option>
            @endforeach
        </select>
        <div class="flex gap-1.5">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 hover:bg-black text-white font-bold px-3 py-2 cursor-pointer">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg border border-slate-300 px-2.5 py-2 font-bold text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    {{-- Orders Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Order / Channel</th>
                        <th class="py-3 px-3">Pelanggan &amp; Cabang</th>
                        <th class="py-3 px-3">Fulfillment</th>
                        <th class="py-3 px-3">Pembayaran</th>
                        <th class="py-3 px-3">Kontrol Status</th>
                        <th class="py-3 px-4 text-right">Total &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 align-top">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-extrabold text-slate-900 hover:text-emerald-700">{{ $order->order_number }}</a>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold {{ $order->isB2b() ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">
                                        {{ strtoupper($order->order_channel) }}
                                    </span>
                                    @if($order->po_number)
                                        <span class="text-[10px] font-mono text-slate-600">{{ $order->po_number }}</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 mt-1">{{ $order->created_at->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3 px-3 align-top">
                                <div class="font-bold text-slate-900">{{ $order->customer_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $order->customer_phone }}</div>
                                <div class="text-[11px] font-semibold text-emerald-700 mt-0.5">{{ $order->store?->name }}</div>
                            </td>
                            <td class="py-3 px-3 align-top">
                                <div class="font-bold text-slate-800">{{ $order->isPickup() ? 'Pick Up Gerai' : 'Delivery' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $order->delivery_slot }}</div>
                                @if($order->pickup_code)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[10px] font-extrabold">Kode: {{ $order->pickup_code }}</span>
                                @elseif($order->deliveryZone)
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $order->deliveryZone->name }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3 align-top">
                                <div class="font-semibold text-slate-800">{{ $order->paymentMethodLabel() }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                                    {{ $order->paymentStatusLabel() }}
                                </span>
                                @if($order->payment_due_at && $order->payment_status !== 'paid')
                                    <div class="text-[10px] text-rose-700 font-semibold mt-0.5">Tempo: {{ $order->payment_due_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3 align-top">
                                <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="flex flex-col gap-1.5 max-w-[190px]">
                                    @csrf
                                    @method('PATCH')
                                    <select name="order_status" class="rounded-lg border border-slate-300 px-2 py-1 text-[11px] font-semibold bg-white">
                                        @foreach(['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap Diambil', 'out_for_delivery' => 'Diantar Kurir', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $stKey => $stLabel)
                                            <option value="{{ $stKey }}" @selected($order->order_status === $stKey)>{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                    <select name="payment_status" class="rounded-lg border border-slate-300 px-2 py-1 text-[11px] font-semibold bg-white">
                                        @foreach(['unpaid' => 'Belum Bayar / Faktur', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'refunded' => 'Refund'] as $pk => $pl)
                                            <option value="{{ $pk }}" @selected($order->payment_status === $pk)>{{ $pl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right align-top whitespace-nowrap">
                                <div class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $order->items_count }} SKU</div>
                                <div class="mt-2 flex flex-col items-end gap-1">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:underline">
                                        <span>Detail Order</span>
                                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                    </a>
                                    <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-600 hover:underline">
                                        <x-lucide-file-text class="w-3 h-3" />
                                        <span>Nota / Invoice</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500">Tidak ada pesanan yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $orders->links() }}
        </div>
    </div>
@endsection
