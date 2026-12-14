<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'TaniKita: Belanja Sayur Segar & Kebutuhan Harian Kalimantan Selatan')</title>
    <meta name="description" content="@yield('meta_description', 'Belanja sayur panen pagi, daging segar, susu Ultra Milk, minyak Bimoli, dan sembako harian dari gerai TaniKita terdekat di seluruh Banjarbakula Kalimantan Selatan.')">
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
    @endphp
    <script>
        window.__TANIKITA_AUTH__ = @json(auth()->check() && ! $staffPreview);
        window.__TANIKITA_STAFF__ = @json($staffPreview);
        window.__TANIKITA_CART__ = @json($cartInit);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-[#171A18] antialiased pb-20 md:pb-0" x-data="{ storeModal: false, storeQuery: '', storeRegion: 'all' }">
    <a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-6 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[#1B6B42] focus:text-white focus:text-sm focus:font-bold">
        Langsung ke konten utama
    </a>

    {{-- Staff Preview Isolation Banner --}}
    @if($staffPreview)
        <div class="bg-slate-900 text-white text-xs">
            <div class="tk-wrap py-2 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Mode Pratinjau Katalog · Anda masuk sebagai <strong>{{ auth()->user()->roleLabel() }}</strong> (transaksi belanja dinonaktifkan untuk akun internal).</span>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold">
                    <span>Kembali ke Admin OMS</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    @endif

    {{-- Sticky E-Grocery Header (Fore Location/Fulfillment Bar + Search + Navigation) --}}
    <header class="sticky top-0 z-40 bg-white border-b border-[#171A18]/10">
        {{-- Top Store & Fulfillment Row --}}
        <div class="bg-[#F6F7F5] border-b border-[#171A18]/8">
            <div class="tk-wrap h-10 flex items-center justify-between gap-4 text-[12px] sm:text-[13px]">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    @if(isset($activeStore) && $activeStore)
                        <button
                            type="button"
                            @click="storeModal = true"
                            class="inline-flex items-center gap-1.5 text-[#171A18] hover:text-[#1B6B42] transition-colors cursor-pointer truncate"
                        >
                            <x-lucide-map-pin class="w-4 h-4 text-[#1B6B42] shrink-0" />
                            <span class="text-[#58605B] hidden sm:inline">Gerai:</span>
                            <span class="font-bold truncate">{{ $activeStore->name }}</span>
                            <span class="hidden lg:inline text-[#58605B]">· Gratis ongkir min. Rp {{ number_format(($activeStore->free_delivery_min ?? 100000) / 1000, 0, ',', '.') }}rb</span>
                            <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] shrink-0" />
                        </button>
                    @endif

                    @if(! $staffPreview)
                        <div class="hidden sm:inline-flex items-center bg-white border border-[#171A18]/12 rounded-lg p-0.5 text-[11px] font-bold shrink-0">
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
                    @endif
                </div>

                <nav aria-label="Tautan layanan" class="hidden md:flex items-center gap-5 text-[12px] font-semibold text-[#58605B] shrink-0">
                    <a href="{{ route('tanibox.index') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('tanibox.*') ? 'text-[#1B6B42] font-bold' : '' }}">TaniBox Bulanan</a>
                    <a href="{{ route('b2b.index') }}" class="hover:text-[#1B6B42] transition-colors {{ request()->routeIs('b2b.*') ? 'text-[#1B6B42] font-bold' : '' }}">Untuk Bisnis (B2B)</a>
                    <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 hover:text-[#1B6B42] transition-colors {{ request()->routeIs('stores.*') ? 'text-[#1B6B42] font-bold' : '' }}">
                        <x-lucide-map-pinned class="w-3.5 h-3.5" />
                        <span>Lokasi Gerai</span>
                    </a>
                </nav>
            </div>
        </div>

        {{-- Main Navigation + Search Row --}}
        <div class="tk-wrap h-16 flex items-center justify-between gap-3 sm:gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                <img src="{{ asset('images/brand/favicon.png') }}" alt="" class="w-8 h-8 rounded-lg object-contain">
                <span class="text-[20px] sm:text-[21px] font-extrabold tracking-[-0.03em] text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
            </a>

            {{-- Instant Search Bar --}}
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
                    <x-lucide-search class="w-4 h-4 text-[#58605B] absolute left-3.5 pointer-events-none" />
                    <input
                        id="global-search"
                        type="search"
                        name="q"
                        x-model="q"
                        @input="fetchResults()"
                        @focus="if(results.length) open = true"
                        autocomplete="off"
                        placeholder="Cari sayur, buah, daging, Ultra Milk, Bimoli, Indomie..."
                        class="w-full h-10 sm:h-11 pl-10 pr-4 text-[13px] sm:text-[14px] bg-[#F6F7F5] focus:bg-white border border-[#171A18]/12 focus:border-[#1B6B42] rounded-xl outline-none transition-colors"
                    >
                </form>

                {{-- Instant Search Dropdown --}}
                <div x-show="open && results.length > 0" x-cloak class="absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-[#171A18]/12 shadow-xl overflow-hidden z-50">
                    <div class="divide-y divide-[#171A18]/8">
                        <template x-for="item in results" :key="item.id">
                            <div class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-[#F6F7F5] transition-colors">
                                <a :href="`/produk/${item.slug}`" class="flex items-center gap-3 flex-1 min-w-0">
                                    <img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-lg object-cover bg-[#F6F7F5] shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-bold text-[#171A18] truncate" x-text="item.name"></div>
                                        <div class="text-[12px] text-[#58605B]">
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
                                        class="tk-btn px-3 py-1.5 rounded-lg border border-[#1B6B42] text-[#1B6B42] hover:bg-[#EFF8F3] text-[12px] font-bold cursor-pointer shrink-0"
                                    >+ Tambah</button>
                                @endif
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right Actions --}}
            <div class="hidden md:flex items-center gap-2 shrink-0">
                <a
                    href="{{ route('catalog') }}"
                    class="px-3 h-10 inline-flex items-center text-[13px] font-bold rounded-xl {{ request()->routeIs('catalog') ? 'text-[#135031] bg-[#EFF8F3]' : 'text-[#171A18] hover:bg-[#F6F7F5]' }} transition-colors"
                >
                    Katalog
                </a>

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

                @auth
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" :aria-expanded="open" class="inline-flex items-center gap-2 px-3 h-10 rounded-xl border border-[#171A18]/12 hover:border-[#171A18]/25 text-[13px] font-bold text-[#171A18] cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#171A18] text-white text-[11px] font-bold inline-flex items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="max-w-[84px] truncate">{{ explode(' ', auth()->user()->name)[0] }}</span>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-56 bg-white rounded-xl border border-[#171A18]/12 shadow-lg py-1.5 z-50 text-[13px]">
                            <div class="px-4 py-2 border-b border-[#171A18]/8">
                                <div class="font-bold text-[#171A18] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-[#58605B] truncate">{{ auth()->user()->email }}</div>
                            </div>
                            @if($staffPreview)
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 font-bold text-[#1B6B42] hover:bg-[#EFF8F3]">Buka Admin OMS</a>
                            @else
                                <a href="{{ route('account.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Akun &amp; Alamat Saya</a>
                                <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Pesanan Saya</a>
                                <a href="{{ route('account.subscriptions') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Langganan TaniBox</a>
                                <a href="{{ route('b2b.portal') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Portal Bisnis (B2B)</a>
                                <a href="{{ route('cart.index') }}" class="block px-4 py-2 text-[#171A18] hover:bg-[#F6F7F5]">Halaman Keranjang</a>
                            @endif
                            <div class="my-1 border-t border-[#171A18]/8"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-[#C8322B] hover:bg-rose-50 cursor-pointer">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="tk-btn px-4 h-10 inline-flex items-center rounded-xl border border-[#171A18]/15 hover:border-[#171A18]/35 text-[13px] font-bold text-[#171A18]">Masuk</a>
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

    {{-- Retail & B2B Footer --}}
    <footer class="bg-[#F6F7F5] border-t border-[#171A18]/10 mt-14">
        <div class="tk-wrap py-10 grid grid-cols-1 md:grid-cols-12 gap-8">
            <div class="md:col-span-5">
                <div class="flex items-center gap-2.5 mb-3">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="" class="w-7 h-7 rounded-md">
                    <span class="text-lg font-extrabold tracking-tight text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
                </div>
                <p class="text-[13px] text-[#58605B] max-w-sm leading-relaxed">
                    E-Grocery omnichannel bahan pangan segar, kebutuhan rumah tangga harian, langganan TaniBox bulanan, dan pasokan grosir B2B HORECA di seluruh wilayah Banjarbakula Kalimantan Selatan.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2">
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
                        <div class="bg-white border border-[#171A18]/10 rounded-lg px-2.5 py-1.5 h-8 flex items-center justify-center">
                            <img src="{{ asset('images/payments/'.$file) }}" alt="{{ $label }}" class="h-3.5 max-w-[54px] object-contain">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="md:col-span-3">
                <h3 class="text-[13px] font-bold text-[#171A18] mb-3">Layanan &amp; Katalog</h3>
                <ul class="space-y-2 text-[13px] text-[#58605B]">
                    <li><a href="{{ route('catalog') }}" class="hover:text-[#1B6B42]">Semua Produk Segar &amp; Sembako</a></li>
                    <li><a href="{{ route('catalog', ['flash_sale' => 1]) }}" class="hover:text-[#C8322B]">Promo Tebus Segar Sore</a></li>
                    <li><a href="{{ route('tanibox.index') }}" class="hover:text-[#1B6B42]">TaniBox Langganan Bulanan</a></li>
                    <li><a href="{{ route('b2b.index') }}" class="hover:text-[#1B6B42]">TaniKita Bisnis (B2B HORECA)</a></li>
                    <li><a href="{{ route('stores.index') }}" class="hover:text-[#1B6B42]">Peta Gerai Banjarbakula</a></li>
                </ul>
            </div>

            <div class="md:col-span-4">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h3 class="text-[13px] font-bold text-[#171A18]">Jaringan Gerai Banjarbakula ({{ count($allStores ?? []) }})</h3>
                    <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] hover:underline">
                        <span>Peta Gerai</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </div>
                <ul class="space-y-2 text-[12px] text-[#58605B]">
                    @foreach($storesByRegion as $regionName => $regionStores)
                        <li class="flex items-start justify-between gap-2 pb-1.5 border-b border-[#171A18]/6 last:border-b-0">
                            <div>
                                <span class="font-bold text-[#171A18] block">{{ $regionName }}</span>
                                <span class="text-[11px] line-clamp-1">{{ $regionStores->pluck('name')->map(fn ($n) => str_replace('TaniKita ', '', $n))->implode(', ') }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-white border border-[#171A18]/10 text-[11px] font-extrabold text-[#135031] shrink-0">
                                {{ $regionStores->count() }} gerai
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-[#171A18]/8 py-4">
            <div class="tk-wrap flex flex-col sm:flex-row items-center justify-between gap-2 text-[12px] text-[#58605B]">
                <span>&copy; {{ date('Y') }} TaniKita Omnichannel Grocery · Pembayaran didukung Midtrans</span>
                <span>Kalimantan Selatan · Retail, TaniBox &amp; B2B Supply</span>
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
                        <div class="text-[11px] text-emerald-100" x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai (Rp 0)' : 'Antar ke Rumah'"></div>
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
        <div x-show="$store.cart.drawerOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
            <div @click="$store.cart.drawerOpen = false" x-show="$store.cart.drawerOpen" class="fixed inset-0 bg-black/35"></div>
            <div x-show="$store.cart.drawerOpen" class="relative z-10 w-full max-w-[420px] bg-white h-full shadow-2xl flex flex-col">
                <div class="px-5 py-4 border-b border-[#171A18]/10 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-[#171A18]">Keranjang (<span x-text="$store.cart.count"></span>)</h2>
                        <p class="text-[12px] text-[#58605B]">{{ $activeStore?->name }} · <span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai (Rp 0)' : 'Antar ke Rumah'"></span></p>
                    </div>
                    <button type="button" aria-label="Tutup keranjang" @click="$store.cart.drawerOpen = false" class="w-8 h-8 rounded-full hover:bg-[#F6F7F5] flex items-center justify-center text-[#58605B] cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                <div class="px-5 py-3 bg-[#F6F7F5] border-b border-[#171A18]/8" x-show="$store.cart.count > 0 && $store.cart.fulfillment === 'delivery'">
                    <div class="text-xs font-medium text-[#171A18] mb-1.5">
                        <template x-if="$store.cart.free_delivery_remaining > 0">
                            <span>Tambah <strong class="text-[#1B6B42]" x-text="$store.cart.rupiah($store.cart.free_delivery_remaining)"></strong> lagi untuk <strong>Gratis Ongkir</strong></span>
                        </template>
                        <template x-if="$store.cart.free_delivery_remaining <= 0">
                            <span class="font-bold text-[#1B6B42]">Gratis Ongkir Reguler aktif untuk pesanan ini!</span>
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
                    <div class="flex items-center justify-between text-sm font-extrabold text-[#171A18] pt-2 border-t border-[#171A18]/8">
                        <span>Estimasi Total</span>
                        <span class="text-[#D45218] tabular-nums" x-text="$store.cart.rupiah($store.cart.effectiveTotal())"></span>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="w-full py-3 rounded-xl bg-[#1B6B42] hover:bg-[#135031] inline-flex items-center justify-center gap-1.5 text-xs font-extrabold text-white transition">
                        <span>Lanjut ke Checkout</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Store Switcher Modal (15 Banjarbakula Stores with Region Filter & Search) --}}
    <div x-show="storeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4">
        <div @click.outside="storeModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div class="p-5 pb-3 border-b border-[#171A18]/8">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-[#171A18]">Pilih Gerai TaniKita ({{ count($allStores ?? []) }})</h3>
                        <p class="text-xs text-[#58605B] mt-0.5">Stok real-time dan zona ongkir menyesuaikan gerai pilihan Anda di Banjarbakula.</p>
                    </div>
                    <button type="button" aria-label="Tutup pilihan gerai" @click="storeModal = false" class="w-8 h-8 rounded-full hover:bg-[#F6F7F5] flex items-center justify-center text-[#58605B] cursor-pointer shrink-0">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                <div class="mt-3 space-y-2">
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
                            class="px-2.5 h-7 rounded-lg text-[11px] font-bold shrink-0 cursor-pointer"
                        >Semua</button>
                        @foreach($storesByRegion->keys() as $regName)
                            <button
                                type="button"
                                @click="storeRegion = @js($regName)"
                                :class="storeRegion === @js($regName) ? 'bg-[#1B6B42] text-white' : 'bg-[#F4F6F5] text-[#58605B] hover:text-[#171A18]'"
                                class="px-2.5 h-7 rounded-lg text-[11px] font-bold shrink-0 cursor-pointer"
                            >{{ $regName }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="p-4 overflow-y-auto space-y-2.5 flex-1">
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
                                        <span class="text-[10px] font-extrabold uppercase text-[#58605B] bg-[#F4F6F5] px-1.5 py-0.5 rounded">{{ $stRegion }}</span>
                                        @if($st->is_hub)
                                            <span class="text-[10px] font-extrabold uppercase text-emerald-300 bg-[#171A18] px-1.5 py-0.5 rounded">Hub Utama</span>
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

            <div class="px-5 py-3 bg-[#F6F7F5] border-t border-[#171A18]/8 flex items-center justify-between text-xs">
                <span class="text-[#58605B]">Ingin lihat jangkauan &amp; rute peta?</span>
                <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1 font-extrabold text-[#1B6B42] hover:underline">
                    <span>Buka Peta Gerai</span>
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    </div>

    {{-- Auth Prompt Modal --}}
    <div x-show="$store.cart.authModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4">
        <div @click.outside="$store.cart.authModalOpen = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl text-center">
            <h3 class="text-base font-extrabold text-[#171A18]">Masuk untuk Mulai Belanja</h3>
            <p class="text-xs text-[#58605B] mt-1.5 leading-relaxed">
                Masuk dengan akun pelanggan TaniKita agar keranjang, alamat, riwayat pesanan, dan TaniBox Anda tersimpan aman.
            </p>
            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <a href="{{ route('login') }}" class="h-10 inline-flex items-center justify-center rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-extrabold">Masuk</a>
                <a href="{{ route('register') }}" class="h-10 inline-flex items-center justify-center rounded-xl border border-[#171A18]/15 text-[#171A18] text-xs font-extrabold">Daftar</a>
            </div>
        </div>
    </div>

    {{-- Global Toast --}}
    <div x-data x-show="$store.toast.visible" x-cloak x-transition class="fixed bottom-20 md:bottom-6 right-4 sm:right-6 z-50 bg-[#171A18] text-white px-4 py-3 rounded-xl shadow-xl text-xs font-bold flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="$store.toast.message"></span>
    </div>

    @stack('scripts')
</body>
</html>
