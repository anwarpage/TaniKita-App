<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TaniKita OMS — Operations Console')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="oms-root antialiased">
    @hasSection('admin_content')
        @php
            $staff = auth()->user();
            $badges = $adminBadges ?? [
                'orders_to_process' => 0,
                'overdue_b2b' => 0,
                'low_stock' => 0,
                'b2b_action' => 0,
                'tanibox_due' => 0,
            ];

            $navGroups = [
                [
                    'title' => 'Operasional Harian',
                    'items' => [
                        [
                            'route' => 'admin.dashboard',
                            'pattern' => 'admin.dashboard',
                            'label' => 'Ringkasan Bisnis',
                            'perm' => 'overview',
                            'icon' => 'lucide-layout-dashboard',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                        [
                            'route' => 'admin.orders.index',
                            'pattern' => 'admin.orders.*',
                            'label' => 'Pesanan & Fulfillment',
                            'perm' => 'orders',
                            'icon' => 'lucide-shopping-bag',
                            'badge' => (int) ($badges['orders_to_process'] ?? 0),
                            'badgeTone' => 'warn',
                        ],
                        [
                            'route' => 'admin.inventory.index',
                            'pattern' => 'admin.inventory.*',
                            'label' => 'Produk & Stok Cabang',
                            'perm' => 'inventory',
                            'icon' => 'lucide-boxes',
                            'badge' => (int) ($badges['low_stock'] ?? 0),
                            'badgeTone' => 'danger',
                        ],
                    ],
                ],
                [
                    'title' => 'Pertumbuhan & Kanal',
                    'items' => [
                        [
                            'route' => 'admin.promos.index',
                            'pattern' => 'admin.promos.*',
                            'label' => 'Promo, Voucher & ML',
                            'perm' => 'promos',
                            'icon' => 'lucide-ticket',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                        [
                            'route' => 'admin.tanibox.index',
                            'pattern' => 'admin.tanibox.*',
                            'label' => 'Langganan TaniBox',
                            'perm' => 'tanibox',
                            'icon' => 'lucide-package-check',
                            'badge' => (int) ($badges['tanibox_due'] ?? 0),
                            'badgeTone' => 'info',
                        ],
                        [
                            'route' => 'admin.b2b.index',
                            'pattern' => 'admin.b2b.*',
                            'label' => 'Mitra B2B & RFQ',
                            'perm' => 'b2b',
                            'icon' => 'lucide-building-2',
                            'badge' => (int) ($badges['b2b_action'] ?? 0),
                            'badgeTone' => 'warn',
                        ],
                        [
                            'route' => 'admin.customers.index',
                            'pattern' => 'admin.customers.*',
                            'label' => 'Pelanggan (CRM)',
                            'perm' => 'customers',
                            'icon' => 'lucide-users',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                    ],
                ],
                [
                    'title' => 'Master & Sistem',
                    'items' => [
                        [
                            'route' => 'admin.categories.index',
                            'pattern' => 'admin.categories.*',
                            'label' => 'Kategori Katalog',
                            'perm' => 'master_data',
                            'icon' => 'lucide-tags',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                        [
                            'route' => 'admin.stores.index',
                            'pattern' => 'admin.stores.*',
                            'label' => 'Cabang & Zona Kirim',
                            'perm' => 'master_data',
                            'icon' => 'lucide-map-pinned',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                        [
                            'route' => 'admin.team.index',
                            'pattern' => 'admin.team.*',
                            'label' => 'Tim & Hak Akses',
                            'perm' => 'team',
                            'icon' => 'lucide-user-cog',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                        [
                            'route' => 'admin.settings.payments',
                            'pattern' => 'admin.settings.*',
                            'label' => 'Pembayaran & Webhook',
                            'perm' => 'settings',
                            'icon' => 'lucide-credit-card',
                            'badge' => 0,
                            'badgeTone' => 'neutral',
                        ],
                    ],
                ],
            ];

            $commandLinks = [];
            foreach ($navGroups as $g) {
                foreach ($g['items'] as $item) {
                    if ($staff && $staff->hasPermission($item['perm'])) {
                        $commandLinks[] = [
                            'label' => $item['label'],
                            'group' => $g['title'],
                            'url' => route($item['route']),
                        ];
                    }
                }
            }
            if ($staff && $staff->hasPermission('orders')) {
                $commandLinks[] = ['label' => 'Antrean Pesanan Perlu Disiapkan', 'group' => 'Aksi Cepat', 'url' => route('admin.orders.index', ['queue' => 'to_process'])];
                $commandLinks[] = ['label' => 'Faktur B2B Jatuh Tempo', 'group' => 'Aksi Cepat', 'url' => route('admin.orders.index', ['queue' => 'overdue'])];
            }
            if ($staff && $staff->hasPermission('inventory')) {
                $commandLinks[] = ['label' => 'SKU Stok Menipis & Habis', 'group' => 'Aksi Cepat', 'url' => route('admin.inventory.index', ['stock_filter' => 'low'])];
            }
            if ($staff && $staff->hasPermission('b2b')) {
                $commandLinks[] = ['label' => 'Tinjau Permintaan RFQ Baru', 'group' => 'Aksi Cepat', 'url' => route('admin.b2b.index', ['view' => 'quotes'])];
            }
        @endphp

        <div
            class="min-h-screen flex"
            x-data="{
                sidebarOpen: false,
                cmdOpen: false,
                cmdQuery: '',
                links: @js($commandLinks),
                ordersSearchBase: @js($staff && $staff->hasPermission('orders') ? route('admin.orders.index') : null),
                inventorySearchBase: @js($staff && $staff->hasPermission('inventory') ? route('admin.inventory.index') : null),
                get filteredLinks() {
                    const q = this.cmdQuery.trim().toLowerCase();
                    if (!q) return this.links;
                    return this.links.filter(l => l.label.toLowerCase().includes(q) || l.group.toLowerCase().includes(q));
                },
                openCmd() {
                    this.cmdOpen = true;
                    this.cmdQuery = '';
                    this.$nextTick(() => this.$refs.cmdInput?.focus());
                }
            }"
            @keydown.window.prevent.ctrl.k="openCmd()"
            @keydown.window.prevent.meta.k="openCmd()"
            @keydown.escape.window="cmdOpen = false; sidebarOpen = false"
        >
            {{-- Mobile Backdrop --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/30 backdrop-blur-[1px] lg:hidden"></div>

            {{-- Light Enterprise Navigation Rail --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed lg:sticky lg:top-0 inset-y-0 left-0 z-50 w-[252px] h-screen bg-[#eff1ee] border-r border-black/8 flex flex-col transition-transform duration-200 shrink-0"
                aria-label="Navigasi utama panel admin"
            >
                {{-- Workspace Brand Header --}}
                <div class="h-14 px-4 flex items-center justify-between border-b border-black/8">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-7 h-7 rounded-lg shrink-0">
                        <div class="min-w-0">
                            <div class="text-[14px] font-bold tracking-tight text-[#141816] leading-none">
                                Tani<span class="text-[#135031]">Kita</span>
                                <span class="text-[11px] font-medium text-[#58605b] ml-0.5">OMS</span>
                            </div>
                            <div class="text-[11px] text-[#58605b] truncate mt-0.5">
                                {{ $staff->assignedStore?->name ?? 'Semua Cabang' }}
                            </div>
                        </div>
                    </a>
                    <button type="button" @click="sidebarOpen = false" aria-label="Tutup navigasi" class="lg:hidden p-1.5 rounded-lg text-[#58605b] hover:bg-black/5 cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                {{-- Quick Search Button in Sidebar --}}
                <div class="px-3 pt-3 pb-1">
                    <button
                        type="button"
                        @click="openCmd()"
                        class="w-full h-9 px-3 rounded-lg bg-white border border-black/10 hover:border-black/20 flex items-center justify-between text-[12.5px] text-[#58605b] transition cursor-pointer"
                    >
                        <span class="inline-flex items-center gap-2 truncate">
                            <x-lucide-search class="w-3.5 h-3.5 text-[#6c7570] shrink-0" />
                            <span class="truncate">Cari menu, order, SKU…</span>
                        </span>
                        <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] font-medium text-[#58605b] bg-[#f3f4f2] border border-black/10 rounded whitespace-nowrap shrink-0">Ctrl K</kbd>
                    </button>
                </div>

                {{-- Navigation Groups --}}
                <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-5">
                    @foreach($navGroups as $group)
                        @php
                            $visibleItems = array_values(array_filter($group['items'], fn ($item) => $staff && $staff->hasPermission($item['perm'])));
                        @endphp
                        @if(! empty($visibleItems))
                            <div>
                                <div class="px-2.5 mb-1.5 text-[11px] font-semibold text-[#6c7570]">{{ $group['title'] }}</div>
                                <div class="space-y-0.5">
                                    @foreach($visibleItems as $item)
                                        @php
                                            $active = request()->routeIs($item['pattern']);
                                            $badgeVal = $item['badge'];
                                            $badgeCls = match ($item['badgeTone']) {
                                                'danger' => 'bg-[#fef0f0] text-[#a61d24] ring-1 ring-[#a61d24]/15',
                                                'warn' => 'bg-[#fef7e6] text-[#924c0a] ring-1 ring-[#924c0a]/15',
                                                'info' => 'bg-[#eef4fb] text-[#1e4d82] ring-1 ring-[#1e4d82]/15',
                                                default => 'bg-black/6 text-[#424b46]',
                                            };
                                        @endphp
                                        <a
                                            href="{{ route($item['route']) }}"
                                            class="oms-nav-item {{ $active ? 'is-active' : '' }}"
                                            @if($active) aria-current="page" @endif
                                        >
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <x-dynamic-component :component="$item['icon']" class="w-4 h-4 shrink-0 {{ $active ? 'text-[#135031]' : 'text-[#6c7570]' }}" />
                                                <span class="truncate">{{ $item['label'] }}</span>
                                            </span>
                                            @if($badgeVal > 0)
                                                <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums leading-none shrink-0 {{ $badgeCls }}">
                                                    {{ $badgeVal > 99 ? '99+' : $badgeVal }}
                                                </span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </nav>

                {{-- Operator Identity Footer --}}
                <div class="p-3 border-t border-black/8 bg-[#e9ece8]/60 space-y-2">
                    <div class="flex items-center gap-2.5 px-1">
                        <div class="w-8 h-8 rounded-lg bg-[#135031] text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($staff->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[12.5px] font-semibold text-[#141816] truncate leading-tight">{{ $staff->name }}</div>
                            <div class="text-[11px] text-[#58605b] truncate">{{ $staff->roleLabel() }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <a href="{{ route('home') }}" class="h-8 px-2 rounded-lg bg-white border border-black/10 hover:bg-[#f6f7f5] inline-flex items-center justify-center gap-1.5 text-[12px] font-medium text-[#141816]">
                            <x-lucide-store class="w-3.5 h-3.5 text-[#58605b]" />
                            <span>Toko</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full h-8 px-2 rounded-lg bg-white border border-black/10 hover:border-[#a61d24]/30 hover:bg-[#fef0f0] inline-flex items-center justify-center gap-1.5 text-[12px] font-medium text-[#58605b] hover:text-[#a61d24] cursor-pointer">
                                <x-lucide-log-out class="w-3.5 h-3.5" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Workspace Content Shell --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 min-h-14 bg-white/95 backdrop-blur-xs border-b border-black/8 px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" @click="sidebarOpen = true" aria-label="Buka navigasi" class="lg:hidden h-9 px-2.5 rounded-lg border border-black/15 inline-flex items-center gap-1.5 text-xs font-semibold text-[#141816] cursor-pointer">
                            <x-lucide-menu class="w-4 h-4" />
                            <span>Menu</span>
                        </button>
                        <div class="min-w-0">
                            <h1 class="oms-title text-[16px] sm:text-[18px] truncate">@yield('page_title', 'Panel Admin TaniKita')</h1>
                            @hasSection('page_subtitle')
                                <p class="text-[12px] text-[#58605b] truncate mt-0.5">@yield('page_subtitle')</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 max-w-full">
                        @yield('topbar_actions')
                    </div>
                </header>

                <main class="flex-1 px-4 sm:px-6 lg:px-7 py-5 max-w-[1440px] w-full mx-auto space-y-5">
                    @if(session('success'))
                        <div x-data="{ open: true }" x-show="open" class="rounded-xl bg-[#ebf4ef] border border-[#135031]/20 px-4 py-3 text-[13px] font-medium text-[#135031] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <x-lucide-check-circle-2 class="w-4 h-4 shrink-0 text-[#1b6b42]" />
                                <span>{{ session('success') }}</span>
                            </div>
                            <button type="button" @click="open = false" aria-label="Tutup pesan" class="text-[#135031]/70 hover:text-[#135031] cursor-pointer">
                                <x-lucide-x class="w-4 h-4" />
                            </button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div x-data="{ open: true }" x-show="open" class="rounded-xl bg-[#fef0f0] border border-[#a61d24]/20 px-4 py-3 text-[13px] font-medium text-[#a61d24] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <x-lucide-alert-circle class="w-4 h-4 shrink-0 text-[#a61d24]" />
                                <span>{{ session('error') }}</span>
                            </div>
                            <button type="button" @click="open = false" aria-label="Tutup pesan" class="text-[#a61d24]/70 hover:text-[#a61d24] cursor-pointer">
                                <x-lucide-x class="w-4 h-4" />
                            </button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="rounded-xl bg-[#fef0f0] border border-[#a61d24]/20 px-4 py-3 text-[13px] text-[#a61d24]">
                            <div class="font-semibold mb-1 flex items-center gap-2">
                                <x-lucide-alert-triangle class="w-4 h-4 shrink-0" />
                                <span>Periksa kembali input Anda</span>
                            </div>
                            <ul class="list-disc pl-6 space-y-0.5 text-[12.5px]">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('admin_content')
                </main>
            </div>

            {{-- Command Palette Modal (Ctrl+K) --}}
            <div x-show="cmdOpen" x-cloak role="dialog" aria-modal="true" aria-label="Pencarian cepat panel admin" class="fixed inset-0 z-50 flex items-start justify-center pt-[12vh] bg-black/35 backdrop-blur-[1px] p-4">
                <div @click.outside="cmdOpen = false" class="w-full max-w-lg bg-white rounded-2xl border border-black/12 shadow-2xl overflow-hidden">
                    <div class="flex items-center gap-2.5 px-4 py-3 border-b border-black/8">
                        <x-lucide-search class="w-4 h-4 text-[#58605b] shrink-0" />
                        <input
                            type="search"
                            x-ref="cmdInput"
                            x-model="cmdQuery"
                            placeholder="Ketik nama menu, nomor pesanan (TK-…), atau nama produk…"
                            class="flex-1 text-[13.5px] text-[#141816] outline-none bg-transparent placeholder:text-[#6c7570]"
                        >
                        <button type="button" @click="cmdOpen = false" class="text-[11px] font-medium text-[#58605b] px-1.5 py-0.5 rounded border border-black/10 cursor-pointer">Esc</button>
                    </div>
                    <div class="max-h-80 overflow-y-auto p-2 space-y-1">
                        <template x-if="cmdQuery.trim().length > 0 && ordersSearchBase">
                            <a :href="`${ordersSearchBase}?q=${encodeURIComponent(cmdQuery.trim())}`" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-[#ebf4ef] text-[13px] text-[#141816]">
                                <span class="font-medium">Cari pesanan "<span class="font-semibold text-[#135031]" x-text="cmdQuery.trim()"></span>"</span>
                                <span class="text-[11px] text-[#58605b]">Pesanan</span>
                            </a>
                        </template>
                        <template x-if="cmdQuery.trim().length > 0 && inventorySearchBase">
                            <a :href="`${inventorySearchBase}?q=${encodeURIComponent(cmdQuery.trim())}`" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-[#ebf4ef] text-[13px] text-[#141816]">
                                <span class="font-medium">Cari produk/SKU "<span class="font-semibold text-[#135031]" x-text="cmdQuery.trim()"></span>"</span>
                                <span class="text-[11px] text-[#58605b]">Stok Cabang</span>
                            </a>
                        </template>
                        <template x-for="item in filteredLinks" :key="item.url + item.label">
                            <a :href="item.url" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-[#f3f5f3] text-[13px] text-[#141816]">
                                <span class="font-medium" x-text="item.label"></span>
                                <span class="text-[11px] text-[#6c7570]" x-text="item.group"></span>
                            </a>
                        </template>
                        <template x-if="filteredLinks.length === 0 && cmdQuery.trim().length === 0">
                            <div class="py-6 text-center text-xs text-[#58605b]">Tidak ada menu ditemukan.</div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    @else
        @yield('body')
    @endif

    {{-- Admin Toast --}}
    <div
        x-data
        x-show="$store.toast.visible"
        x-cloak
        x-transition
        class="fixed bottom-5 right-5 z-50 bg-[#141816] text-white px-4 py-3 rounded-xl shadow-xl text-[12.5px] font-medium flex items-center gap-2.5"
    >
        <span class="w-2 h-2 rounded-full bg-[#34d399]"></span>
        <span x-text="$store.toast.message"></span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.oms-ledger-wrap').forEach((area) => {
                area.addEventListener('focusin', (event) => {
                    if (event.target.closest('td, th')) {
                        event.target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' });
                    }
                });
            });
        });
    </script>
</body>
</html>
