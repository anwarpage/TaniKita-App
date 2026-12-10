@extends('layouts.admin')

@section('title', 'Dashboard Admin — TaniKita')

@section('body')
    <div
        class="min-h-screen flex bg-gray-100 text-gray-900"
        x-data="{
            tab: '{{ $activeSection }}',
            sidebarOpen: false,
            addProductModal: false,
            editProductModal: false,
            editingProduct: { id: null, category_id: '', name: '', unit: '', price: 0, origin: '', short_description: '', is_private_label: false, is_active: true },
            orderDetailModal: false,
            activeOrder: null,
            orderSearch: '',
            orderPaymentFilter: 'all',
            orderStatusFilter: 'all',
            orderStoreFilter: 'all',
            productQuery: '',
            async saveOrder(orderId, orderStatus, paymentStatus) {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch(`/admin/orders/${orderId}/status`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ order_status: orderStatus, payment_status: paymentStatus })
                });
                const data = await res.json();
                Alpine.store('toast').show(data.message || (data.ok ? 'Tersimpan' : 'Gagal menyimpan'));
                if (data.ok) {
                    setTimeout(() => window.location.reload(), 450);
                }
            },
            async syncMidtrans(orderId) {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch(`/admin/orders/${orderId}/sync-midtrans`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                });
                const data = await res.json();
                Alpine.store('toast').show(data.message || 'Sinkronisasi selesai');
                if (data.ok) {
                    setTimeout(() => window.location.reload(), 500);
                }
            },
            async saveProductRow(productId, storeId, price, stock, isFlash, flashPrice) {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch(`/admin/products/${productId}/stock`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({
                        store_id: storeId,
                        price: Number(price),
                        stock: Number(stock),
                        is_flash_sale: Boolean(isFlash),
                        flash_sale_price: flashPrice ? Number(flashPrice) : null
                    })
                });
                const data = await res.json();
                Alpine.store('toast').show(data.message || (data.ok ? 'Tersimpan' : 'Gagal menyimpan'));
            },
            openEditProduct(p) {
                this.editingProduct = { ...p };
                this.editProductModal = true;
            },
            openOrderDetail(o) {
                this.activeOrder = o;
                this.orderDetailModal = true;
            },
            copyText(text) {
                navigator.clipboard?.writeText(text);
                Alpine.store('toast').show('Disalin ke clipboard');
            }
        }"
    >
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

        {{-- Sidebar Sederhana & Jelas --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:static inset-y-0 left-0 z-50 w-60 bg-white border-r border-gray-200 flex flex-col transition-transform duration-200 shrink-0"
        >
            <div class="h-14 px-4 flex items-center justify-between border-b border-gray-200">
                <a href="{{ route('admin.dashboard') }}" class="font-extrabold text-sm text-gray-900">
                    TaniKita <span class="text-emerald-700">Admin</span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-gray-500 text-xl">&times;</button>
            </div>

            <nav class="flex-1 p-3 space-y-1 text-xs font-semibold">
                @php
                    $navItems = [
                        ['key' => 'overview', 'label' => 'Ringkasan', 'badge' => null],
                        ['key' => 'orders', 'label' => 'Pesanan & Pengantaran', 'badge' => $stats['orders_to_process'] ?: null],
                        ['key' => 'inventory', 'label' => 'Produk & Stok', 'badge' => $stats['products_count']],
                        ['key' => 'categories', 'label' => 'Kategori Produk', 'badge' => $categories->count()],
                        ['key' => 'stores', 'label' => 'Cabang / Gerai', 'badge' => $stores->count()],
                        ['key' => 'users', 'label' => 'Pelanggan & Akun', 'badge' => $users->count()],
                        ['key' => 'subscriptions', 'label' => 'Langganan Kotak Panen', 'badge' => $stats['active_subscriptions']],
                        ['key' => 'midtrans', 'label' => 'Midtrans & Webhook', 'badge' => null],
                    ];
                @endphp

                @foreach($navItems as $item)
                    <button
                        type="button"
                        @click="tab = '{{ $item['key'] }}'; sidebarOpen = false"
                        :class="tab === '{{ $item['key'] }}' ? 'bg-emerald-700 text-white font-bold' : 'text-gray-700 hover:bg-gray-100'"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg transition cursor-pointer text-left"
                    >
                        <span>{{ $item['label'] }}</span>
                        @if($item['badge'] !== null)
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold" :class="tab === '{{ $item['key'] }}' ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700'">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </nav>

            <div class="p-3 border-t border-gray-200 space-y-1 text-xs">
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 font-semibold">← Lihat Toko</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-rose-700 hover:bg-rose-50 font-semibold cursor-pointer">Keluar</button>
                </form>
            </div>
        </aside>

        {{-- Main Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-14 bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden px-2.5 py-1.5 rounded border border-gray-300 text-xs font-bold">Menu</button>
                    <h1 class="text-sm sm:text-base font-extrabold text-gray-900">Panel Admin TaniKita</h1>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="addProductModal = true" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">
                        + Tambah Produk
                    </button>
                    <a href="{{ route('admin.orders.export') }}" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-800 text-xs font-bold">
                        Export CSV
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-5">
                @if(session('success'))
                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs font-bold text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs font-bold text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-2.5 text-xs text-rose-800">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- TAB 1: RINGKASAN --}}
                <div x-show="tab === 'overview'" class="space-y-5">
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Omzet Lunas</div>
                            <div class="text-lg font-extrabold text-gray-900 mt-1">Rp {{ number_format($stats['revenue_paid'], 0, ',', '.') }}</div>
                            <div class="text-[10px] text-emerald-700 mt-0.5">Hari ini: Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Total Pesanan</div>
                            <div class="text-lg font-extrabold text-gray-900 mt-1">{{ $stats['orders_total'] }}</div>
                            <div class="text-[10px] text-gray-500 mt-0.5">Hari ini: {{ $stats['orders_today'] }}</div>
                        </div>
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Perlu Disiapkan</div>
                            <div class="text-lg font-extrabold text-amber-600 mt-1">{{ $stats['orders_to_process'] }}</div>
                            <div class="text-[10px] text-gray-500 mt-0.5">Belum bayar: {{ $stats['orders_unpaid'] }}</div>
                        </div>
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Diantar / Siap Ambil</div>
                            <div class="text-lg font-extrabold text-blue-700 mt-1">{{ $stats['orders_in_delivery'] }}</div>
                            <div class="text-[10px] text-emerald-700 mt-0.5">Selesai: {{ $stats['orders_completed'] }}</div>
                        </div>
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Stok Menipis (&le;10)</div>
                            <div class="text-lg font-extrabold text-rose-600 mt-1">{{ $stats['low_stock_count'] }} SKU</div>
                            <div class="text-[10px] text-gray-500 mt-0.5">Flash sale: {{ $stats['flash_sale_count'] }} SKU</div>
                        </div>
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <div class="text-[11px] font-semibold text-gray-500">Pelanggan</div>
                            <div class="text-lg font-extrabold text-gray-900 mt-1">{{ $stats['customers_count'] }}</div>
                            <div class="text-[10px] text-emerald-700 mt-0.5">Langganan: {{ $stats['active_subscriptions'] }}</div>
                        </div>
                    </div>

                    <div class="grid lg:grid-cols-2 gap-4">
                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <h2 class="text-sm font-extrabold text-gray-900 mb-3">Performa per Cabang</h2>
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="text-left text-gray-500 border-b border-gray-200">
                                        <th class="py-2">Cabang</th>
                                        <th class="py-2 text-right">Pesanan</th>
                                        <th class="py-2 text-right">Omzet Lunas</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($branchRevenue as $br)
                                        <tr>
                                            <td class="py-2 font-semibold text-gray-900">{{ $br->name }}</td>
                                            <td class="py-2 text-right">{{ $br->orders_count }}</td>
                                            <td class="py-2 text-right font-bold">Rp {{ number_format((int) $br->paid_revenue, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="bg-white rounded-xl border border-gray-200 p-4">
                            <h2 class="text-sm font-extrabold text-gray-900 mb-3">Ringkasan Metode Pembayaran</h2>
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="text-left text-gray-500 border-b border-gray-200">
                                        <th class="py-2">Metode</th>
                                        <th class="py-2 text-right">Transaksi</th>
                                        <th class="py-2 text-right">Nominal Lunas</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($paymentMethodBreakdown as $pm)
                                        <tr>
                                            <td class="py-2 font-semibold text-gray-900">{{ \App\Services\MidtransService::paymentMethodLabel($pm->payment_method) }}</td>
                                            <td class="py-2 text-right">{{ $pm->total_orders }}</td>
                                            <td class="py-2 text-right font-bold">Rp {{ number_format((int) $pm->paid_total, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="py-3 text-center text-gray-500">Belum ada data transaksi.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: PESANAN & PENGANTARAN --}}
                <div x-show="tab === 'orders' || tab === 'overview'" class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-extrabold text-gray-900">Manajemen Pesanan, Pembayaran &amp; Pengantaran</h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <input type="search" x-model="orderSearch" placeholder="Cari order / nama / HP..." class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs outline-none focus:border-emerald-600">
                            <select x-model="orderStoreFilter" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="all">Semua Cabang</option>
                                @foreach($stores as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                            <select x-model="orderPaymentFilter" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="all">Semua Bayar</option>
                                <option value="unpaid">Belum Bayar</option>
                                <option value="paid">Lunas</option>
                                <option value="expired">Kedaluwarsa</option>
                                <option value="failed">Gagal</option>
                            </select>
                            <select x-model="orderStatusFilter" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white">
                                <option value="all">Semua Status</option>
                                <option value="pending">Menunggu Bayar</option>
                                <option value="confirmed">Dikonfirmasi</option>
                                <option value="preparing">Disiapkan</option>
                                <option value="out_for_delivery">Diantar Kurir</option>
                                <option value="ready_for_pickup">Siap Diambil</option>
                                <option value="completed">Selesai</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-3 py-2.5">Pesanan</th>
                                    <th class="text-left px-3 py-2.5">Pelanggan &amp; Pengiriman</th>
                                    <th class="text-left px-3 py-2.5">Metode &amp; Total</th>
                                    <th class="text-left px-3 py-2.5">Status Bayar</th>
                                    <th class="text-left px-3 py-2.5">Status Pengantaran</th>
                                    <th class="text-right px-3 py-2.5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($orders as $order)
                                    @php
                                        $orderPayload = [
                                            'order_number' => $order->order_number,
                                            'created_at' => $order->created_at?->format('d M Y, H:i'),
                                            'store' => $order->store?->name,
                                            'customer_name' => $order->customer_name,
                                            'customer_phone' => $order->customer_phone,
                                            'customer_email' => $order->customer_email,
                                            'fulfillment_type' => $order->fulfillment_type,
                                            'delivery_slot' => $order->delivery_slot,
                                            'shipping_address' => $order->shipping_address,
                                            'notes' => $order->notes,
                                            'payment_method' => $order->paymentMethodLabel(),
                                            'payment_status' => $order->paymentStatusLabel(),
                                            'order_status' => $order->orderStatusLabel(),
                                            'midtrans_transaction_id' => $order->midtrans_transaction_id,
                                            'paid_at' => $order->paid_at?->format('d M Y, H:i'),
                                            'subtotal' => $order->subtotal,
                                            'delivery_fee' => $order->delivery_fee,
                                            'total_amount' => $order->total_amount,
                                            'items' => $order->items->map(fn ($i) => [
                                                'name' => $i->product_name,
                                                'unit' => $i->unit,
                                                'qty' => $i->quantity,
                                                'price' => $i->unit_price,
                                                'subtotal' => $i->subtotal,
                                            ])->values(),
                                        ];
                                    @endphp
                                    <tr
                                        x-data="{
                                            pStatus: '{{ $order->payment_status }}',
                                            oStatus: '{{ $order->order_status }}',
                                            haystack: @js(strtolower($order->order_number.' '.$order->customer_name.' '.$order->customer_phone))
                                        }"
                                        x-show="(orderPaymentFilter === 'all' || orderPaymentFilter === '{{ $order->payment_status }}')
                                            && (orderStatusFilter === 'all' || orderStatusFilter === '{{ $order->order_status }}')
                                            && (orderStoreFilter === 'all' || orderStoreFilter === '{{ $order->store_id }}')
                                            && (!orderSearch || haystack.includes(orderSearch.toLowerCase()))"
                                        class="hover:bg-gray-50"
                                    >
                                        <td class="px-3 py-2.5 align-top">
                                            <div class="font-bold text-gray-900">{{ $order->order_number }}</div>
                                            <div class="text-[11px] font-semibold text-emerald-700">{{ $order->displayInvoiceNumber() }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $order->created_at->format('d M H:i') }} · {{ $order->store?->name }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <div class="font-semibold text-gray-900">{{ $order->customer_name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $order->customer_phone }} · {{ $order->fulfillment_type === 'pickup' ? 'Ambil Toko' : 'Delivery' }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <div class="font-bold text-gray-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                            <div class="text-[11px] text-gray-600">{{ $order->paymentMethodLabel() }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <select x-model="pStatus" class="rounded border border-gray-300 px-2 py-1 text-xs bg-white">
                                                <option value="unpaid">Belum Bayar</option>
                                                <option value="paid">Lunas</option>
                                                <option value="expired">Kedaluwarsa</option>
                                                <option value="failed">Gagal</option>
                                                <option value="refunded">Refund</option>
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <select x-model="oStatus" class="rounded border border-gray-300 px-2 py-1 text-xs bg-white">
                                                <option value="pending">Menunggu Bayar</option>
                                                <option value="confirmed">Dikonfirmasi</option>
                                                <option value="preparing">Sedang Disiapkan</option>
                                                @if($order->fulfillment_type === 'pickup')
                                                    <option value="ready_for_pickup">Siap Diambil</option>
                                                @else
                                                    <option value="out_for_delivery">Diantar Kurir</option>
                                                @endif
                                                <option value="completed">Selesai</option>
                                                <option value="cancelled">Dibatalkan</option>
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5 align-top text-right whitespace-nowrap space-x-1">
                                            <button type="button" @click="saveOrder({{ $order->id }}, oStatus, pStatus)" class="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-800 text-white font-bold cursor-pointer">
                                                Simpan
                                            </button>
                                            @if($order->payment_method !== 'cod' && $order->payment_status !== 'paid')
                                                <button type="button" @click="syncMidtrans({{ $order->id }})" class="px-2 py-1 rounded border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 font-semibold cursor-pointer" title="Cek status langsung ke Midtrans">
                                                    Sync
                                                </button>
                                            @endif
                                            <button type="button" @click='openOrderDetail(@json($orderPayload))' class="px-2 py-1 rounded border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 font-semibold cursor-pointer">
                                                Detail
                                            </button>
                                            <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" rel="noopener" class="inline-block px-2 py-1 rounded border border-gray-300 bg-white hover:bg-gray-100 text-gray-700 font-semibold">
                                                Nota
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 3: PRODUK & STOK --}}
                <div x-show="tab === 'inventory'" x-cloak class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-gray-900">Manajemen Produk, Harga, Stok &amp; Flash Sale</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-1.5">
                                <input type="hidden" name="tab" value="inventory">
                                <span class="text-gray-500 font-semibold">Cabang:</span>
                                <select name="store_id" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}" @selected($st->id === $selectedStoreId)>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <input type="search" x-model="productQuery" placeholder="Cari produk..." class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs outline-none focus:border-emerald-600">
                            <button type="button" @click="addProductModal = true" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white font-bold cursor-pointer">+ Produk</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-3 py-2.5">Produk</th>
                                    <th class="text-left px-3 py-2.5">Harga (Rp)</th>
                                    <th class="text-left px-3 py-2.5">Stok Cabang</th>
                                    <th class="text-left px-3 py-2.5">Tebus Sore</th>
                                    <th class="text-left px-3 py-2.5">Status</th>
                                    <th class="text-right px-3 py-2.5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($products as $product)
                                    @php
                                        $stockRow = $product->storeStocks->first();
                                        $stockVal = $stockRow ? $stockRow->stock : 0;
                                        $productPayload = [
                                            'id' => $product->id,
                                            'category_id' => $product->category_id,
                                            'name' => $product->name,
                                            'unit' => $product->unit,
                                            'price' => $product->price,
                                            'origin' => $product->origin,
                                            'short_description' => $product->short_description,
                                            'is_private_label' => (bool) $product->is_private_label,
                                            'is_active' => (bool) $product->is_active,
                                        ];
                                    @endphp
                                    <tr
                                        x-data="{
                                            price: {{ $product->price }},
                                            stock: {{ $stockVal }},
                                            isFlash: {{ $product->is_flash_sale ? 'true' : 'false' }},
                                            flashPrice: {{ $product->flash_sale_price ?? 'null' }}
                                        }"
                                        x-show="!productQuery || '{{ strtolower(addslashes($product->name.' '.$product->sku)) }}'.includes(productQuery.toLowerCase())"
                                        class="hover:bg-gray-50"
                                    >
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-gray-900">{{ $product->name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $product->sku }} · {{ $product->category?->name }} · {{ $product->unit }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="number" x-model="price" min="500" step="500" class="w-24 rounded border border-gray-300 px-2 py-1 text-xs">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="number" x-model="stock" min="0" class="w-20 rounded border border-gray-300 px-2 py-1 text-xs">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-1.5">
                                                <input type="checkbox" x-model="isFlash" class="accent-emerald-600">
                                                <input type="number" x-model="flashPrice" x-show="isFlash" placeholder="Harga promo" class="w-24 rounded border border-gray-300 px-2 py-1 text-xs">
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $product->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' }}">
                                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                            <button type="button" @click="saveProductRow({{ $product->id }}, {{ $selectedStoreId }}, price, stock, isFlash, flashPrice)" class="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold cursor-pointer">
                                                Simpan
                                            </button>
                                            <button
                                                type="button"
                                                @click='openEditProduct(@json($productPayload))'
                                                class="px-2 py-1 rounded border border-gray-300 bg-white text-gray-700 font-semibold cursor-pointer"
                                            >
                                                Edit
                                            </button>
                                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Hapus produk {{ addslashes($product->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 font-semibold cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 4: KATEGORI --}}
                <div x-show="tab === 'categories'" x-cloak class="space-y-4">
                    <div class="bg-white rounded-xl border border-gray-200 p-4">
                        <h2 class="text-sm font-extrabold text-gray-900 mb-3">Tambah Kategori Baru</h2>
                        <form action="{{ route('admin.categories.store') }}" method="POST" class="grid sm:grid-cols-5 gap-2.5 text-xs">
                            @csrf
                            <input type="text" name="name" required placeholder="Nama kategori" class="rounded-lg border border-gray-300 px-3 py-2">
                            <select name="layer" class="rounded-lg border border-gray-300 px-3 py-2 bg-white">
                                <option value="fresh">Fresh (Segar)</option>
                                <option value="daily_needs">Daily Needs (Harian)</option>
                                <option value="value_added">Value Added (Olahan)</option>
                            </select>
                            <input type="text" name="description" placeholder="Deskripsi singkat" class="rounded-lg border border-gray-300 px-3 py-2 sm:col-span-2">
                            <button type="submit" class="rounded-lg bg-emerald-700 text-white font-bold px-4 py-2 cursor-pointer">+ Tambah</button>
                        </form>
                    </div>

                    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-3 py-2.5">Nama</th>
                                    <th class="text-left px-3 py-2.5">Layer</th>
                                    <th class="text-left px-3 py-2.5">Urutan</th>
                                    <th class="text-left px-3 py-2.5">Jumlah Produk</th>
                                    <th class="text-right px-3 py-2.5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($categories as $cat)
                                    <tr>
                                        <form action="{{ route('admin.categories.update', $cat) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <td class="px-3 py-2">
                                                <input type="text" name="name" value="{{ $cat->name }}" required class="rounded border border-gray-300 px-2 py-1 w-44">
                                            </td>
                                            <td class="px-3 py-2">
                                                <select name="layer" class="rounded border border-gray-300 px-2 py-1 bg-white">
                                                    <option value="fresh" @selected($cat->layer === 'fresh')>fresh</option>
                                                    <option value="daily_needs" @selected($cat->layer === 'daily_needs')>daily_needs</option>
                                                    <option value="value_added" @selected($cat->layer === 'value_added')>value_added</option>
                                                </select>
                                            </td>
                                            <td class="px-3 py-2">
                                                <input type="number" name="sort_order" value="{{ $cat->sort_order }}" class="rounded border border-gray-300 px-2 py-1 w-16">
                                            </td>
                                            <td class="px-3 py-2 font-semibold">{{ $cat->products_count }} produk</td>
                                            <td class="px-3 py-2 text-right whitespace-nowrap space-x-1">
                                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                                        </form>
                                                <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kategori ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded border border-rose-200 text-rose-700 font-semibold cursor-pointer">Hapus</button>
                                                </form>
                                            </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 5: CABANG / GERAI --}}
                <div x-show="tab === 'stores'" x-cloak class="space-y-4">
                    <div class="bg-white rounded-xl border border-gray-200 p-4">
                        <h2 class="text-sm font-extrabold text-gray-900 mb-3">Tambah Cabang Gerai Baru</h2>
                        <form action="{{ route('admin.stores.store') }}" method="POST" class="grid sm:grid-cols-4 gap-2.5 text-xs">
                            @csrf
                            <input type="text" name="name" required placeholder="Nama Cabang (mis. TaniKita Banjarbaru)" class="rounded-lg border border-gray-300 px-3 py-2">
                            <input type="text" name="city" required placeholder="Kota" class="rounded-lg border border-gray-300 px-3 py-2">
                            <input type="text" name="phone" required placeholder="No. Telepon" class="rounded-lg border border-gray-300 px-3 py-2">
                            <input type="text" name="opening_hours" required value="07:00 - 21:00 WITA" placeholder="Jam Buka" class="rounded-lg border border-gray-300 px-3 py-2">
                            <input type="text" name="address" required placeholder="Alamat lengkap" class="rounded-lg border border-gray-300 px-3 py-2 sm:col-span-2">
                            <input type="number" name="delivery_fee" required value="10000" min="0" placeholder="Ongkir (Rp)" class="rounded-lg border border-gray-300 px-3 py-2">
                            <input type="number" name="free_delivery_min" required value="100000" min="0" placeholder="Gratis Ongkir Min (Rp)" class="rounded-lg border border-gray-300 px-3 py-2">
                            <div class="sm:col-span-4">
                                <button type="submit" class="rounded-lg bg-emerald-700 text-white font-bold px-4 py-2 cursor-pointer">+ Tambah Cabang</button>
                            </div>
                        </form>
                    </div>

                    <div class="space-y-3">
                        @foreach($stores as $st)
                            <form action="{{ route('admin.stores.update', $st) }}" method="POST" class="bg-white rounded-xl border border-gray-200 p-4 grid sm:grid-cols-4 gap-2.5 text-xs">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Nama Cabang</label>
                                    <input type="text" name="name" value="{{ $st->name }}" required class="w-full rounded border border-gray-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Kota</label>
                                    <input type="text" name="city" value="{{ $st->city }}" required class="w-full rounded border border-gray-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Telepon</label>
                                    <input type="text" name="phone" value="{{ $st->phone }}" required class="w-full rounded border border-gray-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Jam Buka</label>
                                    <input type="text" name="opening_hours" value="{{ $st->opening_hours }}" required class="w-full rounded border border-gray-300 px-2.5 py-1.5">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Alamat</label>
                                    <input type="text" name="address" value="{{ $st->address }}" required class="w-full rounded border border-gray-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-500 mb-0.5">Ongkir / Min Gratis (Rp)</label>
                                    <div class="flex gap-1.5">
                                        <input type="number" name="delivery_fee" value="{{ $st->delivery_fee }}" required class="w-1/2 rounded border border-gray-300 px-2 py-1.5">
                                        <input type="number" name="free_delivery_min" value="{{ $st->free_delivery_min }}" required class="w-1/2 rounded border border-gray-300 px-2 py-1.5">
                                    </div>
                                </div>
                                <div class="flex items-end justify-between gap-2">
                                    <label class="inline-flex items-center gap-1.5 font-semibold">
                                        <input type="checkbox" name="is_active" value="1" @checked($st->is_active) class="accent-emerald-600"> Aktif
                                    </label>
                                    <button type="submit" class="px-3.5 py-1.5 rounded bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                                </div>
                            </form>
                        @endforeach
                    </div>
                </div>

                {{-- TAB 6: PELANGGAN & AKUN --}}
                <div x-show="tab === 'users'" x-cloak class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-200">
                        <h2 class="text-sm font-extrabold text-gray-900">Daftar Pelanggan &amp; Manajemen Role</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-3 py-2.5">Nama &amp; Email</th>
                                    <th class="text-left px-3 py-2.5">HP &amp; Alamat</th>
                                    <th class="text-right px-3 py-2.5">Pesanan</th>
                                    <th class="text-right px-3 py-2.5">Total Belanja</th>
                                    <th class="text-right px-3 py-2.5">Role</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($users as $u)
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-gray-900">{{ $u->name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $u->email }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div>{{ $u->phone ?? '-' }}</div>
                                            <div class="text-[11px] text-gray-500 truncate max-w-xs">{{ $u->address ?? '-' }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-semibold">{{ $u->orders_count }}</td>
                                        <td class="px-3 py-2.5 text-right font-bold">Rp {{ number_format((int) $u->total_spent, 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right">
                                            @if($u->id === auth()->id())
                                                <span class="px-2 py-1 rounded bg-emerald-100 text-emerald-800 font-bold">Admin (Anda)</span>
                                            @else
                                                <form action="{{ route('admin.users.role', $u) }}" method="POST" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="role" class="rounded border border-gray-300 px-2 py-1 text-xs bg-white">
                                                        <option value="customer" @selected($u->role === 'customer')>customer</option>
                                                        <option value="admin" @selected($u->role === 'admin')>admin</option>
                                                    </select>
                                                    <button type="submit" class="px-2.5 py-1 rounded bg-gray-900 text-white font-bold cursor-pointer">Ubah</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 7: LANGGANAN KOTAK PANEN --}}
                <div x-show="tab === 'subscriptions'" x-cloak class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-200">
                        <h2 class="text-sm font-extrabold text-gray-900">Langganan Kotak Panen Mingguan</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                <tr>
                                    <th class="text-left px-3 py-2.5">Pelanggan</th>
                                    <th class="text-left px-3 py-2.5">Paket &amp; Cabang</th>
                                    <th class="text-left px-3 py-2.5">Hari Kirim</th>
                                    <th class="text-left px-3 py-2.5">Alamat</th>
                                    <th class="text-right px-3 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($subscriptions as $sub)
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <div class="font-bold text-gray-900">{{ $sub->customer_name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $sub->customer_phone }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-semibold">{{ $sub->plan_name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $sub->store?->name }} · Rp {{ number_format($sub->price_per_week, 0, ',', '.') }}/mgg</div>
                                        </td>
                                        <td class="px-3 py-2.5 font-semibold">{{ $sub->delivery_day }}</td>
                                        <td class="px-3 py-2.5 max-w-xs truncate">{{ $sub->shipping_address }}</td>
                                        <td class="px-3 py-2.5 text-right">
                                            <form action="{{ route('admin.subscriptions.status', $sub) }}" method="POST" class="inline-flex items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" class="rounded border border-gray-300 px-2 py-1 text-xs bg-white">
                                                    <option value="active" @selected($sub->status === 'active')>active</option>
                                                    <option value="paused" @selected($sub->status === 'paused')>paused</option>
                                                    <option value="cancelled" @selected($sub->status === 'cancelled')>cancelled</option>
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada langganan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 8: MIDTRANS & WEBHOOK --}}
                <div x-show="tab === 'midtrans'" x-cloak class="space-y-4">
                    <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3 text-xs">
                        <h2 class="text-sm font-extrabold text-gray-900">Konfigurasi Midtrans &amp; Endpoint Webhook</h2>
                        <div class="grid sm:grid-cols-3 gap-3">
                            <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                                <div class="text-gray-500">Status Integrasi</div>
                                <div class="font-extrabold mt-0.5 {{ $midtransInfo['configured'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $midtransInfo['configured'] ? 'Terhubung (Aktif)' : 'Belum Dikonfigurasi' }}
                                </div>
                            </div>
                            <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                                <div class="text-gray-500">Environment</div>
                                <div class="font-extrabold mt-0.5 text-gray-900">{{ $midtransInfo['is_production'] ? 'Production' : 'Sandbox (Testing)' }}</div>
                            </div>
                            <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
                                <div class="text-gray-500">Client Key</div>
                                <div class="font-mono font-bold mt-0.5 text-gray-900">{{ $midtransInfo['client_key_preview'] }}</div>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-lg bg-gray-50 border border-gray-200">
                            <div class="font-bold text-gray-700 mb-1">Payment Notification URL (Webhook Midtrans):</div>
                            <div class="flex flex-wrap items-center gap-2">
                                <code class="px-2.5 py-1.5 rounded bg-white border border-gray-300 text-gray-900 flex-1">{{ $midtransInfo['webhook_url'] }}</code>
                                <button type="button" @click="copyText('{{ $midtransInfo['webhook_url'] }}')" class="px-3 py-1.5 rounded bg-gray-900 text-white font-bold cursor-pointer">Salin URL</button>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-2">
                                Daftarkan URL ini (dengan domain publik / ngrok saat di lokal) di <strong>Midtrans Dashboard → Settings → Configuration → Payment Notification URL</strong>. Saat di localhost tanpa ngrok, sistem juga otomatis menyinkronkan status transaksi langsung ke API Midtrans setiap kali popup Snap selesai atau saat tombol <strong>Cek Status / Sync</strong> ditekan.
                            </p>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        {{-- Modal Tambah Produk --}}
        <div x-show="addProductModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="addProductModal = false" class="fixed inset-0 bg-black/40"></div>
            <div class="relative z-10 bg-white rounded-xl border border-gray-200 max-w-lg w-full p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-extrabold">Tambah Produk Baru</h3>
                    <button type="button" @click="addProductModal = false" class="text-gray-500 text-lg">&times;</button>
                </div>
                <form action="{{ route('admin.products.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Kategori</label>
                            <select name="category_id" required class="w-full rounded-lg border border-gray-300 px-2.5 py-2 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Satuan</label>
                            <input type="text" name="unit" required value="500 g" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Nama Produk</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Harga Normal (Rp)</label>
                            <input type="number" name="price" required min="500" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Stok Awal per Cabang</label>
                            <input type="number" name="initial_stock" required value="25" min="0" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Asal / Mitra Petani</label>
                        <input type="text" name="origin" value="Mitra TaniKita Lokal" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Deskripsi Singkat</label>
                        <input type="text" name="short_description" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                    </div>
                    <label class="inline-flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="is_private_label" value="1" class="accent-emerald-600"> Produk Private Label TaniKita
                    </label>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="addProductModal = false" class="px-4 py-2 rounded-lg border border-gray-300 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-bold cursor-pointer">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Produk --}}
        <div x-show="editProductModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="editProductModal = false" class="fixed inset-0 bg-black/40"></div>
            <div class="relative z-10 bg-white rounded-xl border border-gray-200 max-w-lg w-full p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-extrabold">Edit Produk</h3>
                    <button type="button" @click="editProductModal = false" class="text-gray-500 text-lg">&times;</button>
                </div>
                <form :action="`/admin/products/${editingProduct.id}`" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PATCH')
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Kategori</label>
                            <select name="category_id" x-model="editingProduct.category_id" required class="w-full rounded-lg border border-gray-300 px-2.5 py-2 bg-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Satuan</label>
                            <input type="text" name="unit" x-model="editingProduct.unit" required class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Nama Produk</label>
                        <input type="text" name="name" x-model="editingProduct.name" required class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Harga (Rp)</label>
                            <input type="number" name="price" x-model="editingProduct.price" required min="500" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Asal</label>
                            <input type="text" name="origin" x-model="editingProduct.origin" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Deskripsi Singkat</label>
                        <input type="text" name="short_description" x-model="editingProduct.short_description" class="w-full rounded-lg border border-gray-300 px-2.5 py-2">
                    </div>
                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 font-semibold">
                            <input type="checkbox" name="is_active" value="1" :checked="editingProduct.is_active" class="accent-emerald-600"> Aktif di Katalog
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-semibold">
                            <input type="checkbox" name="is_private_label" value="1" :checked="editingProduct.is_private_label" class="accent-emerald-600"> Private Label
                        </label>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="editProductModal = false" class="px-4 py-2 rounded-lg border border-gray-300 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white font-bold cursor-pointer">Update Produk</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Detail Pesanan --}}
        <div x-show="orderDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="orderDetailModal = false" class="fixed inset-0 bg-black/40"></div>
            <div class="relative z-10 bg-white rounded-xl border border-gray-200 max-w-xl w-full p-5 max-h-[85vh] overflow-y-auto text-xs" x-if="activeOrder">
                <div class="flex items-center justify-between pb-3 border-b border-gray-200">
                    <div>
                        <h3 class="text-sm font-extrabold text-gray-900" x-text="activeOrder.order_number"></h3>
                        <div class="text-gray-500" x-text="activeOrder.created_at + ' · ' + activeOrder.store"></div>
                    </div>
                    <button type="button" @click="orderDetailModal = false" class="text-gray-500 text-lg">&times;</button>
                </div>

                <div class="py-3 grid sm:grid-cols-2 gap-3 border-b border-gray-200">
                    <div>
                        <div class="font-bold text-gray-500 uppercase text-[10px]">Pelanggan</div>
                        <div class="font-bold text-gray-900" x-text="activeOrder.customer_name"></div>
                        <div class="text-gray-600" x-text="activeOrder.customer_phone + ' · ' + activeOrder.customer_email"></div>
                    </div>
                    <div>
                        <div class="font-bold text-gray-500 uppercase text-[10px]">Pengiriman &amp; Pembayaran</div>
                        <div class="text-gray-900" x-text="activeOrder.fulfillment_type + ' · ' + activeOrder.delivery_slot"></div>
                        <div class="text-gray-600" x-text="activeOrder.payment_method + ' (' + activeOrder.payment_status + ')'"></div>
                        <div class="text-gray-500" x-show="activeOrder.midtrans_transaction_id" x-text="'Midtrans ID: ' + activeOrder.midtrans_transaction_id"></div>
                    </div>
                    <div class="sm:col-span-2">
                        <div class="font-bold text-gray-500 uppercase text-[10px]">Alamat</div>
                        <div class="text-gray-800" x-text="activeOrder.shipping_address"></div>
                        <div class="text-gray-500 mt-0.5" x-show="activeOrder.notes" x-text="'Catatan: ' + activeOrder.notes"></div>
                    </div>
                </div>

                <div class="py-3 space-y-1.5 border-b border-gray-200">
                    <div class="font-bold text-gray-700 mb-1">Daftar Produk</div>
                    <template x-for="(it, idx) in activeOrder.items" :key="idx">
                        <div class="flex justify-between">
                            <span x-text="it.qty + '× ' + it.name + ' (' + it.unit + ')'"></span>
                            <span class="font-bold" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(it.subtotal)"></span>
                        </div>
                    </template>
                </div>

                <div class="pt-3 flex justify-between font-extrabold text-sm">
                    <span>Total Bayar</span>
                    <span class="text-emerald-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(activeOrder.total_amount)"></span>
                </div>
            </div>
        </div>
    </div>
@endsection
