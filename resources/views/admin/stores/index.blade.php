@extends('layouts.admin')

@section('title', 'Cabang & Zona Pengiriman — TaniKita OMS')
@section('page_title', 'Manajemen Cabang & Zona Jarak Pengiriman')
@section('page_subtitle', 'Kelola gerai omnichannel, batas gratis ongkir, dan zona tarif jarak per cabang (Indogrosir / Alfagift style).')

@section('admin_content')
    <div class="space-y-6">
        @foreach($stores as $store)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $store->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                            {{ $store->is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                        <h2 class="text-base font-extrabold text-slate-900 inline ml-2">{{ $store->name }}</h2>
                        <span class="text-xs text-slate-500 ml-1">({{ $store->region ?: $store->city }} · {{ $store->orders_count }} order)</span>
                        @if($store->latitude && $store->longitude)
                            <span class="text-[11px] font-mono text-slate-400 ml-2">{{ number_format((float) $store->latitude, 4) }}, {{ number_format((float) $store->longitude, 4) }}</span>
                        @endif
                    </div>
                </div>

                <form action="{{ route('admin.stores.update', $store) }}" method="POST" class="grid sm:grid-cols-6 gap-3 text-xs items-end">
                    @csrf
                    @method('PATCH')
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">Nama Gerai</label>
                        <input type="text" name="name" value="{{ $store->name }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Jam Operasional</label>
                        <input type="text" name="opening_hours" value="{{ $store->opening_hours }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Ongkir Dasar</label>
                        <input type="number" name="delivery_fee" value="{{ $store->delivery_fee }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Min. Gratis Ongkir</label>
                        <input type="number" name="free_delivery_min" value="{{ $store->free_delivery_min }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Telepon</label>
                        <input type="text" name="phone" value="{{ $store->phone }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block font-bold mb-1">Alamat Gerai</label>
                        <input type="text" name="address" value="{{ $store->address }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Wilayah Banjarbakula</label>
                        <input type="text" name="region" value="{{ $store->region ?: $store->city }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" value="{{ $store->latitude }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" value="{{ $store->longitude }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                    </div>
                    <div class="sm:col-span-5 flex items-center gap-2 pb-1">
                        <input type="checkbox" name="is_active" value="1" @checked($store->is_active) id="st-act-{{ $store->id }}">
                        <label for="st-act-{{ $store->id }}" class="font-bold">Gerai Aktif</label>
                    </div>
                    <button type="submit" class="h-9 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                        Simpan Cabang
                    </button>
                </form>

                {{-- Delivery Zones for this Store --}}
                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-extrabold text-slate-800 mb-2">Zona Jarak &amp; Tarif Pengantaran ({{ $store->deliveryZones->count() }} Zona)</div>
                    <div class="grid md:grid-cols-3 gap-2.5 mb-3">
                        @foreach($store->deliveryZones as $zone)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-extrabold text-slate-900">{{ $zone->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $zone->distanceLabel() }} · {{ $zone->coverage_areas ?: '-' }}</div>
                                    <div class="text-[11px] font-bold text-emerald-700 mt-1">
                                        Reguler: Rp {{ number_format($zone->delivery_fee, 0, ',', '.') }} · +Instan: Rp {{ number_format($zone->instant_extra_fee, 0, ',', '.') }}
                                    </div>
                                </div>
                                <form action="{{ route('admin.stores.zones.destroy', $zone) }}" method="POST" onsubmit="return confirm('Hapus zona ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('admin.stores.zones.store', $store) }}" method="POST" class="grid grid-cols-2 sm:grid-cols-7 gap-2 text-xs">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama zona" class="sm:col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="coverage_areas" placeholder="Area cakupan" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="number" name="min_distance_km" required min="0" placeholder="Min km" class="rounded-lg border border-slate-300 px-2 py-1.5">
                        <input type="number" name="max_distance_km" required min="1" placeholder="Max km" class="rounded-lg border border-slate-300 px-2 py-1.5">
                        <input type="number" name="delivery_fee" required min="0" placeholder="Ongkir" class="rounded-lg border border-slate-300 px-2 py-1.5">
                        <input type="hidden" name="instant_extra_fee" value="5000">
                        <input type="hidden" name="estimated_minutes" value="60">
                        <button type="submit" class="rounded-lg bg-slate-900 text-white font-bold px-3 py-1.5 cursor-pointer">+ Zona</button>
                    </form>
                </div>
            </div>
        @endforeach

        {{-- Add New Store --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Buka Cabang / Gerai Baru</h2>
            <form action="{{ route('admin.stores.store') }}" method="POST" class="grid sm:grid-cols-4 gap-3 text-xs">
                @csrf
                <input type="text" name="name" required placeholder="Nama Cabang (mis. TaniKita Handil Bakti)" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="city" required placeholder="Kota / Kecamatan" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="region" placeholder="Wilayah (mis. Kab. Barito Kuala)" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="phone" required placeholder="No. Telepon" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="opening_hours" required value="07:00 - 21:00 WITA" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="number" step="0.0000001" name="latitude" placeholder="Latitude (mis. -3.3194)" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="number" step="0.0000001" name="longitude" placeholder="Longitude (mis. 114.5908)" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="number" name="delivery_fee" required value="10000" placeholder="Ongkir dasar" class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="address" required placeholder="Alamat lengkap gerai" class="sm:col-span-3 rounded-lg border border-slate-300 px-3 py-2">
                <input type="number" name="free_delivery_min" required value="100000" placeholder="Min. gratis ongkir" class="rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="sm:col-span-4 h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                    + Tambah Cabang &amp; Buat 3 Zona Default
                </button>
            </form>
        </div>
    </div>
@endsection
