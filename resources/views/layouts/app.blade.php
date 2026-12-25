<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'TaniKita: Belanja Sayur Segar & Kebutuhan Harian Kalimantan Selatan')</title>
    <meta name="description" content="@yield('meta_description', 'Belanja sayur panen pagi, daging segar, susu Ultra Milk, minyak Bimoli, dan sembako harian dari jaringan TaniKita Group di seluruh Banjarbakula Kalimantan Selatan.')">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php
        $staffPreview = $isStaffPreview ?? (auth()->check() && auth()->user()->isStaff());
        $cartInit = (! $staffPreview && isset($initialCartPayload) && $initialCartPayload)
            ? $initialCartPayload
            : [
                'count' => 0,
                'original_subtotal' => 0,
                'subtotal' => 0,
                'savings' => 0,
                'delivery_fee' => 0,
                'free_delivery_min' => 100000,
                'free_delivery_remaining' => 100000,
                'total' => 0,
                'quantities' => [],
                'items' => [],
            ];
        $storesByRegion = collect($allStores ?? [])->groupBy(fn ($st) => $st->region ?: $st->city);
        $headerCategories = collect($navCategories ?? []);
        $ecosystemUnits = [
            [
                'name' => 'TaniKita',
                'desc' => 'Belanja sayur & kebutuhan harian',
                'route' => route('catalog'),
                'icon' => 'lucide-shopping-basket',
                'active' => request()->routeIs('home', 'catalog', 'product.*'),
            ],
            [
                'name' => 'TaniBox',
                'desc' => 'Paket langganan mingguan',
                'route' => route('tanibox.index'),
                'icon' => 'lucide-package-check',
                'active' => request()->routeIs('tanibox.*'),
            ],
            [
                'name' => 'TaniExpress',
                'desc' => 'Pengiriman cepat berpendingin',
                'route' => route('ecosystem.taniexpress'),
                'icon' => 'lucide-truck',
                'active' => request()->routeIs('ecosystem.taniexpress'),
            ],
            [
                'name' => 'TaniWarehouse',
                'desc' => 'Jaringan hub & cold storage',
                'route' => route('ecosystem.taniwarehouse'),
                'icon' => 'lucide-warehouse',
                'active' => request()->routeIs('ecosystem.taniwarehouse'),
            ],
            [
                'name' => 'TaniB2B',
                'desc' => 'Pasokan grosir kafe & resto',
                'route' => route('b2b.index'),
                'icon' => 'lucide-building-2',
                'active' => request()->routeIs('b2b.*'),
            ],
        ];
    @endphp
    <script>
        window.__TANIKITA_AUTH__ = @json(auth()->check() && ! $staffPreview);
        window.__TANIKITA_STAFF__ = @json($staffPreview);
        window.__TANIKITA_CART__ = @json($cartInit);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-[#171A18] antialiased pb-24 md:pb-0" x-data="{ storeModal: false, storeQuery: '', storeRegion: 'all' }">
    <a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-6 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[#1B6B42] focus:text-white focus:text-sm focus:font-bold">
        Langsung ke konten utama
    </a>

    {{-- Staff Preview Isolation Banner --}}
    @if($staffPreview)
        <div class="bg-[#171A18] text-white text-xs">
            <div class="tk-wrap py-2 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Mode Pratinjau Katalog · <strong>{{ auth()->user()->roleLabel() }}</strong> (transaksi belanja nonaktif).</span>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#1B6B42] hover:bg-[#22804f] text-white font-bold transition-colors">
                    <span>Kembali ke Admin OMS</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    @endif

    {{-- Sticky Header --}}
    <header class="sticky top-0 z-40 bg-white border-b border-[#171A18]/10">
        {{-- Top Utility Bar --}}
        <div class="bg-[#F6F7F5] border-b border-[#171A18]/8">
            <div class="tk-wrap h-9 flex items-center justify-between gap-4 text-xs">
                <div class="flex items-center gap-3 min-w-0">
                    @if(isset($activeStore) && $activeStore)
                        <button
                            type="button"
                            @click="storeModal = true"
                            class="inline-flex items-center gap-1.5 text-[#171A18] hover:text-[#1B6B42] transition-colors cursor-pointer truncate"
                        >
                            <x-lucide-map-pin class="w-3.5 h-3.5 text-[#1B6B42] shrink-0" />
                            <span class="hidden sm:inline text-[#58605B]">Dikirim dari</span>
                            <span class="font-bold truncate">{{ $activeStore->name }}</span>
                            <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] shrink-0" />
                        </button>
                    @endif

                    @if(! $staffPreview)
                        <div class="hidden sm:inline-flex items-center bg-white border border-[#171A18]/12 rounded-lg p-0.5 text-[11px] font-semibold shrink-0">
                            <button
                                type="button"
                                @click="$store.cart.setFulfillment('delivery')"
                                :class="$store.cart.fulfillment === 'delivery' ? 'bg-[#1B6B42] text-white font-bold' : 'text-[#58605B] hover:text-[#171A18]'"
                                class="px-2.5 py-0.5 rounded-md transition-colors cursor-pointer"
                            >Antar</button>
                            <button
                                type="button"
                                @click="$store.cart.setFulfillment('pickup')"
                                :class="$store.cart.fulfillment === 'pickup' ? 'bg-[#1B6B42] text-white font-bold' : 'text-[#58605B] hover:text-[#171A18]'"
                                class="px-2.5 py-0.5 rounded-md transition-colors cursor-pointer"
                            >Ambil Rp 0</button>
                        </div>
                    @endif
                </div>

                <nav aria-label="Navigasi layanan TaniKita Group" class="hidden md:flex items-center gap-5 text-xs font-medium text-[#58605B] shrink-0">
                    <a href="{{ route('about') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('about') ? 'text-[#1B6B42] font-bold' : '' }}">Tentang TaniKita</a>
                    <a href="{{ route('tanibox.index') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('tanibox.*') ? 'text-[#1B6B42] font-bold' : '' }}">TaniBox</a>
                    <a href="{{ route('b2b.index') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('b2b.*') ? 'text-[#1B6B42] font-bold' : '' }}">TaniB2B</a>
                    <a href="{{ route('stores.index') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('stores.*') ? 'text-[#1B6B42] font-bold' : '' }}">Lokasi Gerai</a>

                    <x-ui.dropdown align="right" width="w-64">
                        <x-slot:trigger>
                            <button type="button" class="inline-flex items-center gap-1 font-semibold text-[#171A18] hover:text-[#1B6B42] transition-colors cursor-pointer">
                                <span>TaniKita Group</span>
                                <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                            </button>
                        </x-slot:trigger>

                        <div class="p-1.5 space-y-0.5">
                            @foreach($ecosystemUnits as $unit)
                                <a
                                    href="{{ $unit['route'] }}"
                                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg transition-colors {{ $unit['active'] ? 'bg-[#EFF8F3] text-[#135031]' : 'hover:bg-[#F6F7F5] text-[#171A18]' }}"
                                >
                                    <span class="w-8 h-8 rounded-lg {{ $unit['active'] ? 'bg-[#1B6B42] text-white' : 'bg-[#F6F7F5] text-[#1B6B42]' }} flex items-center justify-center shrink-0">
                                        <x-dynamic-component :component="$unit['icon']" class="w-4 h-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold leading-tight">{{ $unit['name'] }}</div>
                                        <div class="text-[11px] text-[#58605B] mt-0.5 truncate">{{ $unit['desc'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </x-ui.dropdown>
                </nav>
            </div>
        </div>

        {{-- Main Navigation + Category Menu + Search Row --}}
        <div class="tk-wrap h-16 flex items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="" class="w-8 h-8 rounded-lg object-contain">
                    <span class="text-[20px] sm:text-[21px] font-extrabold tracking-[-0.03em] text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
                </a>

                {{-- Tokopedia / Blibli Style Category Dropdown --}}
                @if($headerCategories->isNotEmpty())
                    <div class="hidden lg:block">
                        <x-ui.dropdown align="left" width="w-[460px]">
                            <x-slot:trigger>
                                <button
                                    type="button"
                                    class="h-10 px-3 rounded-xl text-[13px] font-bold text-[#171A18] hover:bg-[#F6F7F5] hover:text-[#1B6B42] inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <x-lucide-layout-grid class="w-4 h-4 text-[#58605B]" />
                                    <span>Kategori</span>
                                    <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                                </button>
                            </x-slot:trigger>

                            <div class="p-3">
                                <div class="flex items-center justify-between pb-2.5 mb-2 border-b border-[#171A18]/8 px-1">
                                    <span class="text-xs font-extrabold text-[#171A18]">Belanja per Kategori</span>
                                    <a href="{{ route('catalog') }}" class="text-xs font-bold text-[#1B6B42] hover:underline">Lihat semua</a>
                                </div>
                                <div class="grid grid-cols-2 gap-1">
                                    @foreach($headerCategories as $cat)
                                        <a
                                            href="{{ route('catalog', ['kategori' => $cat->slug]) }}"
                                            class="px-2.5 py-2 rounded-lg text-xs font-semibold text-[#171A18] hover:bg-[#EFF8F3] hover:text-[#135031] transition-colors truncate"
                                        >
                                            {{ $cat->name }}
                                        </a>
                                    @endforeach
                                </div>
                                <div class="mt-2.5 pt-2.5 border-t border-[#171A18]/8 flex items-center justify-between px-1">
                                    <a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="text-xs font-bold text-[#C8322B] hover:underline">Tebus Segar Sore</a>
                                    <a href="{{ route('promo.show', '5-5-panen-raya') }}" class="text-xs font-bold text-[#1B6B42] hover:underline">Event 5.5 Panen Raya</a>
                                </div>
                            </div>
                        </x-ui.dropdown>
                    </div>
                @endif
            </div>

            {{-- Instant Search Bar --}}
            <div
                class="flex-1 max-w-2xl relative"
                x-data="{
                    q: @js(request('q', '')),
                    results: [],
                    open: false,
                    loading: false,
                    searched: false,
                    timer: null,
                    quickTerms: ['Tomat', 'Ayam Fillet', 'Ultra Milk', 'Bimoli', 'Beras', 'Salmon'],
                    clearQuery() {
                        this.q = '';
                        this.results = [];
                        this.searched = false;
                        this.$refs.searchInput?.focus();
                    },
                    fetchResults() {
                        clearTimeout(this.timer);
                        if (this.q.trim().length < 2) {
                            this.results = [];
                            this.loading = false;
                            this.searched = false;
                            return;
                        }
                        this.loading = true;
                        this.open = true;
                        this.timer = setTimeout(async () => {
                            try {
                                const res = await fetch('/api-web/search?q=' + encodeURIComponent(this.q.trim()));
                                const data = await res.json();
                                this.results = data.items || [];
                                this.searched = true;
                            } finally {
                                this.loading = false;
                            }
                        }, 180);
                    }
                }"
                @click.outside="open = false"
                @keydown.escape.window="open = false"
            >
                <form action="{{ route('catalog') }}" method="GET" class="relative flex items-center">
                    <label for="global-search" class="sr-only">Cari produk kebutuhan harian</label>
                    <x-lucide-search class="w-4 h-4 text-[#58605B] absolute left-3.5 pointer-events-none" />
                    <input
                        x-ref="searchInput"
                        id="global-search"
                        type="search"
                        name="q"
                        x-model="q"
                        @input="fetchResults()"
                        @focus="open = true"
                        autocomplete="off"
                        placeholder="Cari sayur segar, daging, susu, minyak goreng..."
                        class="w-full h-10 sm:h-11 pl-10 pr-9 text-[13px] sm:text-sm bg-[#F6F7F5] focus:bg-white border border-[#171A18]/12 focus:border-[#1B6B42] focus:ring-2 focus:ring-[#1B6B42]/12 rounded-xl outline-none transition"
                    >
                    <button
                        type="button"
                        x-show="q.length > 0"
                        x-cloak
                        @click="clearQuery()"
                        aria-label="Hapus pencarian"
                        class="absolute right-2.5 w-6 h-6 rounded-full hover:bg-[#171A18]/8 text-[#58605B] hover:text-[#171A18] flex items-center justify-center cursor-pointer"
                    >
                        <x-lucide-x class="w-3.5 h-3.5" />
                    </button>
                </form>

                {{-- Instant Search Popover --}}
                <div
                    x-show="open"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute left-0 right-0 mt-2 bg-white rounded-xl border border-[#171A18]/10 shadow-[0_12px_32px_rgba(23,26,24,0.12)] overflow-hidden z-50"
                >
                    <template x-if="q.trim().length < 2">
                        <div class="p-3.5">
                            <div class="text-xs font-bold text-[#58605B] mb-2">Pencarian populer</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="term in quickTerms" :key="term">
                                    <button
                                        type="button"
                                        @click="q = term; fetchResults()"
                                        class="px-3 py-1.5 rounded-lg bg-[#F6F7F5] hover:bg-[#EFF8F3] hover:text-[#135031] text-xs font-semibold text-[#171A18] transition cursor-pointer"
                                        x-text="term"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="q.trim().length >= 2 && loading">
                        <div class="p-4 text-xs text-[#58605B] flex items-center gap-2">
                            <span class="w-3.5 h-3.5 rounded-full border-2 border-[#1B6B42] border-t-transparent animate-spin"></span>
                            <span>Mencari di {{ $activeStore?->name }}...</span>
                        </div>
                    </template>

                    <template x-if="q.trim().length >= 2 && !loading && searched && results.length === 0">
                        <div class="p-4 text-xs text-[#58605B] flex items-center justify-between gap-2">
                            <span>Produk untuk "<strong class="text-[#171A18]" x-text="q"></strong>" tidak ditemukan.</span>
                            <a :href="'/katalog?q=' + encodeURIComponent(q.trim())" class="font-bold text-[#1B6B42] hover:underline shrink-0">Cari di katalog</a>
                        </div>
                    </template>

                    <div x-show="q.trim().length >= 2 && !loading && results.length > 0" class="divide-y divide-[#171A18]/8">
                        <template x-for="item in results" :key="item.id">
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-[#F6F7F5] transition-colors">
                                <a :href="`/produk/${item.slug}`" class="flex items-center gap-3 flex-1 min-w-0">
                                    <img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-lg object-cover bg-[#F6F7F5] shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-bold text-[#171A18] truncate" x-text="item.name"></div>
                                        <div class="text-xs text-[#58605B]">
                                            <span class="font-bold text-[#D45218]" x-text="$store.cart.rupiah(item.price)"></span>
                                            <span> · </span>
                                            <span x-text="item.unit"></span>
                                        </div>
                                    </div>
                                </a>
                                @if(! $staffPreview)
                                    <button
                                        type="button"
                                        @click="$store.cart.add(item.id, 1, item.variant_id)"
                                        class="tk-btn px-3 py-1.5 rounded-lg border border-[#1B6B42] text-[#1B6B42] hover:bg-[#1B6B42] hover:text-white text-xs font-bold cursor-pointer shrink-0"
                                    >+ Tambah</button>
                                @endif
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right Actions --}}
            <div class="hidden md:flex items-center gap-2 shrink-0">
                @if(! $staffPreview)
                    <button
                        type="button"
                        @click="$store.cart.openDrawer()"
                        class="tk-btn inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-[13px] font-bold cursor-pointer"
                    >
                        <x-lucide-shopping-cart class="w-4 h-4" />
                        <span class="tabular-nums" x-text="$store.cart.count > 0 ? $store.cart.rupiah($store.cart.subtotal) : 'Keranjang'">Keranjang</span>
                        <span x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count" class="min-w-5 h-5 px-1.5 rounded-full bg-white text-[#135031] text-[11px] font-extrabold inline-flex items-center justify-center"></span>
                    </button>
                @endif

                <span class="w-px h-6 bg-[#171A18]/12 mx-0.5"></span>

                @auth
                    <x-ui.dropdown align="right" width="w-56">
                        <x-slot:trigger>
                            <button type="button" class="inline-flex items-center gap-2 px-2.5 h-10 rounded-xl hover:bg-[#F6F7F5] text-[13px] font-bold text-[#171A18] transition cursor-pointer">
                                <span class="w-7 h-7 rounded-full bg-[#171A18] text-white text-xs font-bold inline-flex items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                                <span class="max-w-[90px] truncate">{{ explode(' ', auth()->user()->name)[0] }}</span>
                                <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                            </button>
                        </x-slot:trigger>

                        <div class="px-3.5 py-2.5 border-b border-[#171A18]/8">
                            <div class="font-bold text-[13px] text-[#171A18] truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-[#58605B] truncate">{{ auth()->user()->email }}</div>
                        </div>
                        <div class="p-1.5 text-[13px] space-y-0.5">
                            @if($staffPreview)
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg font-bold text-[#1B6B42] hover:bg-[#EFF8F3]">
                                    <x-lucide-layout-dashboard class="w-4 h-4" />
                                    <span>Buka Admin OMS</span>
                                </a>
                            @else
                                <a href="{{ route('account.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#171A18] hover:bg-[#F6F7F5]">
                                    <x-lucide-user class="w-4 h-4 text-[#58605B]" />
                                    <span>Akun &amp; Alamat</span>
                                </a>
                                <a href="{{ route('orders.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#171A18] hover:bg-[#F6F7F5]">
                                    <x-lucide-receipt class="w-4 h-4 text-[#58605B]" />
                                    <span>Pesanan Saya</span>
                                </a>
                                <a href="{{ route('account.subscriptions') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#171A18] hover:bg-[#F6F7F5]">
                                    <x-lucide-package-check class="w-4 h-4 text-[#58605B]" />
                                    <span>Langganan TaniBox</span>
                                </a>
                                <a href="{{ route('b2b.portal') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#171A18] hover:bg-[#F6F7F5]">
                                    <x-lucide-building-2 class="w-4 h-4 text-[#58605B]" />
                                    <span>Portal TaniB2B</span>
                                </a>
                                <a href="{{ route('cart.index') }}" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#171A18] hover:bg-[#F6F7F5]">
                                    <x-lucide-shopping-cart class="w-4 h-4 text-[#58605B]" />
                                    <span>Keranjang Belanja</span>
                                </a>
                            @endif
                        </div>
                        <div class="my-1 border-t border-[#171A18]/8"></div>
                        <div class="p-1.5">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] font-semibold text-[#C8322B] hover:bg-rose-50 cursor-pointer">
                                    <x-lucide-log-out class="w-4 h-4" />
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </x-ui.dropdown>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 h-10 inline-flex items-center rounded-xl border border-[#1B6B42] text-[#1B6B42] hover:bg-[#EFF8F3] text-[13px] font-bold transition-colors">Masuk</a>
                    <a href="{{ route('register') }}" class="px-3.5 h-10 inline-flex items-center rounded-xl bg-[#171A18] hover:bg-black text-white text-[13px] font-bold transition-colors">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Alerts --}}
    @if(session('success') || session('error'))
        <div class="tk-wrap pt-4">
            @if(session('success'))
                <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 px-4 py-3 text-xs sm:text-sm font-semibold text-[#135031]">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-900">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    <main id="top" class="flex-1">
        @yield('content')
    </main>

    {{-- Storefront Footer --}}
    <footer class="bg-white border-t border-[#171A18]/10 mt-16">
        <div class="tk-wrap py-12">
            <div class="grid grid-cols-2 md:grid-cols-12 gap-x-8 gap-y-10 text-[13px]">
                {{-- Col 1: TaniKita --}}
                <div class="col-span-1 md:col-span-2">
                    <h3 class="font-bold text-[#171A18] mb-4">TaniKita</h3>
                    <ul class="space-y-2.5 text-[#58605B]">
                        <li><a href="{{ route('about') }}" class="hover:text-[#1B6B42] transition-colors">Tentang TaniKita</a></li>
                        <li><a href="{{ route('home') }}" class="hover:text-[#1B6B42] transition-colors">TaniKita Store</a></li>
                        <li><a href="{{ route('tanibox.index') }}" class="hover:text-[#1B6B42] transition-colors">TaniBox</a></li>
                        <li><a href="{{ route('b2b.index') }}" class="hover:text-[#1B6B42] transition-colors">TaniB2B</a></li>
                        <li><a href="{{ route('ecosystem.taniexpress') }}" class="hover:text-[#1B6B42] transition-colors">TaniExpress</a></li>
                        <li><a href="{{ route('ecosystem.taniwarehouse') }}" class="hover:text-[#1B6B42] transition-colors">TaniWarehouse</a></li>
                        <li><a href="{{ route('stores.index') }}" class="hover:text-[#1B6B42] transition-colors">Lokasi Gerai</a></li>
                    </ul>
                </div>

                {{-- Col 2: Belanja --}}
                <div class="col-span-1 md:col-span-2">
                    <h3 class="font-bold text-[#171A18] mb-4">Belanja</h3>
                    <ul class="space-y-2.5 text-[#58605B]">
                        <li><a href="{{ route('catalog') }}" class="hover:text-[#1B6B42] transition-colors">Semua Produk</a></li>
                        <li><a href="{{ route('catalog', ['lapis' => 'fresh']) }}" class="hover:text-[#1B6B42] transition-colors">Sayur &amp; Protein Segar</a></li>
                        <li><a href="{{ route('catalog', ['lapis' => 'daily_needs']) }}" class="hover:text-[#1B6B42] transition-colors">Sembako Harian</a></li>
                        <li><a href="{{ route('promo.show', '5-5-panen-raya') }}" class="hover:text-[#1B6B42] transition-colors">Event 5.5 Panen Raya</a></li>
                        <li><a href="{{ route('promo.show', '11-11-festival-pangan') }}" class="hover:text-[#1B6B42] transition-colors">Event 11.11 Festival Pangan</a></li>
                        <li><a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="hover:text-[#C8322B] transition-colors">Tebus Segar Sore</a></li>
                    </ul>
                </div>

                {{-- Col 3: Bantuan & Kantor Pusat --}}
                <div class="col-span-2 sm:col-span-1 md:col-span-3">
                    <h3 class="font-bold text-[#171A18] mb-4">Bantuan &amp; Layanan</h3>
                    <ul class="space-y-2.5 text-[#58605B]">
                        <li><a href="{{ auth()->check() && ! $staffPreview ? route('orders.index') : route('login') }}" class="hover:text-[#1B6B42] transition-colors">Lacak Pesanan</a></li>
                        <li><a href="{{ route('ecosystem.taniexpress') }}#simulator-ml" class="hover:text-[#1B6B42] transition-colors">Cek Estimasi Ongkir</a></li>
                        <li><a href="{{ route('ecosystem.taniwarehouse') }}" class="hover:text-[#1B6B42] transition-colors">Standar Cold Chain 4°C</a></li>
                        <li><a href="{{ route('b2b.index') }}#form-rfq" class="hover:text-[#1B6B42] transition-colors">Penawaran Grosir (RFQ)</a></li>
                        <li><a href="{{ route('about') }}#kantor-pusat" class="hover:text-[#1B6B42] transition-colors">Kantor Pusat</a></li>
                    </ul>

                    <div class="mt-6 text-xs text-[#58605B] leading-relaxed">
                        <div class="font-semibold text-[#171A18]">Layanan Pelanggan</div>
                        <div class="mt-0.5">0511-3304512 · cs@tanikita.id</div>
                        <div>Setiap hari, 07.00–21.00 WITA</div>
                    </div>
                </div>

                {{-- Col 4: Pembayaran, Pengiriman & Legal --}}
                <div class="col-span-2 sm:col-span-1 md:col-span-5 space-y-6">
                    <div>
                        <h3 class="font-bold text-[#171A18] mb-3.5">Pembayaran</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach([
                                'qris.svg' => 'QRIS',
                                'gopay.svg' => 'GoPay',
                                'shopeepay.svg' => 'ShopeePay',
                                'bca.svg' => 'BCA',
                                'bni.svg' => 'BNI',
                                'bri.svg' => 'BRI',
                                'mandiri.svg' => 'Mandiri',
                                'permata.svg' => 'PermataBank',
                            ] as $file => $label)
                                <div class="h-7 px-2 rounded-md border border-[#171A18]/8 bg-[#FAFBF9] flex items-center justify-center">
                                    <img src="{{ asset('images/payments/'.$file) }}" alt="{{ $label }}" loading="lazy" class="h-3.5 max-w-[48px] object-contain">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <h3 class="font-bold text-[#171A18] mb-2.5">Pengiriman</h3>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#58605B]">
                            <a href="{{ route('ecosystem.taniexpress') }}" class="font-semibold text-[#171A18] hover:text-[#1B6B42] transition-colors">TaniExpress</a>
                            <span class="text-[#171A18]/20">·</span>
                            <span>GoSend</span>
                            <span class="text-[#171A18]/20">·</span>
                            <span>GrabExpress</span>
                            <span class="text-[#171A18]/20">·</span>
                            <span>Paxel</span>
                            <span class="text-[#171A18]/20">·</span>
                            <span>Lalamove</span>
                        </div>
                    </div>

                    <div class="text-xs text-[#58605B] leading-relaxed">
                        <div class="font-semibold text-[#171A18]">Kantor Pusat TaniKita Group</div>
                        <div class="mt-0.5">Gedung TaniKita HQ, Jl. A. Yani KM 4,5, Banjarmasin Timur, Kota Banjarmasin, Kalimantan Selatan 70235</div>
                    </div>
                </div>
            </div>

            {{-- Clean Single Bottom Hairline --}}
            <div class="mt-10 pt-6 border-t border-[#171A18]/8 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#58605B]">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-extrabold text-sm tracking-[-0.02em] text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
                    <span class="text-[#171A18]/20">|</span>
                    <span>&copy; {{ date('Y') }} PT TaniKita Hasil Nusantara (TaniKita Group)</span>
                </div>
                <div>Banjarbakula, Kalimantan Selatan · Pembayaran diproses melalui Midtrans</div>
            </div>
        </div>
    </footer>

    {{-- Floating Cart Bar on Mobile (Customer Only) --}}
    @if(! $staffPreview && ! request()->routeIs('cart.*') && ! request()->routeIs('checkout.*'))
        <div x-show="$store.cart.count > 0 && !$store.cart.drawerOpen" x-cloak class="md:hidden fixed bottom-16 inset-x-3 z-30">
            <button type="button" @click="$store.cart.drawerOpen = true" class="w-full bg-[#1B6B42] text-white rounded-2xl px-4 py-3 shadow-lg flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 text-left">
                    <span class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center font-extrabold text-xs" x-text="$store.cart.count"></span>
                    <div class="leading-tight">
                        <div class="text-[11px] text-emerald-100" x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai (Rp 0)' : 'Antar TaniExpress'"></div>
                        <div class="text-sm font-extrabold tabular-nums" x-text="$store.cart.rupiah($store.cart.subtotal)"></div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 text-xs font-bold bg-white text-[#135031] px-3 py-1.5 rounded-xl">
                    <span>Keranjang</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </span>
            </button>
        </div>
    @endif

    {{-- Mobile Bottom Navigation --}}
    @if(! request()->routeIs('checkout.*'))
        <nav aria-label="Navigasi seluler" class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#171A18]/10 px-2 py-1.5 flex items-center justify-around">
            <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('home') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
                <x-lucide-home class="w-5 h-5" />
                <span>Beranda</span>
            </a>
            <a href="{{ route('catalog') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('catalog') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
                <x-lucide-layout-grid class="w-5 h-5" />
                <span>Katalog</span>
            </a>
            <a href="{{ route('tanibox.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('tanibox.*') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
                <x-lucide-package class="w-5 h-5" />
                <span>TaniBox</span>
            </a>
            <a href="{{ route('b2b.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('b2b.*') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
                <x-lucide-building-2 class="w-5 h-5" />
                <span>B2B</span>
            </a>
            <a href="{{ auth()->check() ? ($staffPreview ? route('admin.dashboard') : route('account.index')) : route('login') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('account.*', 'orders.*') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
                <x-lucide-user class="w-5 h-5" />
                <span>{{ auth()->check() ? ($staffPreview ? 'Admin' : 'Akun') : 'Masuk' }}</span>
            </a>
        </nav>
    @endif

    {{-- Slide-Over Cart Drawer (Customer Only) --}}
    @if(! $staffPreview)
        <x-ui.drawer show="$store.cart.drawerOpen">
            <x-slot:header>
                <div class="min-w-0">
                    <h2 class="text-base font-extrabold text-[#171A18]">Keranjang (<span x-text="$store.cart.count"></span>)</h2>
                    <p class="text-xs text-[#58605B] truncate">{{ $activeStore?->name }} · <span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai (Rp 0)' : 'Antar TaniExpress'"></span></p>
                </div>
            </x-slot:header>

            <x-slot:subheader>
                <div class="px-5 py-3 bg-[#F6F7F5] border-b border-[#171A18]/8" x-show="$store.cart.count > 0 && $store.cart.fulfillment === 'delivery'">
                    <div class="text-xs font-medium text-[#171A18] mb-1.5">
                        <template x-if="$store.cart.free_delivery_remaining > 0">
                            <span>Tambah <strong class="text-[#1B6B42]" x-text="$store.cart.rupiah($store.cart.free_delivery_remaining)"></strong> lagi untuk <strong>Subsidi Ongkir s/d Rp 15.000</strong></span>
                        </template>
                        <template x-if="$store.cart.free_delivery_remaining <= 0">
                            <span class="font-bold text-[#1B6B42]">Subsidi Ongkir TaniExpress s/d Rp 15.000 aktif (dihitung di Checkout)!</span>
                        </template>
                    </div>
                    <div class="w-full h-1.5 bg-[#171A18]/10 rounded-full overflow-hidden">
                        <div class="h-full bg-[#1B6B42] rounded-full transition-all duration-300" :style="`width: ${$store.cart.freeProgressPercent()}%`"></div>
                    </div>
                </div>
            </x-slot:subheader>

            <div class="px-5 py-4 divide-y divide-[#171A18]/8">
                <template x-if="$store.cart.items.length === 0">
                    <div class="py-16 text-center">
                        <p class="text-sm font-bold text-[#171A18]">Keranjang masih kosong</p>
                        <p class="text-xs text-[#58605B] mt-1">Pilih sayur segar, buah, atau sembako harian untuk mulai belanja.</p>
                    </div>
                </template>

                <template x-for="item in $store.cart.items" :key="item.key">
                    <div class="py-3.5 flex items-center gap-3.5">
                        <img :src="item.image" :alt="item.name" class="w-14 h-14 rounded-xl object-cover bg-[#F6F7F5] shrink-0">
                        <div class="flex-1 min-w-0">
                            <a :href="`/produk/${item.slug}`" class="text-[13px] font-bold text-[#171A18] line-clamp-1 hover:text-[#1B6B42]" x-text="item.name"></a>
                            <div class="text-[11px] text-[#58605B]" x-text="`${item.unit} · ${item.total_measurement}`"></div>
                            <div class="mt-1 flex items-center gap-1.5">
                                <span class="text-[13px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(item.unit_price)"></span>
                                <template x-if="item.unit_price < item.original_price">
                                    <span class="text-[11px] text-[#58605B]/70 line-through tabular-nums" x-text="$store.cart.rupiah(item.original_price)"></span>
                                </template>
                            </div>
                        </div>
                        <div class="inline-flex items-center rounded-lg border border-[#171A18]/15 bg-white">
                            <button type="button" aria-label="Kurangi" @click="$store.cart.setQty(item.id, item.quantity - 1, item.variant_id)" class="w-7 h-7 flex items-center justify-center text-sm font-bold text-[#171A18] cursor-pointer">−</button>
                            <span class="w-6 text-center text-xs font-extrabold tabular-nums" x-text="item.quantity"></span>
                            <button type="button" aria-label="Tambah" @click="$store.cart.setQty(item.id, item.quantity + 1, item.variant_id)" class="w-7 h-7 flex items-center justify-center text-sm font-bold text-[#1B6B42] cursor-pointer">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <x-slot:footer>
                <div class="space-y-2.5" x-show="$store.cart.count > 0">
                    <div class="space-y-1.5 text-xs">
                        <div class="flex items-center justify-between text-[#58605B]">
                            <span x-text="$store.cart.savings > 0 ? 'Total Harga Produk' : 'Subtotal Produk'"></span>
                            <span class="font-bold text-[#171A18] tabular-nums" x-text="$store.cart.rupiah($store.cart.savings > 0 ? $store.cart.original_subtotal : $store.cart.subtotal)"></span>
                        </div>
                        <template x-if="$store.cart.savings > 0">
                            <div class="flex items-center justify-between text-[#C8322B] font-semibold">
                                <span>Diskon Promo Produk</span>
                                <span class="tabular-nums" x-text="`− ${$store.cart.rupiah($store.cart.savings)}`"></span>
                            </div>
                        </template>
                        <div class="flex items-center justify-between text-[#58605B]">
                            <span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai' : 'Estimasi TaniExpress'"></span>
                            <span class="font-bold tabular-nums" :class="$store.cart.effectiveDeliveryFee() === 0 ? 'text-[#1B6B42]' : 'text-[#171A18]'" x-text="$store.cart.fulfillment === 'pickup' ? 'GRATIS' : ($store.cart.effectiveDeliveryFee() === 0 ? 'Subsidi s/d Rp 15rb' : $store.cart.rupiah($store.cart.effectiveDeliveryFee()))"></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-sm font-extrabold text-[#171A18] pt-2 border-t border-[#171A18]/8">
                        <span>Estimasi Total</span>
                        <span class="text-[#D45218] tabular-nums" x-text="$store.cart.rupiah($store.cart.effectiveTotal())"></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <a href="{{ route('cart.index') }}" class="col-span-1 py-3 rounded-xl border border-[#171A18]/15 hover:border-[#1B6B42] inline-flex items-center justify-center text-xs font-extrabold text-[#171A18]">
                            Detail
                        </a>
                        <a href="{{ route('checkout.index') }}" class="col-span-2 py-3 rounded-xl bg-[#1B6B42] hover:bg-[#135031] inline-flex items-center justify-center gap-1.5 text-xs font-extrabold text-white transition">
                            <span>Lanjut Checkout</span>
                            <x-lucide-arrow-right class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </x-slot:footer>
        </x-ui.drawer>
    @endif

    {{-- Store Switcher Modal --}}
    <x-ui.modal
        show="storeModal"
        title="Pilih Gerai TaniKita ({{ count($allStores ?? []) }})"
        subtitle="Stok dan tarif pengiriman TaniExpress menyesuaikan gerai pilihan Anda."
        maxWidth="lg"
    >
        <div class="px-5 pt-4 pb-3 border-b border-[#171A18]/8 space-y-2.5 sticky top-0 bg-white z-10">
            <div class="relative">
                <x-lucide-search class="w-3.5 h-3.5 text-[#58605B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    type="search"
                    x-model="storeQuery"
                    placeholder="Cari nama gerai atau alamat..."
                    class="w-full h-9 pl-8 pr-3 rounded-xl border border-[#171A18]/15 bg-[#F6F7F5] focus:bg-white text-xs outline-none focus:border-[#1B6B42]"
                >
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    type="button"
                    @click="storeRegion = 'all'"
                    :class="storeRegion === 'all' ? 'bg-[#171A18] text-white' : 'bg-[#F4F6F5] text-[#58605B] hover:text-[#171A18]'"
                    class="px-2.5 h-7 rounded-lg text-[11px] font-bold shrink-0 cursor-pointer transition"
                >Semua</button>
                @foreach($storesByRegion->keys() as $regName)
                    <button
                        type="button"
                        @click="storeRegion = @js($regName)"
                        :class="storeRegion === @js($regName) ? 'bg-[#1B6B42] text-white' : 'bg-[#F4F6F5] text-[#58605B] hover:text-[#171A18]'"
                        class="px-2.5 h-7 rounded-lg text-[11px] font-bold shrink-0 cursor-pointer transition"
                    >{{ $regName }}</button>
                @endforeach
            </div>
        </div>

        <div class="p-4 space-y-2.5">
            @foreach($allStores ?? [] as $st)
                @php
                    $stRegion = $st->region ?: $st->city;
                    $searchText = strtolower($st->name.' '.$st->address.' '.$stRegion);
                @endphp
                <form
                    action="{{ route('store.switch') }}"
                    method="POST"
                    x-show="(storeRegion === 'all' || storeRegion === @js($stRegion)) && (!storeQuery.trim() || @js($searchText).includes(storeQuery.trim().toLowerCase()))"
                >
                    @csrf
                    <input type="hidden" name="store_id" value="{{ $st->id }}">
                    <button type="submit" class="w-full text-left p-3.5 rounded-xl border transition-colors cursor-pointer {{ ($activeStore?->id === $st->id) ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/12 hover:border-[#1B6B42]/50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-semibold text-[#58605B] bg-[#F4F6F5] px-2 py-0.5 rounded">{{ $stRegion }}</span>
                                    @if($st->is_hub)
                                        <span class="text-[11px] font-bold text-[#135031] bg-[#EFF8F3] px-2 py-0.5 rounded">Hub Utama</span>
                                    @endif
                                </div>
                                <div class="font-bold text-[#171A18] text-sm mt-1">{{ $st->name }}</div>
                                <p class="text-xs text-[#58605B] mt-0.5 line-clamp-2">{{ $st->address }}</p>
                                <div class="text-[11px] font-semibold text-[#1B6B42] mt-1">{{ $st->opening_hours }} · Gratis ongkir min. Rp {{ number_format($st->free_delivery_min, 0, ',', '.') }}</div>
                            </div>
                            @if($activeStore?->id === $st->id)
                                <span class="px-2 py-0.5 rounded-md bg-[#1B6B42] text-white text-[11px] font-bold shrink-0">Aktif</span>
                            @endif
                        </div>
                    </button>
                </form>
            @endforeach
        </div>

        <x-slot:footer>
            <div class="flex items-center justify-between text-xs">
                <span class="text-[#58605B]">Lihat radius &amp; peta lengkap?</span>
                <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 font-extrabold text-[#1B6B42] hover:underline">
                    <span>Buka Peta Gerai</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </a>
            </div>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Auth Prompt Modal --}}
    <x-ui.modal show="$store.cart.authModalOpen" maxWidth="sm" :mobileSheet="false">
        <div class="p-6 text-center">
            <div class="w-11 h-11 rounded-2xl bg-[#EFF8F3] text-[#1B6B42] flex items-center justify-center mx-auto mb-3">
                <x-lucide-shopping-bag class="w-5 h-5" />
            </div>
            <h3 class="text-base font-extrabold text-[#171A18]">Masuk untuk Mulai Belanja</h3>
            <p class="text-xs text-[#58605B] mt-1.5 leading-relaxed">
                Masuk dengan akun pelanggan TaniKita agar keranjang, voucher, alamat, dan pesanan Anda tersimpan aman.
            </p>
            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <a href="{{ route('login') }}" class="h-10 inline-flex items-center justify-center rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold transition">Masuk</a>
                <a href="{{ route('register') }}" class="h-10 inline-flex items-center justify-center rounded-xl border border-[#171A18]/15 hover:border-[#171A18]/35 text-[#171A18] text-xs font-extrabold transition">Daftar</a>
            </div>
        </div>
    </x-ui.modal>

    {{-- Global Toast --}}
    <div x-data x-show="$store.toast.visible" x-cloak x-transition class="fixed bottom-20 md:bottom-6 right-4 sm:right-6 z-50 bg-[#171A18] text-white px-4 py-3 rounded-xl shadow-xl text-xs font-bold flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="$store.toast.message"></span>
    </div>

    @stack('scripts')
</body>
</html>
