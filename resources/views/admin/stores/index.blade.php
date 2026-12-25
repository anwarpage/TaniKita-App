@extends('layouts.admin')

@section('title', 'Cabang & Zona Kirim — TaniKita OMS')
@section('page_title', 'Cabang & Zona Pengiriman')
@section('page_subtitle', 'Kelola gerai omnichannel, koordinat cabang, batas gratis ongkir, dan tarif jarak per zona.')

@section('topbar_actions')
    @if(auth()->user()->isSuperAdmin())
        <button type="button" @click="$dispatch('open-new-store-modal')" class="oms-btn-primary h-9 px-3.5 text-[12.5px]">
            <x-lucide-plus class="w-3.5 h-3.5" />
            <span>Buka Cabang Baru</span>
        </button>
    @endif
@endsection

@section('admin_content')
    <div
        x-data="{ newStoreModal: false }"
        @open-new-store-modal.window="newStoreModal = true"
        @keydown.escape.window="newStoreModal = false"
        class="space-y-5"
    >
        @foreach($stores as $store)
            <article class="oms-surface p-5 space-y-5 text-[13px]">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3.5 border-b border-black/8">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-[15.5px] font-semibold text-[#141816]">{{ $store->name }}</h2>
                        <x-admin.status-dot :tone="$store->is_active ? 'success' : 'neutral'" :label="$store->is_active ? 'Aktif' : 'Nonaktif'" />
                        <span class="text-[12px] text-[#58605b]">{{ $store->region ?: $store->city }} · {{ $store->orders_count }} order</span>
                    </div>
                    @if($store->latitude && $store->longitude)
                        <span class="text-[11.5px] font-mono text-[#6c7570] tabular-nums">{{ number_format((float) $store->latitude, 4) }}, {{ number_format((float) $store->longitude, 4) }}</span>
                    @endif
                </div>

                <form action="{{ route('admin.stores.update', $store) }}" method="POST" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    @csrf
                    @method('PATCH')
                    <div class="sm:col-span-2">
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Nama Gerai</label>
                        <input type="text" name="name" value="{{ $store->name }}" required class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Jam Operasional</label>
                        <input type="text" name="opening_hours" value="{{ $store->opening_hours }}" required class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Ongkir Dasar (Rp)</label>
                        <input type="number" name="delivery_fee" value="{{ $store->delivery_fee }}" required class="oms-input w-full h-9 px-3 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Min. Gratis Ongkir</label>
                        <input type="number" name="free_delivery_min" value="{{ $store->free_delivery_min }}" required class="oms-input w-full h-9 px-3 tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Telepon</label>
                        <input type="text" name="phone" value="{{ $store->phone }}" required class="oms-input w-full h-9 px-3 tabular-nums">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Alamat Gerai</label>
                        <input type="text" name="address" value="{{ $store->address }}" required class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Wilayah</label>
                        <input type="text" name="region" value="{{ $store->region ?: $store->city }}" class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" value="{{ $store->latitude }}" class="oms-input w-full h-9 px-3 font-mono text-[12px]">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" value="{{ $store->longitude }}" class="oms-input w-full h-9 px-3 font-mono text-[12px]">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-5 flex items-center gap-2 pb-1">
                        <input type="checkbox" name="is_active" value="1" @checked($store->is_active) id="st-act-{{ $store->id }}" class="w-4 h-4 accent-[#135031]">
                        <label for="st-act-{{ $store->id }}" class="font-medium text-[#2d3530] cursor-pointer">Gerai aktif melayani pesanan pelanggan</label>
                    </div>
                    <button type="submit" class="oms-btn-primary h-9 text-[12.5px]">Simpan Cabang</button>
                </form>

                {{-- Delivery Zones --}}
                <div class="pt-4 border-t border-black/8 space-y-3">
                    <div class="text-[13px] font-semibold text-[#141816]">Zona Jarak &amp; Tarif Pengantaran ({{ $store->deliveryZones->count() }} Zona)</div>
                    <div class="grid md:grid-cols-3 gap-2.5">
                        @foreach($store->deliveryZones as $zone)
                            <div class="rounded-xl border border-black/8 bg-[#f8f9f7] p-3 flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-[#141816]">{{ $zone->name }}</div>
                                    <div class="text-[11.5px] text-[#58605b] mt-0.5">{{ $zone->distanceLabel() }} · {{ $zone->coverage_areas ?: '-' }}</div>
                                    <div class="text-[12px] font-semibold text-[#135031] mt-1 tabular-nums">
                                        Reguler Rp {{ number_format($zone->delivery_fee, 0, ',', '.') }} · +Instan Rp {{ number_format($zone->instant_extra_fee, 0, ',', '.') }}
                                    </div>
                                </div>
                                <form action="{{ route('admin.stores.zones.destroy', $zone) }}" method="POST" onsubmit="return confirm('Hapus zona {{ addslashes($zone->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11.5px] font-semibold text-[#a61d24] hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('admin.stores.zones.store', $store) }}" method="POST" class="grid grid-cols-2 sm:grid-cols-7 gap-2 text-[12.5px]">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama zona baru" class="oms-input sm:col-span-2 h-8 px-2.5">
                        <input type="text" name="coverage_areas" placeholder="Area cakupan" class="oms-input h-8 px-2.5">
                        <input type="number" name="min_distance_km" required min="0" placeholder="Min km" class="oms-input h-8 px-2.5 tabular-nums">
                        <input type="number" name="max_distance_km" required min="1" placeholder="Max km" class="oms-input h-8 px-2.5 tabular-nums">
                        <input type="number" name="delivery_fee" required min="0" placeholder="Ongkir Rp" class="oms-input h-8 px-2.5 tabular-nums">
                        <input type="hidden" name="instant_extra_fee" value="5000">
                        <input type="hidden" name="estimated_minutes" value="60">
                        <button type="submit" class="oms-btn-secondary h-8 text-[12px]">+ Zona</button>
                    </form>
                </div>
            </article>
        @endforeach

        @if(auth()->user()->isSuperAdmin())
            {{-- New Store Modal --}}
            <div x-show="newStoreModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
                <div @click.outside="newStoreModal = false" class="bg-white rounded-2xl border border-black/10 max-w-2xl w-full p-5 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="oms-title text-[16px]">Buka Cabang / Gerai Baru</h3>
                            <p class="text-[12px] text-[#58605b] mt-0.5">Otomatis membuat 3 zona jarak default. Produk dipilih terpisah di menu Stok Cabang.</p>
                        </div>
                        <button type="button" @click="newStoreModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer"><x-lucide-x class="w-4 h-4" /></button>
                    </div>

                    <form action="{{ route('admin.stores.store') }}" method="POST" class="grid sm:grid-cols-2 gap-3 text-[13px]">
                        @csrf
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Nama Cabang</label>
                            <input type="text" name="name" required placeholder="Mis. TaniKita Handil Bakti" class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Kota / Kecamatan</label>
                            <input type="text" name="city" required placeholder="Banjarmasin" class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Wilayah</label>
                            <input type="text" name="region" placeholder="Kab. Barito Kuala" class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">No. Telepon</label>
                            <input type="text" name="phone" required placeholder="0511-..." class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Jam Operasional</label>
                            <input type="text" name="opening_hours" required value="07:00 - 21:00 WITA" class="oms-input w-full h-9 px-3">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[12px] font-semibold mb-1">Ongkir Dasar</label>
                                <input type="number" name="delivery_fee" required value="10000" class="oms-input w-full h-9 px-2.5 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[12px] font-semibold mb-1">Gratis Ongkir</label>
                                <input type="number" name="free_delivery_min" required value="100000" class="oms-input w-full h-9 px-2.5 tabular-nums">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Latitude (Opsional)</label>
                            <input type="number" step="0.0000001" name="latitude" placeholder="-3.3194" class="oms-input w-full h-9 px-3 font-mono text-[12px]">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold mb-1">Longitude (Opsional)</label>
                            <input type="number" step="0.0000001" name="longitude" placeholder="114.5908" class="oms-input w-full h-9 px-3 font-mono text-[12px]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[12px] font-semibold mb-1">Alamat Lengkap Gerai</label>
                            <input type="text" name="address" required placeholder="Jl. ..." class="oms-input w-full h-9 px-3">
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-black/8">
                            <button type="button" @click="newStoreModal = false" class="oms-btn-secondary h-9 px-4 text-[12.5px]">Batal</button>
                            <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">Tambah Cabang &amp; 3 Zona</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
