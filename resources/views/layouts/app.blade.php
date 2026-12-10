<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'TaniKita: Belanja Sayur Segar & Kebutuhan Harian Kalimantan Selatan')</title>
    <meta name="description" content="@yield('meta_description', 'Belanja sayur panen pagi, daging segar, susu Ultra Milk, minyak Bimoli, dan sembako harian dari gerai TaniKita terdekat di Banjarmasin, Banjarbaru, dan Martapura.')">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php
        $cartInit = $initialCartPayload ?? [
            'count' => 0,
            'subtotal' => 0,
            'savings' => 0,
            'delivery_fee' => 0,
            'free_delivery_min' => 100000,
            'free_delivery_remaining' => 100000,
            'total' => 0,
            'quantities' => [],
            'items' => [],
        ];
    @endphp
    <script>
        window.__TANIKITA_AUTH__ = @json(auth()->check());
        window.__TANIKITA_CART__ = @json($cartInit);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-[#171A18] antialiased pb-24 md:pb-0" x-data="{ storeModal: false }">
    <a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-6 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[#1B6B42] focus:text-white focus:text-sm focus:font-bold">
        Langsung ke konten utama
    </a>

    {{-- Opaque Architectural Header (tasteskill 2.5 + Segari Location & Search Bar) --}}
    <header class="sticky top-0 z-40 bg-white border-b border-[#171A18]/10">
        {{-- Subtle Store & Fulfillment Row --}}
        <div class="bg-[#F6F7F5] border-b border-[#171A18]/8">
            <div class="tk-wrap h-10 flex items-center justify-between gap-4 text-[13px]">
                <div class="flex items-center gap-3 min-w-0">
                    @if(isset($activeStore) && $activeStore)
                        <button
                            type="button"
                            @click="storeModal = true"
                            class="inline-flex items-center gap-1.5 text-[#171A18] hover:text-[#1B6B42] transition-colors cursor-pointer truncate"
                        >
                            <svg class="w-4 h-4 text-[#1B6B42] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                            <span class="text-[#58605B] hidden sm:inline">Dikirim dari</span>
                            <span class="font-bold truncate">{{ $activeStore->name }}</span>
                            <span class="hidden md:inline text-[#58605B]">· Hari ini 60–90 mnt tiba</span>
                            <svg class="w-3.5 h-3.5 text-[#58605B] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                    @endif

                    <div class="hidden sm:inline-flex items-center bg-white border border-[#171A18]/12 rounded-lg p-0.5 text-[12px] font-semibold shrink-0">
                        <button
                            type="button"
                            @click="$store.cart.setFulfillment('delivery')"
                            :class="$store.cart.fulfillment === 'delivery' ? 'bg-[#1B6B42] text-white' : 'text-[#58605B] hover:text-[#171A18]'"
                            class="px-2.5 py-0.5 rounded-md transition-colors cursor-pointer"
                        >Antar</button>
                        <button
                            type="button"
                            @click="$store.cart.setFulfillment('pickup')"
                            :class="$store.cart.fulfillment === 'pickup' ? 'bg-[#1B6B42] text-white' : 'text-[#58605B] hover:text-[#171A18]'"
                            class="px-2.5 py-0.5 rounded-md transition-colors cursor-pointer"
                        >Ambil Rp 0</button>
                    </div>
                </div>

                <nav aria-label="Tautan layanan" class="hidden md:flex items-center gap-5 text-[13px] font-medium text-[#58605B] shrink-0">
                    <a href="{{ route('subscriptions.index') }}" class="hover:text-[#171A18] transition-colors">Kotak Panen</a>
                    <a href="{{ route('home') }}#gerai-cabang" class="hover:text-[#171A18] transition-colors">Gerai &amp; B2B</a>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-[#1B6B42] font-bold hover:underline">Admin OMS</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </div>

        {{-- Main Navigation + Search Row --}}
        <div class="tk-wrap h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <img src="{{ asset('images/brand/favicon.png') }}" alt="" class="w-8 h-8 rounded-lg object-contain">
                <span class="text-[21px] font-extrabold tracking-[-0.03em] text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
            </a>

            {{-- Segari-style Clean Pill Search --}}
            <div
                class="flex-1 max-w-xl relative"
                x-data="{
                    q: @js(request('q', '')),
                    results: [],
                    open: false,
                    timer: null,
                    fetchResults() {
                        clearTimeout(this.timer);
                        if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
                        this.timer = setTimeout(async () => {
                            const res = await fetch('/api-web/search?q=' + encodeURIComponent(this.q.trim()));
                            const data = await res.json();
                            this.results = data.items || [];
                            this.open = true;
                        }, 180);
                    }
                }"
                @click.outside="open = false"
            >
                <form action="{{ route('catalog') }}" method="GET" class="relative flex items-center">
                    <label for="global-search" class="sr-only">Cari produk kebutuhan harian</label>
                    <svg class="w-4 h-4 text-[#58605B] absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input
                        id="global-search"
                        type="search"
                        name="q"
                        x-model="q"
                        @input="fetchResults()"
                        @focus="if(results.length) open = true"
                        autocomplete="off"
                        placeholder="Cari sayur, Ultra Milk, beras..."
                        class="w-full h-11 pl-10 pr-4 text-[14px] bg-[#F6F7F5] focus:bg-white border border-[#171A18]/10 focus:border-[#1B6B42] rounded-full outline-none transition-colors"
                    >
                </form>

                {{-- Instant Search Dropdown --}}
                <div x-show="open && results.length > 0" x-cloak class="absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-[#171A18]/12 shadow-lg overflow-hidden z-50">
                    <div class="divide-y divide-[#171A18]/8">
                        <template x-for="item in results" :key="item.id">
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-[#F6F7F5] transition-colors">
                                <a :href="`/produk/${item.slug}`" class="flex items-center gap-3 flex-1 min-w-0">
                                    <img :src="item.image" :alt="item.name" class="w-11 h-11 rounded-lg object-cover bg-[#F6F7F5] shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-bold text-[#171A18] truncate" x-text="item.name"></div>
                                        <div class="text-[12px] text-[#58605B]">
                                            <span class="font-bold text-[#D45218]" x-text="$store.cart.rupiah(item.price)"></span>
                                            <span> · </span>
                                            <span x-text="item.unit"></span>
                                        </div>
                                    </div>
                                </a>
                                <button
                                    type="button"
                                    @click="$store.cart.add(item.id, 1)"
                                    class="tk-btn px-3 py-1.5 rounded-lg border border-[#1B6B42] text-[#1B6B42] hover:bg-[#EFF8F3] text-[12px] font-bold cursor-pointer shrink-0"
                                >+ Keranjang</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right Actions --}}
            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                <a
                    href="{{ route('catalog') }}"
                    @if(request()->routeIs('catalog')) aria-current="page" @endif
                    class="px-3.5 h-11 inline-flex items-center text-[14px] font-semibold rounded-xl {{ request()->routeIs('catalog') ? 'text-[#135031] bg-[#EFF8F3]' : 'text-[#171A18] hover:bg-[#F6F7F5]' }} transition-colors"
                >
                    Katalog
                </a>

                <button
                    type="button"
                    @click="$store.cart.openDrawer()"
                    class="tk-btn inline-flex items-center gap-2 px-4 h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-[14px] font-bold cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    <span class="tabular-nums" x-text="$store.cart.count > 0 ? $store.cart.rupiah($store.cart.subtotal) : 'Keranjang'">Keranjang</span>
                    <span x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count" class="min-w-5 h-5 px-1.5 rounded-full bg-white text-[#135031] text-[11px] font-extrabold inline-flex items-center justify-center"></span>
                </button>

                @auth
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="inline-flex items-center gap-2 px-3 h-11 rounded-xl border border-[#171A18]/12 hover:border-[#171A18]/25 text-[14px] font-semibold text-[#171A18] cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#171A18] text-white text-[11px] font-bold inline-flex items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="max-w-[88px] truncate">{{ explode(' ', auth()->user()->name)[0] }}</span>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-56 bg-white rounded-xl border border-[#171A18]/12 shadow-lg py-1.5 z-50 text-[13px]">
                            <div class="px-4 py-2 border-b border-[#171A18]/8">
                                <div class="font-bold text-[#171A18] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-[#58605B] truncate">{{ auth()->user()->email }}</div>
                            </div>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 font-bold text-[#1B6B42] hover:bg-[#EFF8F3]">Dashboard Admin OMS</a>
                            @endif
                            <a href="{{ route('account.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Pengaturan Akun &amp; Profil</a>
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Riwayat Pembelian</a>
                            <a href="{{ route('orders.index', ['tab' => 'unpaid']) }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Status Pembayaran</a>
                            <a href="{{ route('orders.index', ['tab' => 'shipping']) }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Status Pengantaran</a>
                            <a href="{{ route('account.subscriptions') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Langganan Kotak Panen</a>
                            <a href="{{ route('cart.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Halaman Keranjang</a>
                            <div class="my-1 border-t border-[#171A18]/8"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-[#C8322B] hover:bg-rose-50 cursor-pointer">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="tk-btn px-4 h-11 inline-flex items-center rounded-xl border border-[#171A18]/15 hover:border-[#171A18]/35 text-[14px] font-bold text-[#171A18]">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Alerts --}}
    @if(session('success') || session('error'))
        <div class="tk-wrap pt-4">
            @if(session('success'))
                <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 px-4 py-3 text-sm font-semibold text-[#135031]">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-900">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    <main id="top" class="flex-1">
        @yield('content')
    </main>

    {{-- Architectural Retail Footer --}}
    <footer class="bg-[#F6F7F5] border-t border-[#171A18]/10 mt-16">
        <div class="tk-wrap py-12 grid grid-cols-1 md:grid-cols-12 gap-8">
            <div class="md:col-span-5">
                <div class="flex items-center gap-2.5 mb-3">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="" class="w-7 h-7 rounded-md">
                    <span class="text-lg font-extrabold tracking-tight text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
                </div>
                <p class="text-[14px] text-[#58605B] max-w-sm leading-relaxed">
                    Gerai bahan pangan segar dan kebutuhan rumah tangga harian di Kalimantan Selatan. Panen petani mitra lokal, rantai dingin terjaga, dan pengiriman 90 menit.
                </p>
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @foreach(['qris.png' => 'QRIS', 'gopay.png' => 'GoPay', 'bca.png' => 'BCA', 'bni.png' => 'BNI', 'bri.png' => 'BRI'] as $file => $label)
                        <div class="bg-white border border-[#171A18]/10 rounded-lg px-2.5 py-1.5 h-8 flex items-center justify-center">
                            <img src="{{ asset('images/payments/'.$file) }}" alt="{{ $label }}" class="h-3.5 object-contain">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="md:col-span-3">
                <h3 class="text-[13px] font-bold text-[#171A18] mb-3">Kategori Belanja</h3>
                <ul class="space-y-2 text-[14px] text-[#58605B]">
                    <li><a href="{{ route('catalog', ['kategori' => 'sayuran']) }}" class="hover:text-[#1B6B42]">Sayuran &amp; Buah Segar</a></li>
                    <li><a href="{{ route('catalog', ['kategori' => 'daging-unggas']) }}" class="hover:text-[#1B6B42]">Daging, Unggas &amp; Seafood</a></li>
                    <li><a href="{{ route('catalog', ['kategori' => 'susu-olahan']) }}" class="hover:text-[#1B6B42]">Susu &amp; Produk Dairy</a></li>
                    <li><a href="{{ route('catalog', ['kategori' => 'sembako-minyak']) }}" class="hover:text-[#1B6B42]">Sembako, Minyak &amp; Beras</a></li>
                    <li><a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="hover:text-[#C8322B]">Promo Tebus Segar Sore</a></li>
                    <li><a href="{{ route('subscriptions.index') }}" class="hover:text-[#1B6B42]">Kotak Panen Mingguan</a></li>
                </ul>
            </div>

            <div class="md:col-span-4">
                <h3 class="text-[13px] font-bold text-[#171A18] mb-3">Lokasi Gerai TaniKita</h3>
                <ul class="space-y-3 text-[13px] text-[#58605B]">
                    @foreach($allStores ?? [] as $st)
                        <li>
                            <span class="font-bold text-[#171A18] block">{{ $st->name }}</span>
                            <span>{{ $st->address }} · {{ $st->opening_hours }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-[#171A18]/8 py-4">
            <div class="tk-wrap flex flex-col sm:flex-row items-center justify-between gap-2 text-[13px] text-[#58605B]">
                <span>&copy; {{ date('Y') }} TaniKita Fresh Store · Pembayaran didukung Midtrans</span>
                <span>Foto produk via kebun mitra &amp; Wikimedia Commons</span>
            </div>
        </div>
    </footer>

    {{-- Floating Cart Bar on Mobile --}}
    @if(!request()->routeIs('cart.*') && !request()->routeIs('checkout.*'))
        <div
            x-show="$store.cart.count > 0 && !$store.cart.drawerOpen"
            x-cloak
            class="md:hidden fixed bottom-16 inset-x-3 z-30"
        >
            <button
                type="button"
                @click="$store.cart.drawerOpen = true"
                class="w-full bg-[#1B6B42] text-white rounded-2xl px-4 py-3 shadow-lg flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 text-left">
                    <span class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center font-extrabold text-xs" x-text="$store.cart.count"></span>
                    <div class="leading-tight">
                        <div class="text-[11px] text-emerald-100" x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Toko (Rp 0)' : 'Antar ke Rumah'"></div>
                        <div class="text-sm font-extrabold tabular-nums" x-text="$store.cart.rupiah($store.cart.subtotal)"></div>
                    </div>
                </div>
                <span class="text-xs font-bold bg-white text-[#135031] px-3 py-1.5 rounded-xl">Keranjang →</span>
            </button>
        </div>
    @endif

    {{-- Mobile 5-Tab Bottom Bar (Segari style) --}}
    <nav aria-label="Navigasi seluler" class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#171A18]/10 px-2 py-1.5 flex items-center justify-around">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('home') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
            <span>Beranda</span>
        </a>
        <a href="{{ route('catalog') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('catalog') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zm9.75 0A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zm9.75 0a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
            <span>Kategori</span>
        </a>
        <a href="{{ route('subscriptions.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('subscriptions.*') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
            <span>Panen</span>
        </a>
        <button type="button" @click="$store.cart.openDrawer()" class="relative flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold text-[#58605B]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272"/></svg>
            <span x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count" class="absolute -top-0.5 right-0 min-w-4 h-4 px-1 rounded-full bg-[#1B6B42] text-white text-[10px] font-extrabold inline-flex items-center justify-center"></span>
            <span>Keranjang</span>
        </button>
        <a href="{{ auth()->check() ? route('account.index') : route('login') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 text-[11px] font-semibold {{ request()->routeIs('account.*', 'orders.*') ? 'text-[#1B6B42]' : 'text-[#58605B]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
            <span>{{ auth()->check() ? 'Akun' : 'Masuk' }}</span>
        </a>
    </nav>

    {{-- Slide-Over Cart Drawer --}}
    <div x-show="$store.cart.drawerOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
        <div @click="$store.cart.drawerOpen = false" x-show="$store.cart.drawerOpen" class="fixed inset-0 bg-black/35"></div>
        <div
            x-show="$store.cart.drawerOpen"
            class="relative z-10 w-full max-w-[420px] bg-white h-full shadow-2xl flex flex-col"
        >
            <div class="px-5 py-4 border-b border-[#171A18]/10 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-[#171A18]">Keranjang (<span x-text="$store.cart.count"></span>)</h2>
                    <p class="text-[12px] text-[#58605B]">{{ $activeStore?->name }} · <span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Toko (Rp 0)' : 'Antar ke Rumah'"></span></p>
                </div>
                <button type="button" aria-label="Tutup keranjang" @click="$store.cart.drawerOpen = false" class="w-8 h-8 rounded-full hover:bg-[#F6F7F5] flex items-center justify-center text-[#58605B] cursor-pointer text-xl">&times;</button>
            </div>

            <div class="px-5 py-3 bg-[#F6F7F5] border-b border-[#171A18]/8" x-show="$store.cart.count > 0 && $store.cart.fulfillment === 'delivery'">
                <div class="text-xs font-medium text-[#171A18] mb-1.5">
                    <template x-if="$store.cart.free_delivery_remaining > 0">
                        <span>Tambah <strong class="text-[#1B6B42]" x-text="$store.cart.rupiah($store.cart.free_delivery_remaining)"></strong> lagi untuk <strong>Gratis Ongkir</strong></span>
                    </template>
                    <template x-if="$store.cart.free_delivery_remaining <= 0">
                        <span class="font-bold text-[#1B6B42]">Gratis Ongkir aktif untuk pesanan ini!</span>
                    </template>
                </div>
                <div class="w-full h-1.5 bg-[#171A18]/10 rounded-full overflow-hidden">
                    <div class="h-full bg-[#1B6B42] rounded-full transition-all duration-300" :style="`width: ${$store.cart.freeProgressPercent()}%`"></div>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4 divide-y divide-[#171A18]/8">
                <template x-if="$store.cart.items.length === 0">
                    <div class="py-16 text-center">
                        <p class="text-sm font-bold text-[#171A18]">Keranjang masih kosong</p>
                        <p class="text-xs text-[#58605B] mt-1">Pilih produk segar atau kebutuhan harian untuk mulai belanja.</p>
                    </div>
                </template>

                <template x-for="item in $store.cart.items" :key="item.key">
                    <div class="py-3.5 flex items-center gap-3.5">
                        <img :src="item.image" :alt="item.name" class="w-16 h-16 rounded-xl object-cover bg-[#F6F7F5] shrink-0">
                        <div class="flex-1 min-w-0">
                            <a :href="`/produk/${item.slug}`" class="text-[13px] font-bold text-[#171A18] line-clamp-1 hover:text-[#1B6B42]" x-text="item.name"></a>
                            <div class="text-[12px] text-[#58605B]">
                                <span x-text="item.unit"></span>
                                <span class="text-[#1B6B42] font-semibold" x-text="` · Total ${item.total_measurement}`"></span>
                            </div>
                            <div class="mt-1 flex items-center gap-1.5">
                                <span class="text-[13px] font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(item.unit_price)"></span>
                                <template x-if="item.unit_price < item.original_price">
                                    <span class="text-[11px] text-[#58605B] line-through tabular-nums" x-text="$store.cart.rupiah(item.original_price)"></span>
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

            <div class="p-5 border-t border-[#171A18]/10 bg-white space-y-3" x-show="$store.cart.count > 0">
                <div class="flex items-center justify-between text-xs text-[#58605B]">
                    <span>Subtotal</span>
                    <span class="font-bold text-[#171A18] tabular-nums" x-text="$store.cart.rupiah($store.cart.subtotal)"></span>
                </div>
                <div class="flex items-center justify-between text-xs text-[#58605B]">
                    <span>Ongkir (<span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Toko' : 'Delivery'"></span>)</span>
                    <span class="font-bold text-[#1B6B42] tabular-nums" x-text="$store.cart.effectiveDeliveryFee() === 0 ? 'GRATIS' : $store.cart.rupiah($store.cart.effectiveDeliveryFee())"></span>
                </div>
                <div class="flex items-center justify-between text-sm font-extrabold text-[#171A18] pt-2 border-t border-[#171A18]/8">
                    <span>Total</span>
                    <span class="text-[#D45218] tabular-nums" x-text="$store.cart.rupiah($store.cart.effectiveTotal())"></span>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <a href="{{ route('cart.index') }}" class="tk-btn py-2.5 rounded-xl border border-[#171A18]/15 text-center text-xs font-bold text-[#171A18] hover:bg-[#F6F7F5]">
                        Lihat Keranjang
                    </a>
                    <a href="{{ route('checkout.index') }}" class="tk-btn py-2.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-center text-xs font-extrabold text-white">
                        Lanjut Bayar →
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Store Switcher Modal --}}
    <div x-show="storeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div @click.outside="storeModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-extrabold text-[#171A18]">Pilih Gerai TaniKita</h3>
                    <p class="text-xs text-[#58605B]">Stok nyata dan ongkir menyesuaikan gerai terdekat.</p>
                </div>
                <button type="button" aria-label="Tutup pilihan gerai" @click="storeModal = false" class="w-8 h-8 rounded-full hover:bg-[#F6F7F5] text-[#58605B] text-xl cursor-pointer">&times;</button>
            </div>
            <div class="space-y-2.5">
                @foreach($allStores ?? [] as $st)
                    <form action="{{ route('store.switch') }}" method="POST">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $st->id }}">
                        <button type="submit" class="w-full text-left p-3.5 rounded-xl border transition-colors cursor-pointer {{ ($activeStore?->id === $st->id) ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/12 hover:border-[#171A18]/25' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-[#171A18] text-sm">{{ $st->name }}</div>
                                    <p class="text-xs text-[#58605B] mt-0.5">{{ $st->address }}</p>
                                    <div class="text-[12px] font-semibold text-[#1B6B42] mt-1.5">{{ $st->opening_hours }} · Ongkir Rp {{ number_format($st->delivery_fee, 0, ',', '.') }}</div>
                                </div>
                                @if($activeStore?->id === $st->id)
                                    <span class="px-2 py-0.5 rounded-md bg-[#1B6B42] text-white text-[11px] font-bold shrink-0">Aktif</span>
                                @endif
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Login Required Modal --}}
    <div x-show="$store.cart.authModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4">
        <div @click.outside="$store.cart.authModalOpen = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl text-center">
            <div class="w-12 h-12 rounded-2xl bg-[#EFF8F3] text-[#1B6B42] mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
            </div>
            <h3 class="text-base font-extrabold text-[#171A18]">Masuk untuk mulai belanja</h3>
            <p class="text-xs text-[#58605B] mt-1.5 leading-relaxed">
                Masuk atau daftar akun TaniKita agar pesanan tersimpan dan status pengantaran dapat dipantau langsung.
            </p>
            <div class="mt-5 flex flex-col gap-2">
                <a href="{{ route('login') }}" class="tk-btn w-full py-2.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-sm font-extrabold">
                    Masuk ke Akun
                </a>
                <a href="{{ route('register') }}" class="tk-btn w-full py-2.5 rounded-xl border border-[#171A18]/15 hover:bg-[#F6F7F5] text-[#171A18] text-sm font-bold">
                    Daftar Akun Baru
                </a>
                <button type="button" @click="$store.cart.authModalOpen = false" class="mt-1 text-xs font-semibold text-[#58605B] hover:text-[#171A18] cursor-pointer">
                    Nanti saja
                </button>
            </div>
        </div>
    </div>

    {{-- Minimal Bottom-Center Toast --}}
    <div x-show="$store.toast.visible" x-cloak class="fixed bottom-20 md:bottom-6 left-1/2 -translate-x-1/2 z-50 bg-[#171A18] text-white px-4 py-2.5 rounded-full shadow-xl text-xs font-semibold flex items-center gap-2 whitespace-nowrap">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="$store.toast.message"></span>
    </div>

    @stack('scripts')
</body>
</html>
