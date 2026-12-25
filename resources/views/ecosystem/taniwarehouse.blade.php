@extends('layouts.app')

@section('title', 'TaniWarehouse — Jaringan Hub & Cold Storage · TaniKita')

@section('content')
    <div class="bg-[#F6F7F5] min-h-[82vh]">
        {{-- Clean Operational Header --}}
        <section class="bg-white border-b border-[#171A18]/8">
            <div class="tk-wrap py-8 sm:py-10">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
                    <div class="max-w-2xl space-y-2.5">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#1B6B42]">
                            <x-lucide-warehouse class="w-4 h-4" />
                            <span>Infrastruktur &amp; Gudang TaniKita</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.025em] text-[#171A18]">TaniWarehouse Cold Storage &amp; Fulfillment</h1>
                        <p class="text-sm text-[#58605B] leading-relaxed">
                            {{ $hubs->count() }} hub distribusi utama bersuhu chiller 4°C dan {{ $stores->count() }} titik fulfillment aktif di {{ $regions->count() }} wilayah Banjarbakula.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="{{ route('stores.index') }}" class="tk-btn px-4 h-10 inline-flex items-center gap-1.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold">
                            <x-lucide-map-pinned class="w-4 h-4" />
                            <span>Lihat Peta Jaringan</span>
                        </a>
                        <a href="{{ route('b2b.index') }}" class="px-4 h-10 inline-flex items-center rounded-xl border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] transition-colors">
                            Pasokan B2B
                        </a>
                    </div>
                </div>

                <div class="mt-7 pt-6 border-t border-[#171A18]/8 grid grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <div class="text-xs text-[#58605B]">Hub Cold Storage</div>
                        <div class="text-2xl font-extrabold text-[#171A18] mt-1 tabular-nums">{{ $hubs->count() }} Hub</div>
                        <div class="text-xs text-[#1B6B42] font-medium mt-0.5">Chiller 4°C &amp; Freezer -18°C</div>
                    </div>
                    <div>
                        <div class="text-xs text-[#58605B]">Titik Fulfillment</div>
                        <div class="text-2xl font-extrabold text-[#171A18] mt-1 tabular-nums">{{ $stores->count() }} Lokasi</div>
                        <div class="text-xs text-[#58605B] mt-0.5">{{ $regions->count() }} Kota/Kabupaten</div>
                    </div>
                    <div>
                        <div class="text-xs text-[#58605B]">SKU Katalog Aktif</div>
                        <div class="text-2xl font-extrabold text-[#171A18] mt-1 tabular-nums">{{ number_format($totalSkus, 0, ',', '.') }}</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Segar, protein &amp; sembako</div>
                    </div>
                    <div>
                        <div class="text-xs text-[#58605B]">Stok Real-Time</div>
                        <div class="text-2xl font-extrabold text-[#1B6B42] mt-1 tabular-nums">{{ number_format($totalUnitsInStock, 0, ',', '.') }}</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Unit siap kirim hari ini</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Regional Warehouse Directory --}}
        <section class="py-8 sm:py-10">
            <div class="tk-wrap">
                <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#171A18]/8 flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-[#171A18]">Direktori Hub &amp; Micro-Fulfillment</h2>
                        <span class="text-xs text-[#58605B]">Sinkron dengan stok cabang</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-[#171A18]/8 text-[#58605B] bg-[#FAFBF9]">
                                    <th class="py-3 px-5 font-bold">Fasilitas</th>
                                    <th class="py-3 px-3 font-bold">Wilayah</th>
                                    <th class="py-3 px-3 font-bold">Tipe</th>
                                    <th class="py-3 px-3 font-bold">Radius Layanan</th>
                                    <th class="py-3 px-5 text-right font-bold">Jam Operasional</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#171A18]/8">
                                @foreach($stores as $st)
                                    <tr class="hover:bg-[#FAFBF9]">
                                        <td class="py-3 px-5">
                                            <div class="font-bold text-[#171A18]">{{ $st->name }}</div>
                                            <div class="text-[11px] text-[#58605B] mt-0.5">{{ $st->address }}</div>
                                        </td>
                                        <td class="py-3 px-3 font-medium text-[#171A18]">{{ $st->region ?: $st->city }}</td>
                                        <td class="py-3 px-3">
                                            @if($st->is_hub)
                                                <span class="px-2 py-0.5 rounded bg-[#171A18] text-white text-[11px] font-bold">Hub Utama</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-[#EFF8F3] text-[#135031] text-[11px] font-bold">Micro-Fulfillment</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-[#58605B]">{{ $st->coverage_radius_km }} km ({{ $st->active_delivery_zones_count }} zona)</td>
                                        <td class="py-3 px-5 text-right font-medium text-[#171A18]">{{ $st->opening_hours }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
