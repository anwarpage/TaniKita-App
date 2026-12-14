@extends('layouts.app')

@section('title', 'Keranjang Belanja — TaniKita')

@section('content')
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900">Keranjang Belanja</h1>
                <p class="text-xs text-gray-500 mt-0.5">Cabang aktif: <strong class="text-[#00703b]">{{ $store?->name }}</strong></p>
            </div>
            <a href="{{ route('catalog') }}" class="text-xs sm:text-sm font-bold text-[#00703b] hover:underline">+ Tambah Produk</a>
        </div>

        {{-- Empty State --}}
        <div x-show="$store.cart.items.length === 0" x-cloak class="bg-white rounded-2xl border border-gray-200/70 p-12 text-center">
            <h2 class="text-base font-extrabold text-gray-900">Keranjang Anda masih kosong</h2>
            <p class="text-xs text-gray-500 mt-1">Yuk pilih sayur segar, buah pilihan, atau kebutuhan dapur hari ini.</p>
            <a href="{{ route('catalog') }}" class="inline-flex items-center gap-1.5 mt-5 px-6 py-2.5 rounded-xl bg-[#008c4a] hover:bg-[#00703b] text-white font-bold text-sm transition">
                <span>Mulai Belanja</span>
                <x-lucide-arrow-right class="w-4 h-4" />
            </a>
        </div>

        {{-- Active Reactive Cart (Zero Reload / Zero Flicker) --}}
        <div x-show="$store.cart.items.length > 0" class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-3">
                {{-- Free Delivery Animated Bar --}}
                <div class="bg-white rounded-2xl border border-gray-200/70 p-4">
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 mb-2">
                        <template x-if="$store.cart.free_delivery_remaining > 0">
                            <span>Tambah belanja <strong class="text-[#00703b]" x-text="$store.cart.rupiah($store.cart.free_delivery_remaining)"></strong> lagi untuk <strong>Gratis Ongkir</strong> (atau pilih Ambil di Toko Rp 0).</span>
                        </template>
                        <template x-if="$store.cart.free_delivery_remaining <= 0">
                            <span class="text-[#00703b]">Selamat! Belanja Anda sudah memenuhi syarat <strong>Gratis Ongkir</strong>.</span>
                        </template>
                    </div>
                    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-[#00a859] rounded-full transition-all duration-300" :style="`width: ${$store.cart.freeProgressPercent()}%`"></div>
                    </div>
                </div>

                {{-- Reactive Item Rows --}}
                <div class="bg-white rounded-2xl border border-gray-200/70 divide-y divide-gray-100 overflow-hidden">
                    <template x-for="item in $store.cart.items" :key="item.key">
                        <div class="p-4 flex items-center gap-4 hover:bg-gray-50/50 transition">
                            <img :src="item.image" :alt="item.name" class="w-20 h-20 rounded-xl object-cover shrink-0 bg-gray-100 border border-gray-100">

                            <div class="flex-1 min-w-0">
                                <a :href="`/produk/${item.slug}`" class="font-bold text-gray-900 text-sm sm:text-base hover:text-[#00703b] truncate block" x-text="item.name"></a>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    <span class="inline-block px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold" x-text="item.unit"></span>
                                    <span class="ml-1.5 font-bold text-[#00703b]" x-text="`Total: ${item.total_measurement}`"></span>
                                </div>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="font-extrabold text-sm text-gray-900" x-text="$store.cart.rupiah(item.unit_price)"></span>
                                    <template x-if="item.unit_price < item.original_price">
                                        <span class="text-xs text-gray-400 line-through" x-text="$store.cart.rupiah(item.original_price)"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="flex flex-col items-end gap-2 shrink-0">
                                <div class="inline-flex items-center rounded-lg border border-gray-200 bg-white overflow-hidden">
                                    <button
                                        type="button"
                                        @click="$store.cart.setQty(item.id, item.quantity - 1, item.variant_id)"
                                        class="w-8 h-8 flex items-center justify-center text-sm font-bold text-gray-700 hover:bg-gray-100 cursor-pointer transition"
                                    >−</button>
                                    <span class="w-9 text-center text-sm font-extrabold text-gray-900 tabular-nums" x-text="item.quantity"></span>
                                    <button
                                        type="button"
                                        @click="$store.cart.setQty(item.id, Math.min(item.available_stock || 99, item.quantity + 1), item.variant_id)"
                                        class="w-8 h-8 flex items-center justify-center text-sm font-bold text-[#00703b] hover:bg-emerald-50 cursor-pointer transition"
                                    >+</button>
                                </div>

                                <div class="text-sm font-extrabold text-gray-900 tabular-nums" x-text="$store.cart.rupiah(item.subtotal)"></div>

                                <button type="button" @click="$store.cart.remove(item.id, item.variant_id)" class="text-[11px] font-semibold text-gray-400 hover:text-rose-600 cursor-pointer transition">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- SSR SEO / Non-JS fallback marker --}}
                <noscript>
                    @foreach($cart['items'] as $item)
                        <div class="p-3 bg-white rounded-xl border">{{ $item['product']->name }} ({{ $item['quantity'] }})</div>
                    @endforeach
                </noscript>
            </div>

            {{-- Summary Card --}}
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl border border-gray-200/70 p-5 sticky top-24">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">Ringkasan Belanja</h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal (<span x-text="$store.cart.count"></span> item)</span>
                            <span class="font-bold text-gray-900 tabular-nums" x-text="$store.cart.rupiah($store.cart.subtotal)"></span>
                        </div>
                        <template x-if="$store.cart.savings > 0">
                            <div class="flex justify-between text-rose-600 font-semibold">
                                <span>Hemat Tebus Sore</span>
                                <span class="tabular-nums" x-text="`− ${$store.cart.rupiah($store.cart.savings)}`"></span>
                            </div>
                        </template>
                        <div class="flex justify-between text-gray-600">
                            <span>Estimasi Ongkir</span>
                            <span class="font-bold tabular-nums" :class="$store.cart.delivery_fee === 0 ? 'text-[#008c4a]' : 'text-gray-900'" x-text="$store.cart.delivery_fee === 0 ? 'GRATIS' : $store.cart.rupiah($store.cart.delivery_fee)"></span>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 my-4 pt-4 flex justify-between items-baseline">
                        <span class="font-bold text-gray-900">Estimasi Total</span>
                        <span class="text-xl font-extrabold text-[#00703b] tabular-nums" x-text="$store.cart.rupiah($store.cart.total)"></span>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="w-full inline-flex items-center justify-center gap-1.5 py-3 rounded-xl bg-[#008c4a] hover:bg-[#00703b] text-white font-extrabold text-sm transition">
                        <span>Lanjut ke Checkout</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
