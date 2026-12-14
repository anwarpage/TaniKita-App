<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TaniKita OMS — Enterprise Store Management')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    @hasSection('admin_content')
        @php
            $staff = auth()->user();
            $navGroups = [
                [
                    'title' => 'Operasional',
                    'items' => [
                        ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Ringkasan Eksekutif', 'perm' => 'overview', 'icon' => 'lucide-layout-dashboard'],
                        ['route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'label' => 'Pesanan & Pembelian', 'perm' => 'orders', 'icon' => 'lucide-shopping-bag'],
                        ['route' => 'admin.inventory.index', 'pattern' => 'admin.inventory.*', 'label' => 'Produk, Stok & Mutasi', 'perm' => 'inventory', 'icon' => 'lucide-boxes'],
                    ],
                ],
                [
                    'title' => 'Layanan & Pertumbuhan',
                    'items' => [
                        ['route' => 'admin.tanibox.index', 'pattern' => 'admin.tanibox.*', 'label' => 'Langganan TaniBox', 'perm' => 'tanibox', 'icon' => 'lucide-package-check'],
                        ['route' => 'admin.b2b.index', 'pattern' => 'admin.b2b.*', 'label' => 'Mitra B2B & RFQ', 'perm' => 'b2b', 'icon' => 'lucide-building-2'],
                        ['route' => 'admin.customers.index', 'pattern' => 'admin.customers.*', 'label' => 'Pelanggan (CRM)', 'perm' => 'customers', 'icon' => 'lucide-users'],
                    ],
                ],
                [
                    'title' => 'Master & Organisasi',
                    'items' => [
                        ['route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'label' => 'Kategori Produk', 'perm' => 'master_data', 'icon' => 'lucide-tags'],
                        ['route' => 'admin.stores.index', 'pattern' => 'admin.stores.*', 'label' => 'Cabang & Zona Kirim', 'perm' => 'master_data', 'icon' => 'lucide-map-pinned'],
                        ['route' => 'admin.team.index', 'pattern' => 'admin.team.*', 'label' => 'Tim & Undangan Staff', 'perm' => 'team', 'icon' => 'lucide-user-cog'],
                        ['route' => 'admin.settings.payments', 'pattern' => 'admin.settings.*', 'label' => 'Midtrans & Webhook', 'perm' => 'settings', 'icon' => 'lucide-credit-card'],
                    ],
                ],
            ];
        @endphp

        <div class="min-h-screen flex" x-data="{ sidebarOpen: false }">
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>

            {{-- Enterprise Sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed lg:sticky lg:top-0 inset-y-0 left-0 z-50 w-64 h-screen bg-slate-950 text-slate-200 flex flex-col transition-transform duration-200 shrink-0"
            >
                <div class="h-16 px-5 flex items-center justify-between border-b border-white/10">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-7 h-7 rounded-lg">
                        <div>
                            <div class="text-sm font-extrabold text-white leading-none">Tani<span class="text-emerald-400">Kita</span> OMS</div>
                            <div class="text-[10px] font-semibold text-slate-400 mt-0.5">Enterprise Control Panel</div>
                        </div>
                    </a>
                    <button type="button" @click="sidebarOpen = false" aria-label="Tutup menu" class="lg:hidden text-slate-400 hover:text-white p-1">
                        <x-lucide-x class="w-5 h-5" />
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                    @foreach($navGroups as $group)
                        @php
                            $visibleItems = array_values(array_filter($group['items'], fn ($item) => $staff && $staff->hasPermission($item['perm'])));
                        @endphp
                        @if(! empty($visibleItems))
                            <div>
                                <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $group['title'] }}</div>
                                <div class="space-y-0.5">
                                    @foreach($visibleItems as $item)
                                        @php $active = request()->routeIs($item['pattern']); @endphp
                                        <a
                                            href="{{ route($item['route']) }}"
                                            class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition {{ $active ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-white/8 hover:text-white' }}"
                                        >
                                            <x-dynamic-component :component="$item['icon']" class="w-4 h-4 shrink-0 {{ $active ? 'text-white' : 'text-slate-400' }}" />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </nav>

                <div class="p-3.5 border-t border-white/10 bg-white/3 space-y-2.5">
                    <div class="flex items-center gap-2.5 px-1">
                        <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($staff->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white truncate">{{ $staff->name }}</div>
                            <div class="text-[10px] text-emerald-300 font-semibold truncate">{{ $staff->roleLabel() }}</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                        <a href="{{ route('home') }}" class="px-2.5 py-1.5 rounded-lg bg-white/8 hover:bg-white/15 inline-flex items-center justify-center gap-1 font-semibold text-slate-200">
                            <x-lucide-store class="w-3.5 h-3.5" />
                            <span>Toko</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 inline-flex items-center justify-center gap-1 text-rose-200 font-semibold cursor-pointer">
                                <x-lucide-log-out class="w-3.5 h-3.5" />
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main Content Shell --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" @click="sidebarOpen = true" aria-label="Buka navigasi" class="lg:hidden inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold text-slate-700">
                            <x-lucide-menu class="w-4 h-4" />
                            <span>Menu</span>
                        </button>
                        <div class="min-w-0">
                            <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">@yield('page_title', 'Panel Admin TaniKita')</h1>
                            @hasSection('page_subtitle')
                                <p class="text-[11px] text-slate-500 truncate">@yield('page_subtitle')</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @yield('topbar_actions')
                        <span class="hidden sm:inline-block px-2.5 py-1 rounded-full text-[11px] font-bold {{ $staff->roleEnum()->badgeClasses() }}">
                            {{ $staff->roleLabel() }}
                        </span>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-5">
                    @if(session('success'))
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-900">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-bold text-rose-900">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-900">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('admin_content')
                </main>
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
        class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white px-4 py-3 rounded-xl shadow-xl text-xs font-bold flex items-center gap-2.5"
    >
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="$store.toast.message"></span>
    </div>
</body>
</html>
