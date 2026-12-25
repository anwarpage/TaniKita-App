@extends('layouts.admin')

@section('title', 'Panel Admin TaniKita — Ringkasan Bisnis OMS')
@section('page_title', 'Ringkasan Bisnis & Operasional')
@section('page_subtitle', 'Pantau kesehatan omzet lintas kanal, kecepatan fulfillment, piutang B2B, dan stok cabang secara real-time.')

@section('topbar_actions')
    <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2 max-w-full">
        <div class="inline-flex rounded-lg bg-[#eff1ee] p-0.5 text-[12px] font-medium">
            @foreach([7 => '7 Hari', 14 => '14 Hari', 30 => '30 Hari'] as $days => $label)
                <a
                    href="{{ route('admin.dashboard', array_filter(['store_id' => $selectedStoreId, 'range' => $days])) }}"
                    class="px-2.5 py-1 rounded-md transition whitespace-nowrap {{ $rangeDays === $days ? 'bg-white text-[#141816] font-semibold shadow-2xs' : 'text-[#58605b] hover:text-[#141816]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($stores->count() > 1)
            <input type="hidden" name="range" value="{{ $rangeDays }}">
            <select
                name="store_id"
                aria-label="Filter cabang"
                onchange="this.form.submit()"
                class="oms-input h-9 px-2.5 text-[12.5px] font-medium max-w-[180px] sm:max-w-none"
            >
                <option value="">Semua Cabang ({{ $stores->count() }})</option>
                @foreach($stores as $st)
                    <option value="{{ $st->id }}" @selected($selectedStoreId === $st->id)>{{ $st->name }}</option>
                @endforeach
            </select>
        @endif
    </form>

    @if(auth()->user()->hasPermission('orders'))
        <a
            href="{{ route('admin.orders.export', array_filter(['store_id' => $selectedStoreId])) }}"
            class="oms-btn-secondary h-9 px-3 text-[12.5px] whitespace-nowrap"
        >
            <x-lucide-download class="w-3.5 h-3.5 text-[#58605b]" />
            <span class="hidden sm:inline">Export CSV</span>
        </a>
    @endif
@endsection

