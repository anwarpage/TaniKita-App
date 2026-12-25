@extends('layouts.admin')

@section('title', 'Pesanan & Fulfillment — TaniKita OMS')
@section('page_title', 'Pesanan & Fulfillment')
@section('page_subtitle', 'Proses antrean pesanan Retail & Purchase Order B2B dalam satu klik berdasarkan tahapan operasional.')

@section('topbar_actions')
    <a
        href="{{ route('admin.orders.export', request()->query()) }}"
        class="oms-btn-secondary h-9 px-3 text-[12.5px]"
    >
        <x-lucide-download class="w-3.5 h-3.5 text-[#58605b]" />
        <span>Export CSV Filter</span>
    </a>
@endsection

@section('admin_content')
    @php
        $pageOrderIds = $orders->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $queueTabs = [
            ['key' => 'all', 'label' => 'Semua', 'count' => $summary['all']],
            ['key' => 'to_process', 'label' => 'Perlu Disiapkan', 'count' => $summary['to_process'], 'highlight' => $summary['to_process'] > 0],
            ['key' => 'in_transit', 'label' => 'Diantar / Siap Ambil', 'count' => $summary['in_transit']],
            ['key' => 'unpaid', 'label' => 'Menunggu Bayar', 'count' => $summary['unpaid']],
            ['key' => 'overdue', 'label' => 'Faktur Jatuh Tempo', 'count' => $summary['overdue'], 'danger' => $summary['overdue'] > 0],
            ['key' => 'completed', 'label' => 'Selesai', 'count' => $summary['completed']],
            ['key' => 'cancelled', 'label' => 'Dibatalkan', 'count' => $summary['cancelled']],
        ];
    @endphp

    <div
        x-data="{
            pageOrderIds: @js($pageOrderIds),
            selectedIds: [],
            manualOrder: null,
            get allSelected() {
                return this.pageOrderIds.length > 0 && this.pageOrderIds.every((id) => this.selectedIds.includes(id));
            },
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageOrderIds] : [];
            },
            toggleOne(id, checked) {
                if (checked) {
                    if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                } else {
                    this.selectedIds = this.selectedIds.filter((x) => x !== id);
                }
            },
            openManual(order) {
                this.manualOrder = { ...order };
            }
        }"
        class="space-y-4"
    >
        {{-- Queue Tabs Bar (Seller Center / Unicorn OMS Workflow) --}}
        <div class="oms-surface p-2 flex items-center gap-1 overflow-x-auto no-scrollbar" role="tablist" aria-label="Antrean status pesanan">
            @foreach($queueTabs as $tab)
                @php
                    $isActive = $queue === $tab['key'];
                    $tabParams = array_filter([
                        'queue' => $tab['key'] === 'all' ? null : $tab['key'],
                        'channel' => $channel !== 'all' ? $channel : null,
                        'store_id' => $storeId,
                        'fulfillment' => $fulfillment !== 'all' ? $fulfillment : null,
                        'q' => $search !== '' ? $search : null,
                    ]);
                @endphp
                <a
                    href="{{ route('admin.orders.index', $tabParams) }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    class="oms-tab {{ $isActive ? 'is-active' : '' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums leading-none {{ $isActive ? 'bg-white/20 text-white' : (! empty($tab['danger']) ? 'bg-[#fef0f0] text-[#a61d24]' : (! empty($tab['highlight']) ? 'bg-[#fef7e6] text-[#924c0a]' : 'bg-black/6 text-[#58605b]')) }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Unified Shared Filter Toolbar --}}
        <form action="{{ route('admin.orders.index') }}" method="GET" class="oms-surface p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 text-[12.5px]">
            @if($queue !== 'all')
                <input type="hidden" name="queue" value="{{ $queue }}">
            @endif
            <div class="lg:col-span-4 relative">
                <x-lucide-search class="w-4 h-4 text-[#6c7570] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nomor order, PO, kode ambil, nama, HP…"
                    class="oms-input w-full h-9 pl-9 pr-3"
                >
            </div>
            <select name="channel" aria-label="Filter channel" class="oms-input lg:col-span-2 h-9 px-2.5 font-medium">
                <option value="all" @selected($channel === 'all')>Semua Channel</option>
                <option value="retail" @selected($channel === 'retail')>Retail</option>
                <option value="b2b" @selected($channel === 'b2b')>B2B ({{ $summary['b2b_count'] }})</option>
            </select>
            <select name="store_id" aria-label="Filter cabang" class="oms-input lg:col-span-2 h-9 px-2.5 font-medium">
                <option value="">Semua Cabang</option>
                @foreach($stores as $st)
                    <option value="{{ $st->id }}" @selected($storeId === $st->id)>{{ $st->name }}</option>
                @endforeach
            </select>
            <select name="fulfillment" aria-label="Filter metode kirim" class="oms-input lg:col-span-2 h-9 px-2.5 font-medium">
                <option value="all" @selected($fulfillment === 'all')>Semua Pengiriman</option>
                <option value="delivery" @selected($fulfillment === 'delivery')>Delivery Kurir</option>
                <option value="pickup" @selected($fulfillment === 'pickup')>Pick Up Gerai</option>
            </select>
            <div class="lg:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="oms-btn-primary flex-1 h-9 px-3 text-[12.5px]">Terapkan</button>
                @if($search !== '' || $channel !== 'all' || $fulfillment !== 'all' || $orderStatus !== 'all' || $paymentStatus !== 'all' || $queue !== 'all')
                    <a href="{{ route('admin.orders.index') }}" class="oms-btn-secondary h-9 px-2.5 text-[12.5px]">Reset</a>
                @endif
            </div>
        </form>

        {{-- Bulk Action Bar --}}
        <div
            x-show="selectedIds.length > 0"
            x-cloak
            class="rounded-xl bg-[#141816] text-white px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]"
        >
            <div class="flex items-center gap-3">
                <span class="font-semibold tabular-nums"><span x-text="selectedIds.length"></span> pesanan dipilih</span>
                <button type="button" @click="selectedIds = []" class="text-white/70 hover:text-white underline cursor-pointer">Batal pilih</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('admin.orders.bulk_status') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="advance">
                    <template x-for="id in selectedIds" :key="`adv-${id}`">
                        <input type="hidden" name="order_ids[]" :value="id">
                    </template>
                    <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#1b6b42] hover:bg-[#22804f] text-white font-semibold cursor-pointer">
                        Proses ke Tahap Berikutnya
                    </button>
                </form>
                <form action="{{ route('admin.orders.bulk_status') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="completed">
                    <template x-for="id in selectedIds" :key="`cmp-${id}`">
                        <input type="hidden" name="order_ids[]" :value="id">
                    </template>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-white/15 hover:bg-white/25 text-white font-medium cursor-pointer">
                        Tandai Selesai
                    </button>
                </form>
            </div>
        </div>

        {{-- Orders Ledger Table --}}
        <div class="oms-surface overflow-hidden">
            <div class="oms-ledger-wrap">
                <table class="oms-ledger text-[13px]">
                    <caption class="sr-only">Daftar pesanan pelanggan dan PO B2B</caption>
                    <thead>
                        <tr>
                            <th class="w-10 pl-4 pr-2">
                                <input
                                    type="checkbox"
                                    aria-label="Pilih semua pesanan di halaman ini"
                                    :checked="allSelected"
                                    @change="toggleAll($event.target.checked)"
                                    class="w-4 h-4 rounded accent-[#135031] cursor-pointer"
                                >
                            </th>
                            <th class="oms-pin min-w-[200px]">Pesanan &amp; Pelanggan</th>
                            <th>Fulfillment &amp; Cabang</th>
                            <th>Pembayaran</th>
                            <th>Status Pesanan</th>
                            <th class="text-right">Total</th>
                            <th class="text-right pr-4">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $nextAction = $order->nextOperationalAction();
                                $orderTone = match ($order->order_status) {
                                    'completed' => 'success',
                                    'confirmed', 'pending' => 'warn',
                                    'preparing', 'ready_for_pickup', 'out_for_delivery' => 'info',
                                    'cancelled' => 'danger',
                                    default => 'neutral',
                                };
                                $payTone = match ($order->payment_status) {
                                    'paid' => 'success',
                                    'unpaid' => $order->isOverdueInvoice() ? 'danger' : 'warn',
                                    'expired', 'failed' => 'danger',
                                    default => 'neutral',
                                };
                                $manualPayload = [
                                    'id' => $order->id,
                                    'order_number' => $order->order_number,
                                    'customer_name' => $order->customer_name,
                                    'order_status' => $order->order_status,
                                    'payment_status' => $order->payment_status,
                                    'fulfillment_type' => $order->fulfillment_type,
                                    'payment_method' => $order->payment_method,
                                    'action_url' => route('admin.orders.status', $order),
                                    'sync_url' => route('admin.orders.sync_midtrans', $order),
                                    'can_sync' => ! in_array($order->payment_method, ['cod', 'b2b_invoice'], true),
                                ];
                            @endphp
                            <tr :class="selectedIds.includes({{ $order->id }}) ? 'is-selected' : ''">
                                <td class="pl-4 pr-2 align-middle">
                                    <input
                                        type="checkbox"
                                        aria-label="Pilih {{ $order->order_number }}"
                                        :checked="selectedIds.includes({{ $order->id }})"
                                        @change="toggleOne({{ $order->id }}, $event.target.checked)"
                                        class="w-4 h-4 rounded accent-[#135031] cursor-pointer"
                                    >
                                </td>
                                <th scope="row" class="oms-pin">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-[#141816] hover:text-[#135031] tabular-nums">
                                            {{ $order->order_number }}
                                        </a>
                                        @if($order->isB2b())
                                            <span class="px-1.5 py-0.5 rounded bg-[#fef7e6] text-[#924c0a] text-[10.5px] font-semibold">B2B</span>
                                        @endif
                                    </div>
                                    <div class="text-[12.5px] font-medium text-[#2d3530] mt-0.5">{{ $order->customer_name }}</div>
                                    <div class="text-[11.5px] text-[#6c7570] tabular-nums mt-0.5">
                                        {{ $order->created_at->format('d M Y, H:i') }}
                                        @if($order->po_number)
                                            · <span class="font-mono text-[#424b46]">{{ $order->po_number }}</span>
                                        @endif
                                    </div>
                                </th>
                                <td>
                                    <div class="font-medium text-[#141816]">{{ $order->courierLabel() }}</div>
                                    <div class="text-[12px] text-[#58605b]">{{ $order->store?->name }}</div>
                                    <div class="text-[11.5px] text-[#6c7570] mt-0.5">
                                        {{ $order->delivery_slot }}
                                        @if($order->pickup_code)
                                            · <span class="font-mono font-semibold text-[#135031]">{{ $order->pickup_code }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <x-admin.status-dot :tone="$payTone" :label="$order->paymentStatusLabel()" />
                                    <div class="text-[11.5px] text-[#58605b] mt-1">{{ $order->paymentMethodLabel() }}</div>
                                    @if($order->payment_due_at && $order->payment_status !== 'paid')
                                        <div class="text-[11px] font-semibold mt-0.5 {{ $order->isOverdueInvoice() ? 'text-[#a61d24]' : 'text-[#924c0a]' }}">
                                            {{ $order->isOverdueInvoice() ? 'Jatuh tempo' : 'Tempo' }}: {{ $order->payment_due_at->format('d M Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <x-admin.status-dot :tone="$orderTone" :label="$order->orderStatusLabel()" />
                                </td>
                                <td class="text-right whitespace-nowrap tabular-nums">
                                    <div class="font-semibold text-[#141816]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                    <div class="text-[11.5px] text-[#6c7570]">{{ $order->items_count }} SKU</div>
                                </td>
                                <td class="text-right pr-4 whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($nextAction)
                                            <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="order_status" value="{{ $nextAction['order_status'] }}">
                                                @if($nextAction['payment_status'])
                                                    <input type="hidden" name="payment_status" value="{{ $nextAction['payment_status'] }}">
                                                @endif
                                                <button type="submit" class="oms-btn-primary h-8 px-3 text-[12px]">
                                                    {{ $nextAction['label'] }}
                                                </button>
                                            </form>
                                        @endif
                                        <button
                                            type="button"
                                            @click='openManual(@json($manualPayload))'
                                            title="Ubah status manual"
                                            class="oms-btn-secondary h-8 px-2.5 text-[12px]"
                                        >
                                            Atur
                                        </button>
                                        <a
                                            href="{{ route('orders.invoice', $order->order_number) }}"
                                            target="_blank"
                                            title="Buka nota / invoice"
                                            aria-label="Nota {{ $order->order_number }}"
                                            class="oms-btn-secondary h-8 w-8 p-0"
                                        >
                                            <x-lucide-file-text class="w-3.5 h-3.5 text-[#58605b]" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-admin.empty-state
                                        icon="lucide-shopping-bag"
                                        title="Tidak ada pesanan pada filter ini"
                                        description="Coba ubah tab antrean atau reset kata kunci pencarian Anda."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Reconciled Scope Footer + Pagination --}}
            <div class="px-4 py-3 border-t border-black/8 bg-[#f8f9f7] flex flex-wrap items-center justify-between gap-3 text-[12px] text-[#58605b] tabular-nums">
                <div>
                    Menampilkan <strong class="text-[#141816]">{{ $orders->count() }}</strong> dari <strong class="text-[#141816]">{{ $orders->total() }}</strong> pesanan
                    · Total nilai filter: <strong class="text-[#135031]">Rp {{ number_format($summary['filtered_total_amount'], 0, ',', '.') }}</strong>
                </div>
                <div>{{ $orders->links() }}</div>
            </div>
        </div>

        {{-- Manual Status Override Modal --}}
        <div x-show="manualOrder !== null" x-cloak role="dialog" aria-modal="true" aria-label="Atur status pesanan manual" class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="manualOrder = null" class="bg-white rounded-2xl border border-black/10 max-w-md w-full p-5 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="oms-title text-[16px]" x-text="`Atur Status ${manualOrder?.order_number || ''}`"></h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5" x-text="manualOrder?.customer_name"></p>
                    </div>
                    <button type="button" @click="manualOrder = null" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                <template x-if="manualOrder">
                    <div class="space-y-3">
                        <form :action="manualOrder.action_url" method="POST" class="space-y-3 text-[13px]">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Status Pesanan</label>
                                <select name="order_status" x-model="manualOrder.order_status" class="oms-input w-full h-9 px-3 font-medium">
                                    <option value="pending">Menunggu Bayar</option>
                                    <option value="confirmed">Dikonfirmasi</option>
                                    <option value="preparing">Sedang Disiapkan</option>
                                    <option value="ready_for_pickup" :disabled="manualOrder.fulfillment_type !== 'pickup'">Siap Diambil di Gerai</option>
                                    <option value="out_for_delivery" :disabled="manualOrder.fulfillment_type !== 'delivery'">Sedang Diantar Kurir</option>
                                    <option value="completed">Selesai</option>
                                    <option value="cancelled">Dibatalkan (Kembalikan Stok)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Status Pembayaran</label>
                                <select name="payment_status" x-model="manualOrder.payment_status" class="oms-input w-full h-9 px-3 font-medium">
                                    <option value="unpaid">Belum Bayar / Faktur</option>
                                    <option value="paid">Lunas</option>
                                    <option value="expired">Kedaluwarsa</option>
                                    <option value="failed">Gagal</option>
                                    <option value="refunded">Dikembalikan (Refund)</option>
                                </select>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-2">
                                <button type="button" @click="manualOrder = null" class="oms-btn-secondary h-9 px-3.5 text-[12.5px]">Batal</button>
                                <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">Simpan Perubahan</button>
                            </div>
                        </form>

                        <template x-if="manualOrder.can_sync">
                            <form :action="manualOrder.sync_url" method="POST" class="pt-3 border-t border-black/8">
                                @csrf
                                <button type="submit" class="oms-btn-secondary w-full h-9 text-[12.5px]">
                                    <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                                    <span>Sinkronkan Status dari Midtrans</span>
                                </button>
                            </form>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection
