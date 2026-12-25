@extends('layouts.app')

@section('title', $campaign->title.' — Promo TaniKita')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[80vh] py-6 sm:py-9">
        <div class="tk-wrap space-y-6">
            {{-- Campaign Hero with Authentic Coupon Card --}}
            <div class="rounded-2xl bg-gradient-to-r {{ $campaign->theme_gradient }} text-white p-6 sm:p-8 grid lg:grid-cols-12 gap-6 items-center">
                <div class="{{ $voucher ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-0.5 rounded-md bg-white/15 font-semibold">{{ $campaign->badge_text ?: 'Promo '.$campaign->code }}</span>
                        @if($campaign->ends_at)
                            <span class="text-white/85">Berlaku hingga {{ $campaign->ends_at->format('d M Y') }}</span>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.025em] mt-2.5 leading-tight">{{ $campaign->title }}</h1>
                    @if($campaign->subtitle)
                        <p class="text-xs sm:text-sm text-white/85 mt-1.5 leading-relaxed max-w-xl">{{ $campaign->subtitle }}</p>
                    @endif
                </div>

                @if($voucher)
                    <div class="lg:col-span-5 text-[#171A18]">
                        <x-voucher-card :voucher="$voucher" notch-bg="bg-[#1B6B42]" />
                    </div>
                @endif
            </div>

            {{-- Other Event Switcher --}}
            @if($otherCampaigns->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold text-[#58605B]">Promo lainnya:</span>
                    @foreach($otherCampaigns as $other)
                        <a href="{{ route('promo.show', $other->slug) }}" class="px-3.5 h-8 inline-flex items-center rounded-xl bg-white border border-[#171A18]/12 hover:border-[#1B6B42] font-bold text-[#171A18] transition-colors">
                            {{ $other->title }}
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Campaign Products --}}
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base sm:text-lg font-extrabold text-[#171A18]">Produk dalam {{ $campaign->title }} ({{ $campaign->products->count() }})</h2>
                    <a href="{{ route('catalog') }}" class="text-xs font-bold text-[#1B6B42] hover:underline">Lihat semua katalog</a>
                </div>

                @if($campaign->products->isEmpty())
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-10 text-center text-xs text-[#58605B]">
                        Belum ada produk pada promo ini.
                    </div>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
                        @foreach($campaign->products as $product)
                            <x-product-card :product="$product" :store="$store" />
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
