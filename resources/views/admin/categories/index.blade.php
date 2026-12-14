@extends('layouts.admin')

@section('title', 'Kategori Produk — TaniKita OMS')
@section('page_title', 'Master Kategori Produk')
@section('page_subtitle', 'Atur kategori katalog storefront dan urutan tampil di homepage.')

@section('admin_content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Tambah Kategori Baru</h2>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Nama Kategori</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold mb-1">Lapisan</label>
                        <select name="layer" class="w-full rounded-xl border border-slate-300 px-2.5 py-2">
                            <option value="fresh">Segar (Fresh)</option>
                            <option value="daily_needs">Harian / Sembako</option>
                            <option value="value_added">Siap Masak / Olahan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Urutan</label>
                        <input type="number" name="sort_order" value="10" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1">Deskripsi Ringkas</label>
                    <input type="text" name="description" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <button type="submit" class="w-full h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                    + Simpan Kategori
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                        <tr>
                            <th class="py-3 px-4">Nama &amp; Urutan</th>
                            <th class="py-3 px-3">Lapisan</th>
                            <th class="py-3 px-3">Produk</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($categories as $cat)
                            <tr>
                                <td class="py-2.5 px-4">
                                    <form id="cat-up-{{ $cat->id }}" action="{{ route('admin.categories.update', $cat) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="sort_order" value="{{ $cat->sort_order }}" class="w-12 rounded-lg border border-slate-300 px-1.5 py-1 text-center font-bold">
                                        <input type="text" name="name" value="{{ $cat->name }}" required class="w-40 rounded-lg border border-slate-300 px-2 py-1 font-bold">
                                    </form>
                                </td>
                                <td class="py-2.5 px-3">
                                    <select form="cat-up-{{ $cat->id }}" name="layer" class="rounded-lg border border-slate-300 px-2 py-1">
                                        <option value="fresh" @selected($cat->layer === 'fresh')>Fresh</option>
                                        <option value="daily_needs" @selected($cat->layer === 'daily_needs')>Daily Needs</option>
                                        <option value="value_added" @selected($cat->layer === 'value_added')>Value Added</option>
                                    </select>
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-600">{{ $cat->products_count }}</td>
                                <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                    <button type="submit" form="cat-up-{{ $cat->id }}" class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white font-bold cursor-pointer">Simpan</button>
                                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kategori ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
