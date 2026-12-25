@extends('layouts.admin')

@section('title', 'Detail Order '.$order->order_number.' — TaniKita OMS')
@section('page_title', 'Pesanan '.$order->order_number)
@section('page_subtitle', strtoupper($order->order_channel).' · '.$order->store?->name.' · '.$order->created_at->format('d M Y, H:i').' WITA')

@section('topbar_actions')
    <a href="{{ route('admin.orders.index') }}" class="oms-btn-secondary h-9 px-3 text-[12.5px]">
        <x-lucide-arrow-left class="w-3.5 h-3.5" />
        <span>Kembali</span>
    </a>
    <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" class="oms-btn-secondary h-9 px-3 text-[12.5px]">
        <x-lucide-file-text class="w-3.5 h-3.5" />
        <span>Lihat Nota</span>
    </a>
    @if($nextAction = $order->nextOperationalAction())
        <form action="{{ route('admin.orders.status', $order) }}" method="POST">
            @csrf
            @method('PATCH')
            <input type="hidden" name="order_status" value="{{ $nextAction['order_status'] }}">
            @if($nextAction['payment_status'])
                <input type="hidden" name="payment_status" value="{{ $nextAction['payment_status'] }}">
            @endif
            <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">
                {{ $nextAction['label'] }}
            </button>
        </form>
    @endif
@endsection

