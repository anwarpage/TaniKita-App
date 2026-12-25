@extends('layouts.app')

@section('title', 'Keranjang Belanja — TaniKita')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[75vh] py-6 sm:py-9">
        <div class="tk-wrap space-y-8">
            <div>
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-[#171A18]">Keranjang Belanja</h1>
                        <p class="text-xs text-[#58605B] mt-0.5">Gerai aktif: <strong class="text-[#1B6B42]">{{ $store?->name }}</strong></p>
                    </div>
                    <a href="{{ route('catalog') }}" class="text-xs sm:text-sm font-bold text-[#1B6B42] hover:underline">+ Tambah Produk</a>
                </div>

                {{-- Empty State --}}
                <div x-show="$store.cart.items.length === 0" x-cloak class="bg-white rounded-2xl border border-[#171A18]/10 p-12 text-center">
                    <h2 class="text-base font-extrabold text-[#171A18]">Keranjang Anda masih kosong</h2>
                    <p class="text-xs text-[#58605B] mt-1">Pilih sayur segar, buah pilihan, atau kebutuhan dapur hari ini.</p>
                    <a href="{{ route('catalog') }}" class="inline-flex items-center gap-1.5 mt-5 px-6 py-2.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-bold text-sm transition">
                        <span>Mulai Belanja</span>
                        <x-lucide-arrow-right class="w-4 h-4" />
                    </a>
                </div>

                {{-- Active Reactive Cart --}}
                <div x-show="$store.cart.items.length > 0" class="grid lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-8 space-y-3">
                        <div x-show="$store.cart.fulfillment !== 'pickup'" class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                            <div class="text-xs sm:text-sm font-semibold text-[#171A18] mb-2">
                                <template x-if="$store.cart.free_delivery_remaining > 0">
                                    <span>Tambah belanja <strong class="text-[#1B6B42]" x-text="$store.cart.rupiah($store.cart.free_delivery_remaining)"></strong> lagi untuk <strong>Subsidi Ongkir TaniExpress s/d Rp 15.000</strong>.</span>
                                </template>
                                <template x-if="$store.cart.free_delivery_remaining <= 0">
                                    <span class="text-[#1B6B42]">Selamat! Belanja Anda memenuhi syarat <strong>Subsidi Ongkir TaniExpress s/d Rp 15.000</strong> (ongkir akhir dihitung sesuai jarak di Checkout).</span>
                                </template>
                            </div>
                            <div class="w-full h-2 bg-[#171A18]/10 rounded-full overflow-hidden">
                                <div class="h-full bg-[#1B6B42] rounded-full transition-all duration-300" :style="`width: ${$store.cart.freeProgressPercent()}%`"></div>
                            </div>
                        </div>

                        <div x-show="$store.cart.fulfillment === 'pickup'" x-cloak class="bg-[#EFF8F3] rounded-2xl border border-[#1B6B42]/20 p-4 text-xs sm:text-sm font-semibold text-[#135031]">
                            Mode <strong>Ambil di Gerai ({{ $store?->name }})</strong> aktif — Bebas ongkir (Rp 0).
                        </div>

                        <div class="bg-white rounded-2xl border border-[#171A18]/10 divide-y divide-[#171A18]/8 overflow-hidden">
                            <template x-for="item in $store.cart.items" :key="item.key">
                                <div class="p-4 flex items-center gap-4 hover:bg-[#FAFBF9] transition">
                                    <img :src="item.image" :alt="item.name" class="w-18 h-18 sm:w-20 sm:h-20 rounded-xl object-cover shrink-0 bg-[#F4F6F5] border border-[#171A18]/8">

                                    <div class="flex-1 min-w-0">
                                        <a :href="`/produk/${item.slug}`" class="font-bold text-[#171A18] text-sm sm:text-base hover:text-[#1B6B42] truncate block" x-text="item.name"></a>
                                        <div class="text-xs text-[#58605B] mt-0.5">
                                            <span class="inline-block px-2 py-0.5 rounded bg-[#F4F6F5] text-[#171A18] font-semibold" x-text="item.unit"></span>
                                            <span class="ml-1.5 font-bold text-[#1B6B42]" x-text="`Total: ${item.total_measurement}`"></span>
                                        </div>
                                        <div class="mt-1.5 flex items-center gap-2">
                                            <span class="font-extrabold text-sm text-[#D45218] tabular-nums" x-text="$store.cart.rupiah(item.unit_price)"></span>
                                            <template x-if="item.unit_price < item.original_price">
                                                <span class="text-xs text-[#58605B]/70 line-through tabular-nums" x-text="$store.cart.rupiah(item.original_price)"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex flex-col items-end gap-2 shrink-0">
                                        <div class="inline-flex items-center rounded-lg border border-[#171A18]/15 bg-white overflow-hidden">
                                            <button type="button" @click="$store.cart.setQty(item.id, item.quantity - 1, item.variant_id)" class="w-8 h-8 flex items-center justify-center text-sm font-bold text-[#171A18] hover:bg-[#F4F6F5] cursor-pointer transition">−</button>
                                            <span class="w-9 text-center text-sm font-extrabold text-[#171A18] tabular-nums" x-text="item.quantity"></span>
                                            <button type="button" @click="$store.cart.setQty(item.id, Math.min(item.available_stock || 99, item.quantity + 1), item.variant_id)" class="w-8 h-8 flex items-center justify-center text-sm font-bold text-[#1B6B42] hover:bg-[#EFF8F3] cursor-pointer transition">+</button>
                                        </div>

                                        <div class="text-sm font-extrabold text-[#171A18] tabular-nums" x-text="$store.cart.rupiah(item.subtotal)"></div>

                                        <button type="button" @click="$store.cart.remove(item.id, item.variant_id)" class="text-[11px] font-semibold text-[#58605B] hover:text-rose-600 cursor-pointer transition">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <noscript>
                            @foreach($cart['items'] as $item)
                                <div class="p-3 bg-white rounded-xl border">{{ $item['product']->name }} ({{ $item['quantity'] }})</div>
                            @endforeach
                        </noscript>
                    </div>

                    <div class="lg:col-span-4">
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sticky top-24 space-y-4">
                            <h2 class="text-base font-extrabold text-[#171A18]">Ringkasan Belanja</h2>
                            <div class="space-y-2.5 text-sm">
                                <div class="flex justify-between text-[#58605B]">
                                    <span>
                                        <span x-text="$store.cart.savings > 0 ? 'Total Harga' : 'Subtotal'"></span>
                                        (<span x-text="$store.cart.count"></span> item)
                                    </span>
                                    <span class="font-bold text-[#171A18] tabular-nums" x-text="$store.cart.rupiah($store.cart.savings > 0 ? $store.cart.original_subtotal : $store.cart.subtotal)"></span>
                                </div>
                                <template x-if="$store.cart.savings > 0">
                                    <div class="flex justify-between text-[#C8322B] font-semibold">
                                        <span>Diskon Promo Produk</span>
                                        <span class="tabular-nums" x-text="`− ${$store.cart.rupiah($store.cart.savings)}`"></span>
                                    </div>
                                </template>
                                <div class="flex justify-between text-[#58605B]">
                                    <span x-text="$store.cart.fulfillment === 'pickup' ? 'Ambil di Gerai' : 'Estimasi TaniExpress'"></span>
                                    <span class="font-bold tabular-nums" :class="$store.cart.effectiveDeliveryFee() === 0 ? 'text-[#1B6B42]' : 'text-[#171A18]'" x-text="$store.cart.fulfillment === 'pickup' ? 'GRATIS' : ($store.cart.effectiveDeliveryFee() === 0 ? 'Subsidi s/d Rp 15rb' : $store.cart.rupiah($store.cart.effectiveDeliveryFee()))"></span>
                                </div>
                            </div>

                            <div class="border-t border-[#171A18]/10 pt-4 space-y-2">
                                <div class="flex justify-between items-baseline">
                                    <span class="font-bold text-[#171A18]">Estimasi Total</span>
                                    <span class="text-xl font-extrabold text-[#D45218] tabular-nums" x-text="$store.cart.rupiah($store.cart.effectiveTotal())"></span>
                                </div>
                                <template x-if="$store.cart.savings > 0">
                                    <div class="text-[11px] font-bold text-[#135031] bg-[#EFF8F3] rounded-lg px-2.5 py-1 text-center">
                                        Anda hemat <span x-text="$store.cart.rupiah($store.cart.savings)"></span> dari promo produk!
                                    </div>
                                </template>
                            </div>

                            <p class="text-[11px] text-[#58605B]">Kode voucher (seperti <strong>TANI55</strong> atau <strong>TANIEXPRESS</strong>) &amp; pilihan kurir dapat diterapkan di halaman Checkout.</p>

                            <a href="{{ route('checkout.index') }}" class="w-full inline-flex items-center justify-center gap-1.5 py-3 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm transition">
                                <span>Lanjut ke Checkout</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cart Upsell Shelf --}}
            @if(($upsellRecommendations ?? collect())->isNotEmpty())
                <div class="pt-4 border-t border-[#171A18]/10">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <h2 class="text-lg font-extrabold text-[#171A18]">Lengkapi Belanjaan Anda</h2>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($upsellRecommendations as $rec)
                            <div class="flex flex-col gap-1.5">
                                <x-product-card :product="$rec['product']" :store="$store" />
                                <span class="text-[11px] text-[#58605B] px-1 truncate">{{ $rec['reason'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
