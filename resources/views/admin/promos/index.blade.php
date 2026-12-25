@extends('layouts.admin')

@section('title', 'Event Promo & Kode Diskon — TaniKita OMS')
@section('page_title', 'Event Promo & Kode Diskon')
@section('page_subtitle', 'Kelola kampanye musiman, kode diskon pelanggan, dan sinkronisasi model rekomendasi & ongkir.')

@section('topbar_actions')
    <button
        type="button"
        @click="$dispatch('open-campaign-modal')"
        class="oms-btn-secondary h-9 px-3 text-[12.5px]"
    >
        <x-lucide-plus class="w-3.5 h-3.5" />
        <span>Event Baru</span>
    </button>
    <button
        type="button"
        @click="$dispatch('open-voucher-modal')"
        class="oms-btn-primary h-9 px-3.5 text-[12.5px]"
    >
        <x-lucide-ticket class="w-3.5 h-3.5" />
        <span>Voucher Baru</span>
    </button>
    <form action="{{ route('admin.promos.ml_sync') }}" method="POST">
        @csrf
        <button type="submit" class="oms-btn-secondary h-9 px-3 text-[12.5px]">
            <x-lucide-sparkles class="w-3.5 h-3.5 text-[#135031]" />
            <span class="hidden sm:inline">Sync ML</span>
        </button>
    </form>
@endsection

