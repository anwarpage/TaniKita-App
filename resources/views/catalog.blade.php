@extends('layouts.app')

@section('title', 'Katalog Produk Segar & Sembako — TaniKita')

@section('content')
    @php
        $activeCategory = $categories->firstWhere('slug', request('kategori'));
        $hasFilters = request('kategori') || request('q') || request()->boolean('flash_sale') || request('lapis');
        $sortOptions = [
            '' => 'Rekomendasi',
            'termurah' => 'Harga Termurah',
            'termahal' => 'Harga Termahal',
            'terbaru' => 'Terbaru',
        ];
        $currentSort = (string) request('urut', '');
    @endphp

    <section class="bg-[#F6F7F5] min-h-[78vh] py-5 sm:py-8">
        <div class="tk-wrap">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="text-xs text-[#58605B] mb-4 flex items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-[#1B6B42]">Beranda</a>
                <span>/</span>
                <a href="{{ route('catalog') }}" class="{{ $activeCategory ? 'hover:text-[#1B6B42]' : 'text-[#171A18] font-semibold' }}">Katalog</a>
                @if($activeCategory)
                    <span>/</span>
                    <span class="text-[#171A18] font-semibold">{{ $activeCategory->name }}</span>
                @endif
            </nav>

            {{-- Mobile & Tablet Horizontal Category Rail --}}
            <div class="lg:hidden flex items-center gap-2 overflow-x-auto no-scrollbar pb-3 mb-4">
                <a
                    href="{{ route('catalog') }}"
                    class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-xs font-bold transition-colors {{ ! $hasFilters ? 'bg-[#171A18] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18]' }}"
                >Semua</a>
                <a
                    href="{{ route('catalog', ['flash_sale' => 1]) }}"
                    class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-xs font-bold transition-colors {{ request()->boolean('flash_sale') ? 'bg-[#C8322B] text-white' : 'bg-white border border-[#C8322B]/30 text-[#C8322B]' }}"
                >Tebus Sore</a>
                @foreach($categories as $category)
                    <a
                        href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                        class="shrink-0 px-3.5 h-9 inline-flex items-center rounded-full text-xs font-bold transition-colors {{ request('kategori') === $category->slug ? 'bg-[#1B6B42] text-white' : 'bg-white border border-[#171A18]/12 text-[#171A18]' }}"
                    >{{ $category->name }}</a>
                @endforeach
            </div>

            {{-- Desktop 2-Column Storefront Layout --}}
            <div class="grid lg:grid-cols-12 gap-6 items-start">
                {{-- Sticky Left Category Navigation Sidebar --}}
                <aside aria-label="Filter kategori" class="hidden lg:block lg:col-span-3 lg:sticky lg:top-24 bg-white rounded-2xl border border-[#171A18]/10 p-3">
                    <div class="px-3 py-2 text-xs font-bold text-[#58605B]">Kategori</div>
                    <nav class="space-y-0.5">
                        <a
                            href="{{ route('catalog') }}"
                            class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-[13px] font-bold transition-colors {{ ! $hasFilters ? 'bg-[#EFF8F3] text-[#135031]' : 'text-[#171A18] hover:bg-[#F6F7F5]' }}"
                        >
                            <span>Semua Produk</span>
                            <span class="text-xs text-[#58605B]">{{ $categories->sum('products_count') }}</span>
                        </a>

                        <a
                            href="{{ route('catalog', ['flash_sale' => 1]) }}"
                            class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-[13px] font-bold transition-colors {{ request()->boolean('flash_sale') ? 'bg-rose-50 text-[#C8322B]' : 'text-[#C8322B] hover:bg-rose-50/60' }}"
                        >
                            <span>Tebus Segar Sore</span>
                            <span class="px-1.5 py-0.5 rounded bg-[#C8322B] text-white text-[10px] font-bold">Promo</span>
                        </a>

                        <div class="my-2 border-t border-[#171A18]/8"></div>

                        @foreach($categories as $category)
                            @php
                                $isActive = request('kategori') === $category->slug;
                                $thumbnailPath = $category->thumbnailPath();
                            @endphp
                            <a
                                href="{{ route('catalog', ['kategori' => $category->slug]) }}"
                                class="flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-xl text-[13px] transition-colors {{ $isActive ? 'bg-[#EFF8F3] text-[#135031] font-bold' : 'text-[#171A18] font-medium hover:bg-[#F6F7F5]' }}"
                            >
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-7 h-7 rounded-full overflow-hidden {{ $category->tintClass() }} border border-[#171A18]/8 shrink-0 flex items-center justify-center">
                                        @if($thumbnailPath)
                                            <img
                                                src="{{ asset($thumbnailPath) }}"
                                                alt=""
                                                loading="lazy"
                                                decoding="async"
                                                class="w-full h-full object-cover object-center"
                                            >
                                        @elseif($category->layer === 'fresh')
                                            <x-lucide-leaf class="w-3.5 h-3.5 text-[#1B6B42]" />
                                        @elseif($category->layer === 'value_added')
                                            <x-lucide-utensils class="w-3.5 h-3.5 text-[#1B6B42]" />
                                        @else
                                            <x-lucide-shopping-basket class="w-3.5 h-3.5 text-[#1B6B42]" />
                                        @endif
                                    </span>
                                    <span class="truncate">{{ $category->name }}</span>
                                </span>
                                <span class="text-xs {{ $isActive ? 'text-[#1B6B42] font-bold' : 'text-[#58605B]' }} shrink-0">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>

                {{-- Right Product Grid --}}
                <div class="lg:col-span-9">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4 sm:p-5 mb-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h1 class="text-lg sm:text-[22px] font-extrabold tracking-[-0.02em] text-[#171A18]">
                                    @if(request()->boolean('flash_sale'))
                                        Tebus Segar Sore
                                    @elseif(request('q'))
                                        Hasil pencarian "{{ request('q') }}"
                                    @elseif($activeCategory)
                                        {{ $activeCategory->name }}
                                    @else
                                        Katalog TaniKita Store
                                    @endif
                                </h1>
                                <p class="text-xs text-[#58605B] mt-0.5">
                                    {{ $products->total() }} produk tersedia di <strong class="text-[#171A18]">{{ $store?->name }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @foreach(($liveCampaigns ?? collect())->take(2) as $camp)
                                    <a href="{{ route('promo.show', $camp->slug) }}" class="px-3 h-9 inline-flex items-center rounded-xl bg-[#EFF8F3] hover:bg-[#1B6B42] text-[#135031] hover:text-white text-xs font-bold transition-colors">
                                        Event {{ $camp->code }}
                                    </a>
                                @endforeach

                                <x-ui.dropdown align="right" width="w-48">
                                    <x-slot:trigger>
                                        <button type="button" class="h-9 px-3 rounded-xl bg-[#F6F7F5] hover:bg-[#EFF8F3] border border-[#171A18]/10 text-xs font-bold text-[#171A18] inline-flex items-center gap-2 cursor-pointer transition">
                                            <span>Urut: {{ $sortOptions[$currentSort] ?? 'Rekomendasi' }}</span>
                                            <x-lucide-chevron-down class="w-3.5 h-3.5 text-[#58605B] transition-transform duration-150" ::class="open ? 'rotate-180' : ''" />
                                        </button>
                                    </x-slot:trigger>

                                    <div class="p-1.5 space-y-0.5 text-xs">
                                        @foreach($sortOptions as $sortVal => $sortLabel)
                                            @php
                                                $params = request()->except('urut', 'page');
                                                if ($sortVal !== '') {
                                                    $params['urut'] = $sortVal;
                                                }
                                                $isSelected = $currentSort === $sortVal;
                                            @endphp
                                            <a
                                                href="{{ route('catalog', $params) }}"
                                                class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isSelected ? 'bg-[#EFF8F3] text-[#135031] font-bold' : 'text-[#171A18] font-medium hover:bg-[#F6F7F5]' }}"
                                            >
                                                <span>{{ $sortLabel }}</span>
                                                @if($isSelected)
                                                    <x-lucide-check class="w-3.5 h-3.5 text-[#1B6B42]" />
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </x-ui.dropdown>
                            </div>
                        </div>

                        {{-- Active Filter Chips --}}
                        @if($hasFilters)
                            <div class="mt-3 pt-3 border-t border-[#171A18]/8 flex flex-wrap items-center gap-2 text-xs">
                                @if($activeCategory)
                                    <a href="{{ route('catalog', request()->except('kategori', 'page')) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#EFF8F3] text-[#135031] font-semibold hover:bg-[#d8efe1]">
                                        <span>{{ $activeCategory->name }}</span>
                                        <x-lucide-x class="w-3 h-3" />
                                    </a>
                                @endif
                                @if(request('q'))
                                    <a href="{{ route('catalog', request()->except('q', 'page')) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F6F7F5] text-[#171A18] font-semibold hover:bg-[#171A18]/10">
                                        <span>"{{ request('q') }}"</span>
                                        <x-lucide-x class="w-3 h-3" />
                                    </a>
                                @endif
                                @if(request()->boolean('flash_sale'))
                                    <a href="{{ route('catalog', request()->except('flash_sale', 'page')) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 text-[#C8322B] font-semibold">
                                        <span>Tebus Sore</span>
                                        <x-lucide-x class="w-3 h-3" />
                                    </a>
                                @endif
                                @if(request('lapis'))
                                    <a href="{{ route('catalog', request()->except('lapis', 'page')) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F6F7F5] text-[#171A18] font-semibold">
                                        <span>{{ request('lapis') === 'fresh' ? 'Segar Harian' : 'Kebutuhan Dapur' }}</span>
                                        <x-lucide-x class="w-3 h-3" />
                                    </a>
                                @endif
                                <a href="{{ route('catalog') }}" class="text-[#58605B] hover:text-[#1B6B42] font-semibold ml-1">Reset filter</a>
                            </div>
                        @endif
                    </div>

                    @if($products->isEmpty())
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 py-16 px-6 text-center">
                            <p class="text-base font-extrabold text-[#171A18]">Produk belum ditemukan</p>
                            <p class="text-sm text-[#58605B] mt-1">Coba kata kunci lain atau jelajahi kategori di samping.</p>
                            <a href="{{ route('catalog') }}" class="tk-btn inline-flex items-center mt-5 px-5 h-10 rounded-xl bg-[#1B6B42] text-white text-sm font-bold">Lihat Semua Produk</a>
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
