@extends('layouts.admin')

@section('title', 'Kategori Katalog — TaniKita OMS')
@section('page_title', 'Master Kategori Katalog')
@section('page_subtitle', 'Atur struktur kategori produk, lapisan merchandising, dan urutan tampil di storefront.')

@section('admin_content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Create Category Panel --}}
        <section class="lg:col-span-4 oms-surface p-5">
            <h2 class="text-[14.5px] font-semibold text-[#141816]">Tambah Kategori Baru</h2>
            <p class="text-[12px] text-[#58605b] mt-0.5 mb-4">Kategori langsung tersedia pada katalog dan form produk.</p>

            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-3.5 text-[13px]">
                @csrf
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Nama Kategori</label>
                    <input type="text" name="name" required placeholder="Mis. Sayur Daun Organik" class="oms-input w-full h-9 px-3">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Lapisan</label>
                        <select name="layer" class="oms-input w-full h-9 px-2.5">
                            <option value="fresh">Segar (Fresh)</option>
                            <option value="daily_needs">Harian / Sembako</option>
                            <option value="value_added">Siap Masak / Olahan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Urutan</label>
                        <input type="number" name="sort_order" value="10" min="0" class="oms-input w-full h-9 px-3 tabular-nums">
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Deskripsi Ringkas</label>
                    <input type="text" name="description" placeholder="Keterangan singkat kategori" class="oms-input w-full h-9 px-3">
                </div>
                <button type="submit" class="oms-btn-primary w-full h-9 text-[12.5px]">
                    <x-lucide-plus class="w-3.5 h-3.5" />
                    <span>Simpan Kategori</span>
                </button>
            </form>
        </section>

        {{-- Categories Ledger --}}
        <section class="lg:col-span-8 oms-surface overflow-hidden">
            <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between">
                <h2 class="text-[14.5px] font-semibold text-[#141816]">Daftar Kategori ({{ $categories->count() }})</h2>
                <span class="text-[12px] text-[#58605b]">Ubah urutan atau nama langsung di baris</span>
            </div>
            <div class="oms-ledger-wrap">
                <table class="oms-ledger text-[13px]">
                    <thead>
                        <tr>
                            <th class="pl-5">Urutan &amp; Nama Kategori</th>
                            <th>Lapisan</th>
                            <th class="text-right">Jumlah SKU</th>
                            <th class="text-right pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td class="pl-5">
                                    <form id="cat-up-{{ $cat->id }}" action="{{ route('admin.categories.update', $cat) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="sort_order" value="{{ $cat->sort_order }}" aria-label="Urutan" class="oms-input w-14 h-8 px-2 text-center font-semibold tabular-nums">
                                        <input type="text" name="name" value="{{ $cat->name }}" required aria-label="Nama kategori" class="oms-input flex-1 min-w-[160px] h-8 px-2.5 font-medium">
                                    </form>
                                </td>
                                <td>
                                    <select form="cat-up-{{ $cat->id }}" name="layer" aria-label="Lapisan" class="oms-input h-8 px-2 text-[12.5px]">
                                        <option value="fresh" @selected($cat->layer === 'fresh')>Segar (Fresh)</option>
                                        <option value="daily_needs" @selected($cat->layer === 'daily_needs')>Harian / Sembako</option>
                                        <option value="value_added" @selected($cat->layer === 'value_added')>Siap Masak</option>
                                    </select>
                                </td>
                                <td class="text-right font-semibold text-[#424b46] tabular-nums">{{ $cat->products_count }}</td>
                                <td class="text-right pr-5 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="submit" form="cat-up-{{ $cat->id }}" class="oms-btn-primary h-8 px-3 text-[12px]">Simpan</button>
                                        @if(auth()->user()->isSuperAdmin())
                                            <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kategori {{ addslashes($cat->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-2.5 rounded-lg border border-[#a61d24]/25 bg-[#fef0f0] hover:bg-[#fde2e2] text-[#a61d24] text-[12px] font-semibold cursor-pointer">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