@section('admin_content')
    @php
        $mlOnline = ($mlHealth['status'] ?? '') === 'ok';
        $etaMetrics = (array) ($mlHealth['delivery_model']['metrics'] ?? []);
        $recMetrics = (array) ($mlHealth['recommender_model']['metrics'] ?? []);
        $localOnlineMae = $localEtaTelemetry['online_mae_min'] ?? null;
        $localSamples = (int) ($localEtaTelemetry['completed_samples'] ?? 0);
        $mlSubtext = $mlOnline
            ? sprintf(
                'ETA MAE %s mnt (Lokal %s mnt · %d order) · Rec Hit@5 %s',
                $etaMetrics['eta_mae_min'] ?? '—',
                $localOnlineMae !== null ? $localOnlineMae : '—',
                $localSamples,
                isset($recMetrics['hit_rate_at_5']) ? number_format((float) $recMetrics['hit_rate_at_5'] * 100, 1).'%' : '—'
            )
            : ($localOnlineMae !== null
                ? "Fallback aktif · Akurasi ETA lokal MAE {$localOnlineMae} mnt ({$localSamples} order)"
                : 'Layanan ML offline — memakai kalkulasi tarif standar');
        $activeCampaigns = $campaigns->where('is_active', true)->count();
        $activeVouchers = $vouchers->where('is_active', true)->count();
        $totalRedemptions = (int) $vouchers->sum('used_count');
    @endphp

    <div
        x-data="{
            tab: 'campaigns',
            campaignModal: false,
            voucherModal: false
        }"
        @open-campaign-modal.window="campaignModal = true"
        @open-voucher-modal.window="voucherModal = true"
        @keydown.escape.window="campaignModal = false; voucherModal = false"
        class="space-y-5"
    >
        {{-- KPI Summary Strip --}}
        <div class="grid sm:grid-cols-3 gap-4">
            <x-admin.stat-card
                label="Event Promo Aktif"
                :value="$activeCampaigns.' / '.$campaigns->count()"
                subtext="Kampanye aktif yang tampil di storefront"
                icon="lucide-megaphone"
                tone="brand"
            />
            <x-admin.stat-card
                label="Kode Voucher Aktif"
                :value="$activeVouchers.' / '.$vouchers->count()"
                :subtext="number_format($totalRedemptions).' total penggunaan voucher'"
                icon="lucide-ticket"
            />
            <x-admin.stat-card
                label="Status ML Microservice"
                :value="$mlOnline ? 'Online' : 'Fallback Mode'"
                :subtext="$mlSubtext"
                icon="lucide-cpu"
                :tone="$mlOnline ? 'brand' : 'warn'"
            />
        </div>

        {{-- Tabbed Ledger --}}
        <div class="oms-surface overflow-hidden">
            <div class="px-4 py-2.5 border-b border-black/8 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-1" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'campaigns'"
                        @click="tab = 'campaigns'"
                        :class="tab === 'campaigns' ? 'is-active' : ''"
                        class="oms-tab cursor-pointer"
                    >
                        <span>Event Promo</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums" :class="tab === 'campaigns' ? 'bg-white/20 text-white' : 'bg-black/6 text-[#58605b]'">{{ $campaigns->count() }}</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'vouchers'"
                        @click="tab = 'vouchers'"
                        :class="tab === 'vouchers' ? 'is-active' : ''"
                        class="oms-tab cursor-pointer"
                    >
                        <span>Kode Voucher</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums" :class="tab === 'vouchers' ? 'bg-white/20 text-white' : 'bg-black/6 text-[#58605b]'">{{ $vouchers->count() }}</span>
                    </button>
                </div>
            </div>

            {{-- Tab 1: Campaigns --}}
            <div x-show="tab === 'campaigns'">
                <div class="oms-ledger-wrap">
                    <table class="oms-ledger text-[13px]">
                        <thead>
                            <tr>
                                <th class="oms-pin pl-5">Event Promo</th>
                                <th>Kode &amp; Voucher</th>
                                <th class="text-right">Produk Katalog</th>
                                <th>Periode Aktif</th>
                                <th>Status</th>
                                <th class="text-right pr-5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($campaigns as $camp)
                                <tr>
                                    <th scope="row" class="oms-pin pl-5">
                                        <div class="font-semibold text-[#141816]">{{ $camp->title }}</div>
                                        <a href="{{ route('promo.show', $camp->slug) }}" target="_blank" class="text-[11.5px] text-[#135031] hover:underline">/promo/{{ $camp->slug }}</a>
                                    </th>
                                    <td>
                                        <span class="px-2 py-0.5 rounded-md bg-[#eff1ee] font-semibold text-[#141816] text-[11.5px]">{{ $camp->code }}</span>
                                        @if($camp->voucher_code)
                                            <span class="ml-1.5 font-mono text-[12px] font-semibold text-[#135031]">{{ $camp->voucher_code }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-semibold tabular-nums">{{ $camp->products_count }} SKU</td>
                                    <td class="text-[#58605b] tabular-nums whitespace-nowrap">
                                        {{ $camp->starts_at?->format('d M') ?? '—' }} – {{ $camp->ends_at?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td>
                                        <x-admin.status-dot :tone="$camp->is_active ? 'success' : 'neutral'" :label="$camp->is_active ? 'Aktif' : 'Nonaktif'" />
                                    </td>
                                    <td class="text-right pr-5">
                                        <form action="{{ route('admin.promos.campaigns.update', $camp) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $camp->is_active ? 0 : 1 }}">
                                            <button type="submit" class="oms-btn-secondary h-8 px-3 text-[12px]">
                                                {{ $camp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-admin.empty-state icon="lucide-megaphone" title="Belum ada event promo" description="Buat event promo musiman untuk meningkatkan konversi storefront." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab 2: Vouchers --}}
            <div x-show="tab === 'vouchers'" x-cloak>
                <div class="oms-ledger-wrap">
                    <table class="oms-ledger text-[13px]">
                        <thead>
                            <tr>
                                <th class="oms-pin pl-5">Kode Voucher</th>
                                <th>Manfaat &amp; Batasan</th>
                                <th class="text-right">Min. Belanja</th>
                                <th>Pemakaian Kuota</th>
                                <th>Status</th>
                                <th class="text-right pr-5">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vouchers as $v)
                                @php
                                    $usagePct = $v->usage_limit ? min(100, (int) round(($v->used_count / max(1, $v->usage_limit)) * 100)) : 0;
                                @endphp
                                <tr>
                                    <th scope="row" class="oms-pin pl-5">
                                        <div class="font-mono font-semibold text-[#135031]">{{ $v->code }}</div>
                                        <div class="text-[12px] text-[#58605b]">{{ $v->name }}</div>
                                    </th>
                                    <td>
                                        <div class="font-medium text-[#141816]">{{ $v->benefitLabel() }}</div>
                                        @if($v->courier_restriction)
                                            <div class="text-[11.5px] text-[#135031]">Khusus {{ \App\Services\FulfillmentService::courierName($v->courier_restriction) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right tabular-nums">Rp {{ number_format($v->min_subtotal, 0, ',', '.') }}</td>
                                    <td class="min-w-[140px]">
                                        <div class="text-[12px] font-medium tabular-nums">
                                            {{ $v->used_count }} / {{ $v->usage_limit ?? 'Tanpa batas' }}
                                        </div>
                                        @if($v->usage_limit)
                                            <div class="h-1.5 w-28 rounded-full bg-[#eff1ee] overflow-hidden mt-1">
                                                <div class="h-full bg-[#135031]" style="width: {{ $usagePct }}%"></div>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <x-admin.status-dot :tone="$v->is_active ? 'success' : 'neutral'" :label="$v->is_active ? 'Aktif' : 'Nonaktif'" />
                                    </td>
                                    <td class="text-right pr-5 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form action="{{ route('admin.promos.vouchers.update', $v) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $v->is_active ? 0 : 1 }}">
                                                <button type="submit" class="oms-btn-secondary h-8 px-2.5 text-[12px]">
                                                    {{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.promos.vouchers.destroy', $v) }}" method="POST" onsubmit="return confirm('Hapus kode voucher {{ addslashes($v->code) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-2.5 rounded-lg border border-[#a61d24]/25 bg-[#fef0f0] text-[#a61d24] text-[12px] font-semibold hover:bg-[#fde2e2] cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-admin.empty-state icon="lucide-ticket" title="Belum ada kode voucher" description="Tambahkan voucher potongan harga atau subsidi ongkir untuk pelanggan." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Create Campaign Modal --}}
        <div x-show="campaignModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="campaignModal = false" class="bg-white rounded-2xl border border-black/10 max-w-xl w-full p-5 shadow-2xl space-y-4">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="oms-title text-[16px]">Tambah Event Promo Baru</h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5">Buat landing page event dan tautkan produk katalog terkait.</p>
                    </div>
                    <button type="button" @click="campaignModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                <form action="{{ route('admin.promos.campaigns.store') }}" method="POST" class="space-y-3.5 text-[13px]">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Kode Event (mis. 9.9)</label>
                            <input type="text" name="code" required placeholder="9.9" class="oms-input w-full h-9 px-3">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Kode Voucher Terkait (Opsional)</label>
                            <input type="text" name="voucher_code" placeholder="TANI99" class="oms-input w-full h-9 px-3 font-mono uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Judul Event</label>
                        <input type="text" name="title" required placeholder="9.9 Panen Segar Sale" class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Deskripsi Singkat</label>
                        <input type="text" name="subtitle" placeholder="Diskon spesial hasil panen segar pilihan hari ini" class="oms-input w-full h-9 px-3">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Produk Katalog (Ctrl/Cmd + klik untuk multi-pilih)</label>
                        <select name="product_ids[]" multiple class="oms-input w-full h-32 p-2 text-[12.5px]">
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} — Rp {{ number_format($prod->price, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-black/8">
                        <button type="button" @click="campaignModal = false" class="oms-btn-secondary h-9 px-3.5 text-[12.5px]">Batal</button>
                        <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">Simpan Event Promo</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Create Voucher Modal --}}
        <div x-show="voucherModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[1px] p-4">
            <div @click.outside="voucherModal = false" class="bg-white rounded-2xl border border-black/10 max-w-xl w-full p-5 shadow-2xl space-y-4">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="oms-title text-[16px]">Tambah Kode Voucher Baru</h3>
                        <p class="text-[12px] text-[#58605b] mt-0.5">Voucher aktif langsung dapat diklaim pelanggan pada halaman checkout.</p>
                    </div>
                    <button type="button" @click="voucherModal = false" aria-label="Tutup" class="p-1 text-[#6c7570] hover:text-[#141816] cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>

                <form action="{{ route('admin.promos.vouchers.store') }}" method="POST" class="space-y-3.5 text-[13px]">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Kode Alfanumerik</label>
                            <input type="text" name="code" required placeholder="SEGAR20" class="oms-input w-full h-9 px-3 font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Nama Voucher</label>
                            <input type="text" name="name" required placeholder="Diskon Segar 20%" class="oms-input w-full h-9 px-3">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Tipe</label>
                            <select name="type" class="oms-input w-full h-9 px-2.5">
                                <option value="fixed">Potongan Rp (Fixed)</option>
                                <option value="percent">Persentase (%)</option>
                                <option value="shipping">Subsidi Ongkir</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Nilai (Rp atau %)</label>
                            <input type="number" name="value" required min="1" placeholder="15000" class="oms-input w-full h-9 px-3 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Maks. Diskon (Rp)</label>
                            <input type="number" name="max_discount" min="0" placeholder="Opsional" class="oms-input w-full h-9 px-3 tabular-nums">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Min. Belanja (Rp)</label>
                            <input type="number" name="min_subtotal" min="0" value="50000" class="oms-input w-full h-9 px-3 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Khusus Kurir</label>
                            <select name="courier_restriction" class="oms-input w-full h-9 px-2.5">
                                <option value="">Semua Kurir</option>
                                <option value="taniexpress">Khusus TaniExpress</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Batas Kuota</label>
                            <input type="number" name="usage_limit" min="1" value="200" class="oms-input w-full h-9 px-3 tabular-nums">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-black/8">
                        <button type="button" @click="voucherModal = false" class="oms-btn-secondary h-9 px-3.5 text-[12.5px]">Batal</button>
                        <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">Simpan Voucher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
