@extends('layouts.admin')

@section('title', 'Dashboard Admin Store — TaniKita OMS')

@section('body')
    <div
        class="min-h-screen flex"
        x-data="{
            tab: '{{ $activeSection }}',
            sidebarOpen: false,
            addProductModal: false,
            orderFilter: 'all',
            productQuery: '',
            async saveOrderStatus(orderId, status, el) {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch(`/admin/orders/${orderId}/status`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ order_status: status })
                });
                const data = await res.json();
                if (data.ok) {
                    el.dataset.prev = status;
                    Alpine.store('toast').show(data.message);
                } else {
                    if (el && el.dataset.prev) el.value = el.dataset.prev;
                    Alpine.store('toast').show(data.message || 'Gagal memperbarui status');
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
                if (data.ok) Alpine.store('toast').show(data.message);
            }
        }"
    >
        {{-- Mobile Sidebar Overlay --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

        {{-- Persistent Dark Slate Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-200 flex flex-col transition-transform duration-200 shrink-0"
        >
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-8 h-8 rounded-lg bg-white p-1">
                    <div class="leading-tight">
                        <span class="block text-sm font-extrabold text-white">TaniKita <span class="text-emerald-400">OMS</span></span>
                        <span class="block text-[10px] text-slate-400 font-semibold">Retail Store Panel</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white text-xl">&times;</button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-xs font-bold">
                <button type="button" @click="tab = 'overview'; sidebarOpen = false" :class="tab === 'overview' ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800'" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zm9.75 0A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zm9.75 0a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                    <span>Ringkasan Toko</span>
                </button>

                <button type="button" @click="tab = 'orders'; sidebarOpen = false" :class="tab === 'orders' ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800'" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
                        <span>Pesanan Masuk</span>
                    </span>
                    @if($stats['orders_to_process'] > 0)
                        <span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold">{{ $stats['orders_to_process'] }}</span>
                    @endif
                </button>

                <button type="button" @click="tab = 'inventory'; sidebarOpen = false" :class="tab === 'inventory' ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800'" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                    <span>Stok &amp; Tebus Sore</span>
                </button>

                <button type="button" @click="tab = 'subscriptions'; sidebarOpen = false" :class="tab === 'subscriptions' ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800'" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                        <span>Kotak Panen</span>
                    </span>
                    <span class="text-[11px] text-slate-400">{{ $stats['active_subscriptions'] }}</span>
                </button>
            </nav>

            <div class="p-3 border-t border-slate-800 space-y-1.5 text-xs">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white font-semibold transition">
                    <span>← Lihat Storefront</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-3.5 py-2 rounded-xl text-rose-400 hover:bg-rose-500/10 font-semibold cursor-pointer transition">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Workspace --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Admin Header --}}
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg border border-gray-200 text-gray-700 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <div>
                        <h1 class="text-base sm:text-lg font-extrabold text-gray-900">Dashboard Admin Store</h1>
                        <p class="text-[11px] text-gray-500 hidden sm:block">Kelola pesanan omnichannel, stok per cabang &amp; promo harian</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" @click="addProductModal = true" class="px-3.5 py-2 rounded-xl bg-[#008c4a] hover:bg-[#00703b] text-white text-xs font-extrabold transition cursor-pointer">
                        + Tambah Produk
                    </button>
                    <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-gray-200">
                        <span class="w-8 h-8 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <div class="leading-tight">
                            <div class="text-xs font-bold text-gray-900">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-emerald-700 font-semibold">Store Admin</div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-6">
                @if(session('success'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- TAB 1: OVERVIEW --}}
                <div x-show="tab === 'overview'" class="space-y-6">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white rounded-2xl border border-gray-200/80 p-5">
                            <div class="text-xs font-semibold text-gray-500">Omzet Terbayar</div>
                            <div class="text-2xl font-extrabold text-gray-900 mt-1 tabular-nums">Rp {{ number_format($stats['revenue_paid'], 0, ',', '.') }}</div>
                            <div class="text-[11px] text-emerald-700 font-semibold mt-1">Midtrans &amp; Tunai</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-gray-200/80 p-5">
                            <div class="text-xs font-semibold text-gray-500">Perlu Disiapkan</div>
                            <div class="text-2xl font-extrabold text-amber-600 mt-1 tabular-nums">{{ $stats['orders_to_process'] }}</div>
                            <div class="text-[11px] text-gray-400 mt-1">Dari {{ $stats['orders_total'] }} total pesanan</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-gray-200/80 p-5">
                            <div class="text-xs font-semibold text-gray-500">Tebus Segar Sore</div>
                            <div class="text-2xl font-extrabold text-rose-600 mt-1 tabular-nums">{{ $stats['flash_sale_count'] }} SKU</div>
                            <div class="text-[11px] text-gray-400 mt-1">Aktif diskon hari ini</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-gray-200/80 p-5">
                            <div class="text-xs font-semibold text-gray-500">Kotak Panen Aktif</div>
                            <div class="text-2xl font-extrabold text-[#00703b] mt-1 tabular-nums">{{ $stats['active_subscriptions'] }}</div>
                            <div class="text-[11px] text-gray-400 mt-1">Pelanggan mingguan</div>
                        </div>
                    </div>

                    {{-- Per-Branch Performance --}}
                    <div class="bg-white rounded-2xl border border-gray-200/80 p-5">
                        <h2 class="text-sm font-extrabold text-gray-900 mb-4">Performa Cabang TaniKita Store</h2>
                        @php $maxRev = max(1, (int) $branchRevenue->max('paid_revenue')); @endphp
                        <div class="space-y-4">
                            @foreach($branchRevenue as $br)
                                @php $pct = round(((int) $br->paid_revenue / $maxRev) * 100); @endphp
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="font-bold text-gray-800">{{ $br->name }} <span class="text-gray-400 font-normal">({{ $br->orders_count }} pesanan)</span></span>
                                        <span class="font-extrabold text-gray-900 tabular-nums">Rp {{ number_format((int) $br->paid_revenue, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-[#008c4a] rounded-full transition-all" style="width: {{ (int) $br->paid_revenue > 0 ? max(4, $pct) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- TAB 2: ORDERS (Inline Zero-Reload Status Update) --}}
                <div x-show="tab === 'orders' || tab === 'overview'" class="bg-white rounded-2xl border border-gray-200/80 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-sm font-extrabold text-gray-900">Pesanan Masuk Terbaru</h2>
                        <div class="flex items-center gap-1.5 text-xs">
                            <button type="button" @click="orderFilter = 'all'" :class="orderFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-gray-100 text-gray-600'" class="px-3 py-1 rounded-lg font-bold cursor-pointer">Semua</button>
                            <button type="button" @click="orderFilter = 'paid'" :class="orderFilter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600'" class="px-3 py-1 rounded-lg font-bold cursor-pointer">Lunas</button>
                            <button type="button" @click="orderFilter = 'unpaid'" :class="orderFilter === 'unpaid' ? 'bg-amber-500 text-white' : 'bg-gray-100 text-gray-600'" class="px-3 py-1 rounded-lg font-bold cursor-pointer">Belum Bayar</button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-500 uppercase">
                                <tr>
                                    <th class="px-5 py-3">Pesanan</th>
                                    <th class="px-4 py-3">Pelanggan</th>
                                    <th class="px-4 py-3">Pengambilan</th>
                                    <th class="px-4 py-3">Total</th>
                                    <th class="px-4 py-3">Bayar</th>
                                    <th class="px-5 py-3">Status Fulfillment (Auto-Save)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($orders as $order)
                                    <tr x-show="orderFilter === 'all' || orderFilter === '{{ $order->payment_status }}'" class="hover:bg-gray-50/70">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <a href="{{ route('orders.show', $order->order_number) }}" class="font-extrabold text-gray-900 hover:text-[#00703b] underline">{{ $order->order_number }}</a>
                                            <div class="text-[11px] text-gray-400">{{ $order->created_at->format('d M, H:i') }} · {{ $order->items->count() }} item</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-gray-900">{{ $order->customer_name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $order->store->name }}</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="px-2 py-0.5 rounded font-bold {{ $order->fulfillment_type === 'pickup' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $order->fulfillment_type === 'pickup' ? 'Click & Collect' : 'Delivery' }}
                                            </span>
                                            <div class="text-[11px] text-gray-400 mt-0.5">{{ $order->delivery_slot }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 font-extrabold text-gray-900 tabular-nums whitespace-nowrap">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3.5">
                                            <span class="px-2.5 py-1 rounded-full font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $order->paymentStatusLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <select
                                                data-prev="{{ $order->order_status }}"
                                                @change="saveOrderStatus({{ $order->id }}, $event.target.value, $event.target)"
                                                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-bold focus:border-[#008c4a] outline-none cursor-pointer"
                                            >
                                                @php
                                                    $statusOptions = $order->fulfillment_type === 'pickup'
                                                        ? ['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Sedang Disiapkan', 'ready_for_pickup' => 'Siap Diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan']
                                                        : ['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Sedang Disiapkan', 'out_for_delivery' => 'Diantar Kurir', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
                                                @endphp
                                                @foreach($statusOptions as $val => $label)
                                                    <option value="{{ $val }}" @selected($order->order_status === $val)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Belum ada pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 3: INVENTORY & TEBUS SEGAR SORE (Inline Zero-Reload Save) --}}
                <div x-show="tab === 'inventory'" x-cloak class="space-y-4">
                    <div class="bg-white rounded-2xl border border-gray-200/80 p-4 flex flex-wrap items-center justify-between gap-3">
                        <form action="{{ route('admin.dashboard') }}" method="GET" class="flex items-center gap-2.5">
                            <input type="hidden" name="tab" value="inventory">
                            <label class="text-xs font-bold text-gray-600">Cabang:</label>
                            <select name="store_id" onchange="this.form.submit()" class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-extrabold">
                                @foreach($stores as $st)
                                    <option value="{{ $st->id }}" @selected($st->id === $selectedStoreId)>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </form>
                        <input type="text" x-model="productQuery" placeholder="Filter nama produk..." class="rounded-xl border border-gray-200 px-3.5 py-2 text-xs w-full sm:w-64 outline-none focus:border-[#008c4a]">
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-200/80 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50 text-gray-500 uppercase">
                                    <tr>
                                        <th class="px-5 py-3">Produk</th>
                                        <th class="px-4 py-3">Harga Normal</th>
                                        <th class="px-4 py-3">Tebus Segar Sore</th>
                                        <th class="px-4 py-3">Stok Cabang</th>
                                        <th class="px-5 py-3 text-right">Simpan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($products as $product)
                                        @php $branchStock = $product->storeStocks->first()?->stock ?? 0; @endphp
                                        <tr
                                            x-data="{
                                                price: {{ $product->price }},
                                                stock: {{ $branchStock }},
                                                isFlash: {{ $product->is_flash_sale ? 'true' : 'false' }},
                                                flashPrice: {{ $product->flash_sale_price ?? (int) round($product->price * 0.7) }}
                                            }"
                                            x-show="!productQuery || '{{ strtolower($product->name) }}'.includes(productQuery.toLowerCase())"
                                            class="hover:bg-gray-50/70"
                                        >
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-3">
                                                    <img src="{{ asset($product->image ?? 'images/products/tomat.webp') }}" alt="" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                                                    <div>
                                                        <div class="font-bold text-gray-900">{{ $product->name }}</div>
                                                        <div class="text-[11px] text-gray-400">{{ $product->category->name }} · {{ $product->unit }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" x-model="price" class="w-28 rounded-lg border border-gray-200 px-2.5 py-1.5 font-bold">
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-2">
                                                    <input type="checkbox" x-model="isFlash" class="w-4 h-4 accent-rose-600 cursor-pointer">
                                                    <input type="number" x-model="flashPrice" :disabled="!isFlash" class="w-24 rounded-lg border border-gray-200 px-2 py-1.5 disabled:bg-gray-100 disabled:text-gray-400">
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" x-model="stock" min="0" class="w-20 rounded-lg border border-gray-200 px-2.5 py-1.5 font-extrabold">
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button
                                                    type="button"
                                                    @click="saveProductRow({{ $product->id }}, {{ $selectedStoreId }}, price, stock, isFlash, flashPrice)"
                                                    class="px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-[#008c4a] text-white font-bold transition cursor-pointer"
                                                >
                                                    Simpan
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- TAB 4: SUBSCRIPTIONS --}}
                <div x-show="tab === 'subscriptions'" x-cloak class="bg-white rounded-2xl border border-gray-200/80 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h2 class="text-sm font-extrabold text-gray-900">Pelanggan Langganan Kotak Panen</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 text-gray-500 uppercase">
                                <tr>
                                    <th class="px-5 py-3">Pelanggan</th>
                                    <th class="px-4 py-3">Paket</th>
                                    <th class="px-4 py-3">Jadwal &amp; Cabang</th>
                                    <th class="px-4 py-3">Tarif / Minggu</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($subscriptions as $sub)
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <div class="font-bold text-gray-900">{{ $sub->customer_name }}</div>
                                            <div class="text-[11px] text-gray-500">{{ $sub->customer_phone }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 font-bold text-[#00703b]">{{ $sub->plan_name }}</td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold">{{ $sub->delivery_day }}</div>
                                            <div class="text-[11px] text-gray-400">{{ $sub->store->name }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 font-extrabold tabular-nums">Rp {{ number_format($sub->price_per_week, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3.5"><span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold uppercase">{{ $sub->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada pelanggan Kotak Panen.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>

        {{-- Add Product Modal --}}
        <div x-show="addProductModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4">
            <div @click.outside="addProductModal = false" x-transition class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold text-gray-900">Tambah Produk Baru</h3>
                    <button type="button" @click="addProductModal = false" class="text-gray-400 hover:text-gray-700 text-xl cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('admin.products.store') }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Kategori</label>
                            <select name="category_id" required class="w-full rounded-xl border border-gray-200 px-3 py-2">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Nama Produk</label>
                            <input type="text" name="name" required class="w-full rounded-xl border border-gray-200 px-3 py-2">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Satuan</label>
                            <input type="text" name="unit" required placeholder="500 gr" class="w-full rounded-xl border border-gray-200 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Harga (Rp)</label>
                            <input type="number" name="price" required min="500" class="w-full rounded-xl border border-gray-200 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Stok Awal</label>
                            <input type="number" name="initial_stock" required value="30" min="0" class="w-full rounded-xl border border-gray-200 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Asal Petani / Mitra</label>
                        <input type="text" name="origin" placeholder="Kelompok Tani Pelaihari" class="w-full rounded-xl border border-gray-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Deskripsi Singkat</label>
                        <textarea name="short_description" rows="2" class="w-full rounded-xl border border-gray-200 px-3 py-2"></textarea>
                    </div>
                    <label class="flex items-center gap-2 font-semibold text-gray-700">
                        <input type="checkbox" name="is_private_label" value="1" class="accent-[#008c4a]">
                        Produk Private Label TaniKita
                    </label>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="addProductModal = false" class="px-4 py-2 rounded-xl border border-gray-200 font-bold text-gray-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#008c4a] hover:bg-[#00703b] text-white font-extrabold cursor-pointer">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