@section('admin_content')
    @php
        $steps = [
            ['key' => 'pending', 'label' => 'Order Masuk'],
            ['key' => 'confirmed', 'label' => 'Dikonfirmasi'],
            ['key' => 'preparing', 'label' => 'Disiapkan'],
            ['key' => $order->isPickup() ? 'ready_for_pickup' : 'out_for_delivery', 'label' => $order->isPickup() ? 'Siap Diambil' : 'Diantar Kurir'],
            ['key' => 'completed', 'label' => 'Selesai'],
        ];
        $statusOrderMap = [
            'pending' => 0,
            'confirmed' => 1,
            'preparing' => 2,
            'ready_for_pickup' => 3,
            'out_for_delivery' => 3,
            'completed' => 4,
            'cancelled' => -1,
        ];
        $currentIdx = $statusOrderMap[$order->order_status] ?? 0;
        $grossSubtotal = $order->grossSubtotal();
    @endphp

    {{-- Fulfillment Progress Stepper --}}
    <section class="oms-surface p-4 sm:p-5">
        @if($order->order_status === 'cancelled')
            <div class="flex items-center gap-3 text-[#a61d24]">
                <x-lucide-x-circle class="w-5 h-5 shrink-0" />
                <div>
                    <div class="text-[13.5px] font-semibold">Pesanan Dibatalkan</div>
                    <p class="text-[12px] text-[#58605b]">Stok cabang sudah dikembalikan secara otomatis ke inventaris.</p>
                </div>
            </div>
        @else
            <ol class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($steps as $i => $step)
                    @php
                        $done = $i < $currentIdx || ($i === 4 && $currentIdx === 4);
                        $current = $i === $currentIdx && $currentIdx < 4;
                    @endphp
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full flex items-center justify-center text-[12px] font-semibold shrink-0 tabular-nums {{ $done ? 'bg-[#135031] text-white' : ($current ? 'bg-[#ebf4ef] text-[#135031] ring-2 ring-[#135031]' : 'bg-[#eff1ee] text-[#6c7570]') }}">
                            @if($done)
                                <x-lucide-check class="w-3.5 h-3.5" />
                            @else
                                {{ $i + 1 }}
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="text-[12.5px] font-semibold truncate {{ ($done || $current) ? 'text-[#141816]' : 'text-[#6c7570]' }}">{{ $step['label'] }}</div>
                            @if($current)
                                <div class="text-[11px] text-[#135031] font-medium">Tahap saat ini</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if($order->isOverdueInvoice())
        <div class="rounded-xl bg-[#fef0f0] border border-[#a61d24]/20 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[13px] text-[#a61d24]">
            <div class="flex items-center gap-2 font-medium">
                <x-lucide-alert-triangle class="w-4 h-4 shrink-0" />
                <span>Faktur Tempo B2B jatuh tempo sejak <strong>{{ $order->payment_due_at->format('d M Y') }}</strong>. Segera lakukan penagihan ke PIC mitra.</span>
            </div>
            <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="order_status" value="{{ $order->order_status }}">
                <input type="hidden" name="payment_status" value="paid">
                <button type="submit" class="h-8 px-3 rounded-lg bg-[#a61d24] hover:bg-[#8c161c] text-white text-[12px] font-semibold cursor-pointer">
                    Tandai Lunas
                </button>
            </form>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            {{-- Customer & Fulfillment Summary --}}
            <section class="oms-surface p-5 grid sm:grid-cols-2 gap-5 text-[13px]">
                <div class="space-y-1.5">
                    <div class="text-[11.5px] font-semibold text-[#6c7570]">Pelanggan &amp; Kanal</div>
                    <div class="text-[15px] font-semibold text-[#141816]">{{ $order->customer_name }}</div>
                    <div class="text-[#58605b]">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="px-2 py-0.5 rounded-md bg-[#eff1ee] text-[#424b46] text-[11px] font-semibold">{{ strtoupper($order->order_channel) }}</span>
                        @if($order->po_number)
                            <span class="px-2 py-0.5 rounded-md bg-[#fef7e6] text-[#924c0a] font-mono text-[11px] font-semibold">PO: {{ $order->po_number }}</span>
                        @endif
                        @if($order->b2bProfile)
                            <span class="px-2 py-0.5 rounded-md bg-[#ebf4ef] text-[#135031] text-[11px] font-semibold">{{ $order->b2bProfile->company_name }}</span>
                        @endif
                    </div>
                </div>

                <div class="space-y-1.5 sm:border-l sm:border-black/8 sm:pl-5">
                    <div class="text-[11.5px] font-semibold text-[#6c7570]">Logistik &amp; Pengiriman</div>
                    <div class="font-semibold text-[#141816]">{{ $order->courierLabel() }} · {{ $order->deliveryServiceLabel() }}</div>
                    <div class="text-[#135031] font-medium">
                        {{ $order->delivery_slot }}
                        @if($order->delivery_date)
                            ({{ $order->delivery_date->format('d M Y') }})
                        @endif
                    </div>
                    @if($order->delivery_distance_km || $order->estimated_eta_minutes)
                        <div class="text-[12px] text-[#58605b] tabular-nums">
                            @if($order->delivery_distance_km) Jarak {{ number_format($order->delivery_distance_km, 1, ',', '.') }} km @endif
                            @if($order->estimated_eta_minutes) · Estimasi {{ $order->estimated_eta_minutes }} mnt @endif
                        </div>
                    @endif
                    @if($order->pickup_code)
                        <div class="inline-block px-2.5 py-1 rounded-lg bg-[#ebf4ef] text-[#135031] font-mono text-[12px] font-semibold">
                            Kode Ambil: {{ $order->pickup_code }}
                        </div>
                    @endif
                    <p class="text-[12.5px] text-[#58605b] leading-relaxed">{{ $order->shipping_address }}</p>
                    @if($order->notes)
                        <p class="text-[12px] text-[#58605b] bg-[#f8f9f7] border border-black/6 rounded-lg px-3 py-2">
                            Catatan pelanggan: "{{ $order->notes }}"
                        </p>
                    @endif
                </div>
            </section>

            {{-- Order Line Items & Reconciled Financial Math --}}
            <section class="oms-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between">
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Rincian Item Pesanan ({{ $order->items->count() }} SKU)</h2>
                    <span class="text-[12px] text-[#58605b] tabular-nums">No. Faktur: {{ $order->displayInvoiceNumber() }}</span>
                </div>
                <div class="oms-ledger-wrap">
                    <table class="oms-ledger text-[13px]">
                        <thead>
                            <tr>
                                <th class="pl-5">Produk</th>
                                <th class="text-right">Harga Satuan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-right pr-5">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <th scope="row" class="pl-5">
                                        <div class="font-medium text-[#141816]">{{ $item->product_name }}</div>
                                        <div class="text-[12px] text-[#6c7570]">{{ $item->unit }}</div>
                                    </th>
                                    <td class="text-right tabular-nums">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-center font-semibold tabular-nums">{{ $item->quantity }}</td>
                                    <td class="text-right pr-5 font-semibold tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Reconciled Totals (Matches Order::grossSubtotal() arithmetic) --}}
                <div class="p-5 bg-[#f8f9f7] border-t border-black/8">
                    <div class="max-w-xs ml-auto space-y-2 text-[13px] tabular-nums">
                        <div class="flex justify-between text-[#58605b]">
                            <span>Subtotal Produk</span>
                            <span class="font-medium text-[#141816]">Rp {{ number_format($grossSubtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($order->discount_amount > 0)
                            <div class="flex justify-between text-[#135031]">
                                <span>Diskon Katalog / B2B</span>
                                <span class="font-medium">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($order->voucher_discount > 0)
                            <div class="flex justify-between text-[#135031]">
                                <span>Voucher {{ $order->voucher_code ? "({$order->voucher_code})" : '' }}</span>
                                <span class="font-medium">-Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-[#58605b]">
                            <span>Ongkos Kirim</span>
                            <span class="font-medium text-[#141816]">{{ $order->delivery_fee === 0 ? 'GRATIS' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[15px] font-semibold text-[#141816] pt-2.5 border-t border-black/10">
                            <span>Total Akhir</span>
                            <span class="text-[#135031]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Right Rail Inspector: Payment & Manual Control --}}
        <aside class="lg:col-span-4 space-y-4">
            <section class="oms-surface p-5 space-y-4 text-[13px]">
                <h2 class="text-[14.5px] font-semibold text-[#141816]">Pembayaran &amp; Kontrol Status</h2>

                <dl class="divide-y divide-black/6 text-[12.5px]">
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-[#58605b]">Metode</dt>
                        <dd class="font-semibold text-[#141816] text-right">{{ $order->paymentMethodLabel() }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-[#58605b]">Status Bayar</dt>
                        <dd>
                            <x-admin.status-dot
                                :tone="$order->payment_status === 'paid' ? 'success' : ($order->isOverdueInvoice() ? 'danger' : 'warn')"
                                :label="$order->paymentStatusLabel()"
                            />
                        </dd>
                    </div>
                    @if($order->paid_at)
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-[#58605b]">Waktu Lunas</dt>
                            <dd class="font-medium tabular-nums">{{ $order->paid_at->format('d M Y, H:i') }}</dd>
                        </div>
                    @endif
                    @if($order->payment_due_at)
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-[#58605b]">Jatuh Tempo</dt>
                            <dd class="font-semibold tabular-nums {{ $order->isOverdueInvoice() ? 'text-[#a61d24]' : 'text-[#924c0a]' }}">{{ $order->payment_due_at->format('d M Y') }}</dd>
                        </div>
                    @endif
                    @if($order->midtrans_transaction_id)
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-[#58605b]">Midtrans TX</dt>
                            <dd class="font-mono text-[11.5px] truncate max-w-[170px]">{{ $order->midtrans_transaction_id }}</dd>
                        </div>
                    @endif
                </dl>

                <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="space-y-3 pt-3 border-t border-black/8">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Ubah Status Pesanan</label>
                        <select name="order_status" class="oms-input w-full h-9 px-3 text-[12.5px] font-medium">
                            @foreach(['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Sedang Disiapkan', 'ready_for_pickup' => 'Siap Diambil di Gerai', 'out_for_delivery' => 'Sedang Diantar Kurir', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $v)
                                <option value="{{ $k }}" @selected($order->order_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Ubah Status Pembayaran</label>
                        <select name="payment_status" class="oms-input w-full h-9 px-3 text-[12.5px] font-medium">
                            @foreach(['unpaid' => 'Menunggu Bayar / Faktur', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'] as $k => $v)
                                <option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="oms-btn-primary w-full h-9 text-[12.5px]">
                        Simpan Perubahan Status
                    </button>
                </form>

                @if(! in_array($order->payment_method, ['cod', 'b2b_invoice'], true))
                    <form action="{{ route('admin.orders.sync_midtrans', $order) }}" method="POST">
                        @csrf
                        <button type="submit" class="oms-btn-secondary w-full h-9 text-[12.5px]">
                            <x-lucide-refresh-cw class="w-3.5 h-3.5" />
                            <span>Sinkronkan dari Midtrans</span>
                        </button>
                    </form>
                @endif
            </section>
        </aside>
    </div>
@endsection