@section('admin_content')
    @php
        $totalChannelMix = max(1, $stats['retail_paid'] + $stats['b2b_paid'] + $stats['tanibox_paid']);
        $retailPct = round(($stats['retail_paid'] / $totalChannelMix) * 100, 1);
        $b2bPct = round(($stats['b2b_paid'] / $totalChannelMix) * 100, 1);
        $taniboxPct = round(($stats['tanibox_paid'] / $totalChannelMix) * 100, 1);

        $alerts = [];
        if ($stats['orders_to_process'] > 0 && auth()->user()->hasPermission('orders')) {
            $alerts[] = [
                'tone' => 'warn',
                'icon' => 'lucide-clock',
                'label' => "{$stats['orders_to_process']} pesanan perlu dikemas",
                'cta' => 'Proses sekarang',
                'href' => route('admin.orders.index', array_filter(['queue' => 'to_process', 'store_id' => $selectedStoreId])),
            ];
        }
        if ($stats['b2b_overdue_count'] > 0 && auth()->user()->hasPermission('orders')) {
            $alerts[] = [
                'tone' => 'danger',
                'icon' => 'lucide-alert-triangle',
                'label' => "{$stats['b2b_overdue_count']} faktur B2B jatuh tempo (Rp ".number_format($stats['b2b_overdue_amount'], 0, ',', '.').')',
                'cta' => 'Tinjau piutang',
                'href' => route('admin.orders.index', array_filter(['queue' => 'overdue', 'store_id' => $selectedStoreId])),
            ];
        }
        if ($stats['out_of_stock_count'] > 0 && auth()->user()->hasPermission('inventory')) {
            $alerts[] = [
                'tone' => 'danger',
                'icon' => 'lucide-package-x',
                'label' => "{$stats['out_of_stock_count']} SKU stok habis (0)",
                'cta' => 'Restock cabang',
                'href' => route('admin.inventory.index', array_filter(['stock_filter' => 'out', 'store_id' => $selectedStoreId])),
            ];
        }
        if (($stats['pending_b2b'] + $stats['new_rfq']) > 0 && auth()->user()->hasPermission('b2b')) {
            $alerts[] = [
                'tone' => 'info',
                'icon' => 'lucide-building-2',
                'label' => "{$stats['pending_b2b']} mitra B2B pending · {$stats['new_rfq']} RFQ baru",
                'cta' => 'Buka B2B',
                'href' => route('admin.b2b.index'),
            ];
        }
        if ($stats['tanibox_due_soon'] > 0 && auth()->user()->hasPermission('tanibox')) {
            $alerts[] = [
                'tone' => 'info',
                'icon' => 'lucide-truck',
                'label' => "{$stats['tanibox_due_soon']} kirim TaniBox dalam 48 jam",
                'cta' => 'Jadwal kirim',
                'href' => route('admin.tanibox.index'),
            ];
        }

        $growthFormatted = ($stats['gmv_growth_pct'] >= 0 ? '+' : '').number_format($stats['gmv_growth_pct'], 1, ',', '.').'%';
    @endphp

    {{-- Operational Action Strip ("Butuh Tindakan Hari Ini") --}}
    @if(! empty($alerts))
        <section aria-label="Prioritas tindakan hari ini" class="oms-surface p-3.5 sm:p-4">
            <div class="flex items-center justify-between gap-2 mb-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#d97706]"></span>
                    <h2 class="text-[13px] font-semibold text-[#141816]">Butuh Tindakan Hari Ini</h2>
                </div>
                <span class="text-[11.5px] text-[#58605b] tabular-nums">{{ count($alerts) }} antrean aktif</span>
            </div>
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2">
                @foreach($alerts as $al)
                    @php
                        $chipCls = match ($al['tone']) {
                            'danger' => 'bg-[#fef0f0] border-[#a61d24]/15 text-[#a61d24] hover:border-[#a61d24]/35',
                            'warn' => 'bg-[#fef7e6] border-[#924c0a]/15 text-[#924c0a] hover:border-[#924c0a]/35',
                            default => 'bg-[#eef4fb] border-[#1e4d82]/15 text-[#1e4d82] hover:border-[#1e4d82]/35',
                        };
                    @endphp
                    <a href="{{ $al['href'] }}" class="rounded-xl border px-3.5 py-2.5 flex items-center justify-between gap-3 transition {{ $chipCls }}">
                        <span class="flex items-center gap-2 text-[12.5px] font-medium min-w-0">
                            <x-dynamic-component :component="$al['icon']" class="w-4 h-4 shrink-0" />
                            <span class="truncate">{{ $al['label'] }}</span>
                        </span>
                        <span class="text-[11.5px] font-semibold shrink-0 underline underline-offset-2">{{ $al['cta'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Executive KPI Strip (Shareholder & Ops Value) --}}
    <section aria-label="Indikator kinerja utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.stat-card
            label="Omzet Lunas ({{ $rangeDays }} Hari)"
            :value="'Rp '.number_format($stats['period_gmv'], 0, ',', '.')"
            :delta="$growthFormatted"
            :delta-positive="$stats['gmv_growth_pct'] >= 0"
            :subtext="'Hari ini Rp '.number_format($stats['revenue_today'], 0, ',', '.').' · Total GMV Rp '.number_format($stats['gmv_total'], 0, ',', '.')"
            icon="lucide-trending-up"
            tone="brand"
            :href="auth()->user()->hasPermission('orders') ? route('admin.orders.index', array_filter(['payment_status' => 'paid', 'store_id' => $selectedStoreId])) : null"
        />

        <x-admin.stat-card
            label="Rata-Rata Order (AOV · {{ $rangeDays }} Hari)"
            :value="$stats['period_paid_count'] > 0 ? 'Rp '.number_format($stats['aov'], 0, ',', '.') : 'Rp 0'"
            :subtext="'Dari '.$stats['period_paid_count'].' transaksi lunas · '.$stats['orders_today'].' order masuk hari ini'"
            icon="lucide-receipt"
            :href="auth()->user()->hasPermission('orders') ? route('admin.orders.index', array_filter(['store_id' => $selectedStoreId])) : null"
        />

        <x-admin.stat-card
            label="Tingkat Penyelesaian ({{ $rangeDays }} Hari)"
            :value="number_format($stats['fulfillment_rate'], 1, ',', '.').'%'"
            :subtext="$stats['period_completed'].' dari '.$stats['period_non_cancelled'].' order selesai · '.$stats['orders_to_process'].' perlu disiapkan · '.$stats['orders_in_delivery'].' dalam kirim'"
            icon="lucide-check-circle-2"
            :tone="$stats['orders_to_process'] > 0 ? 'warn' : 'brand'"
            :href="auth()->user()->hasPermission('orders') ? route('admin.orders.index', array_filter(['queue' => 'to_process', 'store_id' => $selectedStoreId])) : null"
        />

        <x-admin.stat-card
            label="Kesehatan Stok & Piutang B2B"
            :value="$stats['low_stock_count'].' SKU Kritis'"
            :subtext="$stats['out_of_stock_count'].' habis (0) · Piutang NET Rp '.number_format($stats['b2b_outstanding'], 0, ',', '.')"
            icon="lucide-shield-alert"
            :tone="($stats['out_of_stock_count'] > 0 || $stats['b2b_overdue_count'] > 0) ? 'danger' : 'neutral'"
            :href="auth()->user()->hasPermission('inventory') ? route('admin.inventory.index', array_filter(['stock_filter' => 'low', 'store_id' => $selectedStoreId])) : null"
        />
    </section>

    {{-- Revenue Trend Chart + Channel & Branch Performance --}}
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Interactive SVG Trend Chart --}}
        <section
            class="lg:col-span-7 oms-surface p-5 flex flex-col justify-between gap-4"
            x-data="{
                points: @js($trend),
                maxVal: {{ (int) $maxTrend }},
                activeIdx: {{ count($trend) - 1 }},
                rupiah(v) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(v || 0));
                },
                get activePoint() {
                    return this.points[this.activeIdx] || { label: '-', amount: 0, orders: 0 };
                }
            }"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Tren Pendapatan Harian ({{ $rangeDays }} Hari Terakhir)</h2>
                    <p class="text-[12px] text-[#58605b] mt-0.5">Nilai pembayaran lunas Retail &amp; B2B berdasarkan tanggal pelunasan</p>
                </div>
                <div class="text-right tabular-nums bg-[#f6f7f5] border border-black/8 rounded-xl px-3 py-1.5">
                    <div class="text-[11px] font-medium text-[#58605b]" x-text="activePoint.label"></div>
                    <div class="text-[14px] font-semibold text-[#135031]" x-text="rupiah(activePoint.amount)"></div>
                    <div class="text-[11px] text-[#58605b]" x-text="`${activePoint.orders} transaksi`"></div>
                </div>
            </div>

            {{-- Crisp Vector Bar Chart with Hover & Keyboard Inspection --}}
            <div class="relative pt-2">
                <div class="grid items-end gap-1.5 sm:gap-2 h-48 border-b border-black/10 pb-2" style="grid-template-columns: repeat({{ count($trend) }}, minmax(0, 1fr));">
                    @foreach($trend as $idx => $point)
                        @php
                            $pct = $maxTrend > 0 ? max($point['amount'] > 0 ? 8 : 3, (int) round(($point['amount'] / $maxTrend) * 100)) : 3;
                        @endphp
                        <button
                            type="button"
                            @mouseenter="activeIdx = {{ $idx }}"
                            @focus="activeIdx = {{ $idx }}"
                            @click="activeIdx = {{ $idx }}"
                            aria-label="{{ $point['label'] }}: Rp {{ number_format($point['amount'], 0, ',', '.') }} ({{ $point['orders'] }} order)"
                            class="group h-full flex flex-col items-center justify-end gap-1 focus:outline-none cursor-pointer"
                        >
                            <div
                                class="w-full max-w-[34px] rounded-t-md transition-colors duration-150"
                                :class="activeIdx === {{ $idx }} ? 'bg-[#135031]' : '{{ $point['amount'] > 0 ? 'bg-[#1b6b42]/45 group-hover:bg-[#135031]/80' : 'bg-black/8' }}'"
                                style="height: {{ $pct }}%"
                            ></div>
                        </button>
                    @endforeach
                </div>
                <div class="grid gap-1 mt-2 text-center" style="grid-template-columns: repeat({{ count($trend) }}, minmax(0, 1fr));">
                    @foreach($trend as $idx => $point)
                        @php
                            $showLabel = $rangeDays <= 7 || $idx === 0 || $idx === count($trend) - 1 || $idx % ($rangeDays === 30 ? 5 : 2) === 0;
                        @endphp
                        <span
                            class="text-[11px] tabular-nums truncate {{ $showLabel ? 'text-[#58605b]' : 'text-transparent select-none' }}"
                            :class="activeIdx === {{ $idx }} ? '!text-[#141816] font-semibold' : ''"
                        >
                            {{ $point['short_label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-black/8 text-[12px] text-[#58605b] tabular-nums">
                <span>Total {{ $rangeDays }} hari: <strong class="text-[#141816]">Rp {{ number_format($stats['period_gmv'], 0, ',', '.') }}</strong> ({{ $stats['period_paid_count'] }} order)</span>
                <span>Periode sebelumnya: <strong class="text-[#141816]">Rp {{ number_format($stats['prev_period_gmv'], 0, ',', '.') }}</strong></span>
            </div>
        </section>

        {{-- Revenue Composition & Branch Leaderboard --}}
        <section class="lg:col-span-5 oms-surface p-5 flex flex-col justify-between gap-5">
            <div class="space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Komposisi Kanal (All-Time Lunas)</h2>
                    <span class="text-[12px] font-semibold text-[#141816] tabular-nums">Rp {{ number_format($stats['gmv_total'], 0, ',', '.') }}</span>
                </div>

                {{-- Proportional Stacked Bar --}}
                <div class="h-2.5 w-full rounded-full bg-[#eff1ee] overflow-hidden flex" aria-label="Proporsi pendapatan per kanal">
                    <div class="bg-[#135031] h-full" style="width: {{ $retailPct }}%" title="Retail {{ $retailPct }}%"></div>
                    <div class="bg-[#d97706] h-full" style="width: {{ $b2bPct }}%" title="B2B {{ $b2bPct }}%"></div>
                    <div class="bg-[#2563eb] h-full" style="width: {{ $taniboxPct }}%" title="TaniBox {{ $taniboxPct }}%"></div>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-[12px]">
                    <div class="rounded-xl bg-[#f8f9f7] border border-black/6 p-2.5">
                        <div class="flex items-center gap-1.5 text-[#58605b]">
                            <span class="w-2 h-2 rounded-full bg-[#135031]"></span>
                            <span>Retail</span>
                        </div>
                        <div class="font-semibold text-[#141816] mt-1 tabular-nums">Rp {{ number_format($stats['retail_paid'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-[#58605b] tabular-nums">{{ $retailPct }}%</div>
                    </div>
                    <div class="rounded-xl bg-[#f8f9f7] border border-black/6 p-2.5">
                        <div class="flex items-center gap-1.5 text-[#58605b]">
                            <span class="w-2 h-2 rounded-full bg-[#d97706]"></span>
                            <span>B2B</span>
                        </div>
                        <div class="font-semibold text-[#141816] mt-1 tabular-nums">Rp {{ number_format($stats['b2b_paid'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-[#58605b] tabular-nums">{{ $b2bPct }}%</div>
                    </div>
                    <div class="rounded-xl bg-[#f8f9f7] border border-black/6 p-2.5">
                        <div class="flex items-center gap-1.5 text-[#58605b]">
                            <span class="w-2 h-2 rounded-full bg-[#2563eb]"></span>
                            <span>TaniBox</span>
                        </div>
                        <div class="font-semibold text-[#141816] mt-1 tabular-nums">Rp {{ number_format($stats['tanibox_paid'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-[#58605b] tabular-nums">{{ $taniboxPct }}% · {{ $stats['active_tanibox'] }} aktif</div>
                    </div>
                </div>

                @if($stats['b2b_outstanding'] > 0)
                    <div class="rounded-xl {{ $stats['b2b_overdue_count'] > 0 ? 'bg-[#fef0f0] border-[#a61d24]/20 text-[#a61d24]' : 'bg-[#fef7e6] border-[#924c0a]/20 text-[#924c0a]' }} border px-3.5 py-2.5 flex items-center justify-between gap-2 text-[12.5px]">
                        <span class="font-medium">
                            Piutang Faktur Tempo B2B
                            @if($stats['b2b_overdue_count'] > 0)
                                ({{ $stats['b2b_overdue_count'] }} jatuh tempo)
                            @endif
                        </span>
                        <strong class="font-semibold tabular-nums">Rp {{ number_format($stats['b2b_outstanding'], 0, ',', '.') }}</strong>
                    </div>
                @endif
            </div>

            {{-- Branch Performance Ledger --}}
            <div class="pt-3 border-t border-black/8">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[12.5px] font-semibold text-[#141816]">Performa Cabang (Top Omzet)</span>
                    <span class="text-[11px] text-[#58605b] tabular-nums">{{ $branchPerformance->count() }} cabang</span>
                </div>
                <div class="divide-y divide-black/6 text-[12.5px] max-h-[210px] overflow-y-auto pr-1 tk-scroll">
                    @foreach($branchPerformance as $branch)
                        <div class="py-2 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-medium text-[#141816] truncate">{{ $branch->name }}</div>
                                <div class="text-[11.5px] text-[#58605b] tabular-nums">
                                    {{ $branch->orders_count }} order · {{ $branch->active_orders_count }} aktif
                                </div>
                            </div>
                            <div class="font-semibold text-[#141816] tabular-nums shrink-0">
                                Rp {{ number_format((int) $branch->paid_revenue, 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- Priority Operational Queues + Top Products --}}
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Active Fulfillment Queue with One-Click Action --}}
        <section class="lg:col-span-7 oms-surface overflow-hidden">
            <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Antrean Fulfillment Prioritas</h2>
                    <p class="text-[12px] text-[#58605b]">Pesanan aktif siap diproses langsung dari ringkasan</p>
                </div>
                @if(auth()->user()->hasPermission('orders'))
                    <a href="{{ route('admin.orders.index', array_filter(['queue' => 'to_process', 'store_id' => $selectedStoreId])) }}" class="inline-flex items-center gap-1 text-[12.5px] font-semibold text-[#135031] hover:underline">
                        <span>Kelola semua</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>

            @if($priorityOrders->isEmpty())
                <x-admin.empty-state
                    icon="lucide-check-circle-2"
                    title="Antrean fulfillment bersih"
                    description="Seluruh pesanan yang masuk sudah diproses dan diselesaikan."
                />
            @else
                <div class="divide-y divide-black/6">
                    @foreach($priorityOrders as $order)
                        @php
                            $nextAction = $order->nextOperationalAction();
                            $statusTone = match ($order->order_status) {
                                'confirmed' => 'warn',
                                'preparing' => 'info',
                                'ready_for_pickup', 'out_for_delivery' => 'success',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="px-5 py-3.5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 hover:bg-[#f8faf8] transition-colors">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-[13px] font-semibold text-[#141816] hover:text-[#135031] tabular-nums">
                                        {{ $order->order_number }}
                                    </a>
                                    <x-admin.status-dot :tone="$statusTone" :label="$order->orderStatusLabel()" />
                                    @if($order->isB2b())
                                        <span class="px-1.5 py-0.5 rounded bg-[#fef7e6] text-[#924c0a] text-[10.5px] font-semibold">B2B</span>
                                    @endif
                                    @if($order->pickup_code)
                                        <span class="px-1.5 py-0.5 rounded bg-[#ebf4ef] text-[#135031] text-[10.5px] font-mono font-semibold">{{ $order->pickup_code }}</span>
                                    @endif
                                </div>
                                <div class="text-[12px] text-[#58605b] truncate mt-0.5">
                                    {{ $order->customer_name }} · {{ $order->store?->name }} · {{ $order->items_count }} SKU · {{ $order->delivery_slot }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <div class="text-right tabular-nums">
                                    <div class="text-[13px] font-semibold text-[#141816]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                    <div class="text-[11px] text-[#58605b]">{{ $order->paymentStatusLabel() }}</div>
                                </div>
                                @if($nextAction && auth()->user()->hasPermission('orders'))
                                    <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="order_status" value="{{ $nextAction['order_status'] }}">
                                        @if($nextAction['payment_status'])
                                            <input type="hidden" name="payment_status" value="{{ $nextAction['payment_status'] }}">
                                        @endif
                                        <button type="submit" class="oms-btn-primary h-8 px-3 text-[12px] whitespace-nowrap">
                                            {{ $nextAction['label'] }}
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.orders.show', $order) }}" class="oms-btn-secondary h-8 px-2.5 text-[12px]">Detail</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Right Column: Top Selling Products + Critical Low Stock --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Top Selling Products --}}
            <section class="oms-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between">
                    <div>
                        <h2 class="text-[14.5px] font-semibold text-[#141816]">Produk Terlaris ({{ $rangeDays }} Hari)</h2>
                        <p class="text-[12px] text-[#58605b]">Kontribusi omzet tertinggi untuk panduan restock</p>
                    </div>
                </div>
                @if($topProducts->isEmpty())
                    <div class="px-5 py-8 text-center text-[12.5px] text-[#58605b]">Belum ada transaksi lunas pada periode ini.</div>
                @else
                    <div class="divide-y divide-black/6 text-[12.5px]">
                        @foreach($topProducts as $idx => $item)
                            <div class="px-5 py-2.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-5 h-5 rounded-md bg-[#eff1ee] text-[#424b46] text-[11px] font-semibold flex items-center justify-center shrink-0 tabular-nums">{{ $idx + 1 }}</span>
                                    <div class="min-w-0">
                                        <div class="font-medium text-[#141816] truncate">{{ $item->product_name }}</div>
                                        <div class="text-[11.5px] text-[#58605b] tabular-nums">{{ number_format((int) $item->total_qty) }} unit terjual</div>
                                    </div>
                                </div>
                                <div class="font-semibold text-[#141816] tabular-nums shrink-0">
                                    Rp {{ number_format((int) $item->total_revenue, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Critical Restock Queue --}}
            <section class="oms-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between">
                    <div>
                        <h2 class="text-[14.5px] font-semibold text-[#141816]">SKU Perlu Restock Segera</h2>
                        <p class="text-[12px] text-[#58605b]">Stok aktif &le; 10 unit di cabang</p>
                    </div>
                    @if(auth()->user()->hasPermission('inventory'))
                        <a href="{{ route('admin.inventory.index', array_filter(['stock_filter' => 'low', 'store_id' => $selectedStoreId])) }}" class="inline-flex items-center gap-1 text-[12.5px] font-semibold text-[#135031] hover:underline">
                            <span>Buka stok</span>
                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                        </a>
                    @endif
                </div>
                @if($lowStockItems->isEmpty())
                    <div class="px-5 py-8 text-center text-[12.5px] text-[#135031] font-medium">
                        Seluruh stok aktif cabang dalam kondisi aman (&gt; 10 unit).
                    </div>
                @else
                    <div class="divide-y divide-black/6 text-[12.5px]">
                        @foreach($lowStockItems as $row)
                            <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-medium text-[#141816] truncate">{{ $row->product?->name }}</div>
                                    <div class="text-[11.5px] text-[#58605b] truncate">{{ $row->store?->name }} · {{ $row->product?->sku }}</div>
                                </div>
                                @if($row->stock <= 0)
                                    <x-admin.status-dot tone="danger" label="Habis (0)" />
                                @else
                                    <x-admin.status-dot tone="warn" :label="'Sisa '.$row->stock" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
