@extends('layouts.app')

@section('title', 'Katalog Produk Segar & Sembako — TaniKita')

@section('content')
    @php
        $activeCategory = $categories->firstWhere('slug', request('kategori'));
    @endphp

    <section class="bg-[#F6F7F5] min-h-[75vh] py-6 sm:py-9">
        <div class="tk-wrap">
            {{-- Mobile & Tablet Horizontal Category Rail --}}
            <div class="lg:hidden flex items-center gap-2 overflow-x-auto no-scrollbar pb-4 mb-4 border-b border-[#171A18]/10">
                <a
                    href="{{ route('catalog') }}"
                    class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-[13px] font-bold transition-colors {{ !request('kategori') && !request('lapis') && !request()->boolean('flash_sale') ? 'bg-[#171A18] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18]' }}"
                >Semua</a>
                <a
                    href="{{ route('catalog', ['flash_sale' => 1]) }}"
                    class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-[13px] font-bold transition-colors {{ request()->boolean('flash_sale') ? 'bg-[#C8322B] text-white' : 'bg-white border border-[#C8322B]/30 text-[#C8322B]' }}"
                >Tebus Sore</a>
                @foreach($categories as $category)
                    <a
                        href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                        class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-[13px] font-bold transition-colors {{ request('kategori') === $category->slug ? 'bg-[#1B6B42] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18]' }}"
                    >{{ $category->name }}</a>
                @endforeach
            </div>

            {{-- Desktop 2-Column Segari / Sayurbox Storefront Layout --}}
            <div class="grid lg:grid-cols-12 gap-7 items-start">
                {{-- Left Category Navigation Sidebar --}}
                <aside aria-label="Filter kategori" class="hidden lg:block lg:col-span-3 bg-white rounded-2xl border border-[#171A18]/10 p-3">
                    <div class="px-3 py-2 text-[12px] font-bold text-[#58605B]">Kategori Belanja</div>
                    <nav class="space-y-1">
                        <a
                            href="{{ route('catalog') }}"
                            class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-[13px] font-bold transition-colors {{ !request('kategori') && !request('lapis') && !request()->boolean('flash_sale') ? 'bg-[#EFF8F3] text-[#135031]' : 'text-[#171A18] hover:bg-[#F6F7F5]' }}"
                        >
                            <span>Semua Produk</span>
                            <span class="text-[12px] text-[#58605B]">{{ $categories->sum('products_count') }}</span>
                        </a>

                        <a
                            href="{{ route('catalog', ['flash_sale' => 1]) }}"
                            class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-[13px] font-bold transition-colors {{ request()->boolean('flash_sale') ? 'bg-rose-50 text-[#C8322B]' : 'text-[#C8322B] hover:bg-rose-50/60' }}"
                        >
                            <span>Promo Tebus Sore</span>
                            <span class="px-1.5 py-0.5 rounded bg-[#C8322B] text-white text-[10px] font-extrabold">HEMAT</span>
                        </a>

                        <div class="my-2 border-t border-[#171A18]/8"></div>

                        @foreach($categories as $category)
                            @php
                                $isActive = request('kategori') === $category->slug;
                                $thumbnailPath = $category->thumbnailPath();
                            @endphp
                            <a
                                href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                                class="flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-xl text-[13px] transition-colors {{ $isActive ? 'bg-[#EFF8F3] text-[#135031] font-extrabold' : 'text-[#171A18] font-semibold hover:bg-[#F6F7F5]' }}"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-full overflow-hidden {{ $category->tintClass() }} border border-[#171A18]/8 shrink-0 flex items-center justify-center">
                                        @if($thumbnailPath)
                                            <img
                                                src="{{ asset($thumbnailPath) }}"
                                                alt=""
                                                loading="lazy"
                                                decoding="async"
                                                class="w-full h-full object-cover object-center"
                                            >
                                        @elseif($category->layer === 'fresh')
                                            <x-lucide-leaf class="w-4 h-4 text-[#1B6B42]" />
                                        @elseif($category->layer === 'value_added')
                                            <x-lucide-utensils class="w-4 h-4 text-[#1B6B42]" />
                                        @else
                                            <x-lucide-shopping-basket class="w-4 h-4 text-[#1B6B42]" />
                                        @endif
                                    </span>
                                    <span class="truncate">{{ $category->name }}</span>
                                </span>
                                <span class="text-[12px] {{ $isActive ? 'text-[#1B6B42] font-bold' : 'text-[#58605B]' }} shrink-0">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>

                {{-- Right Product Grid --}}
                <div class="lg:col-span-9">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4 sm:p-5 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h1 class="text-[20px] sm:text-[24px] font-extrabold tracking-[-0.02em] text-[#171A18]">
                                @if(request()->boolean('flash_sale'))
                                    Tebus Segar Sore
                                @elseif(request('q'))
                                    Hasil pencarian “{{ request('q') }}”
                                @elseif($activeCategory)
                                    {{ $activeCategory->name }}
                                @else
                                    Katalog TaniKita Store
                                @endif
                            </h1>
                            <p class="text-[13px] text-[#58605B] mt-0.5">
                                @if($activeCategory && $activeCategory->description)
                                    {{ $activeCategory->description }} · Stok <strong class="text-[#1B6B42]">{{ $store?->name }}</strong>
                                @else
                                    Stok real-time dari gerai <strong class="text-[#1B6B42]">{{ $store?->name }}</strong> · Pilih satuan langsung di kartu produk
                                @endif
                            </p>
                        </div>

                        <form action="{{ route('catalog') }}" method="GET" class="shrink-0">
                            @foreach(request()->except('urut', 'page') as $k => $v)
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endforeach
                            <label for="catalog-sort" class="sr-only">Urutkan produk</label>
                            <select
                                id="catalog-sort"
                                name="urut"
                                onchange="this.form.submit()"
                                class="h-10 text-[13px] font-bold bg-[#F6F7F5] border border-[#171A18]/12 rounded-xl px-3.5 outline-none focus:border-[#1B6B42] cursor-pointer"
                            >
                                <option value="">Urutkan: Rekomendasi</option>
                                <option value="termurah" @selected(request('urut') === 'termurah')>Harga Termurah</option>
                                <option value="termahal" @selected(request('urut') === 'termahal')>Harga Termahal</option>
                                <option value="terbaru" @selected(request('urut') === 'terbaru')>Terbaru</option>
                            </select>
                        </form>
                    </div>

                    @if($products->isEmpty())
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 py-16 px-6 text-center">
                            <p class="text-base font-extrabold text-[#171A18]">Produk belum ditemukan</p>
                            <p class="text-sm text-[#58605B] mt-1">Coba kata kunci lain atau jelajahi kategori di samping.</p>
                            <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center mt-5 px-5 h-11 rounded-xl bg-[#1B6B42] text-white text-sm font-bold">Lihat Semua Produk</a>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                            @foreach($products as $product)
                                <x-product-card :product="$product" :store="$store" />
                            @endforeach
                        </div>

                        <div class="mt-8">
                            {{ $products->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
