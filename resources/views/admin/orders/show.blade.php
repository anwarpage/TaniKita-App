@extends('layouts.admin')

@section('title', 'Detail Order '.$order->order_number.' — TaniKita OMS')
@section('page_title', 'Detail Pesanan '.$order->order_number)
@section('page_subtitle', strtoupper($order->order_channel).' · '.$order->store?->name.' · '.$order->created_at->format('d M Y, H:i').' WITA')

@section('topbar_actions')
    <a href="{{ route('admin.orders.index') }}" class="px-3 h-9 inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-700">
        <x-lucide-arrow-left class="w-3.5 h-3.5" />
        <span>Kembali</span>
    </a>
    <a href="{{ route('orders.invoice', $order->order_number) }}" target="_blank" class="px-3 h-9 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold">
        <x-lucide-file-text class="w-3.5 h-3.5" />
        <span>Lihat &amp; Unduh Nota</span>
    </a>
@endsection

@section('admin_content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 grid sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">Informasi Pelanggan</div>
                    <div class="font-extrabold text-sm text-slate-900 mt-1">{{ $order->customer_name }}</div>
                    <div class="text-slate-600 mt-0.5">{{ $order->customer_phone }} · {{ $order->customer_email }}</div>
                    @if($order->po_number)
                        <div class="mt-2 inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold">PO: {{ $order->po_number }}</div>
                    @endif
                </div>
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">Fulfillment &amp; Alamat</div>
                    <div class="font-bold text-slate-900 mt-1">{{ $order->deliveryServiceLabel() }}</div>
                    <div class="text-emerald-700 font-semibold">{{ $order->delivery_slot }} @if($order->delivery_date) ({{ $order->delivery_date->format('d M Y') }}) @endif</div>
                    @if($order->pickup_code)
                        <div class="mt-1 inline-block px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-900 font-extrabold">Kode Ambil: {{ $order->pickup_code }}</div>
                    @endif
                    <p class="text-slate-600 mt-1.5 leading-relaxed">{{ $order->shipping_address }}</p>
                    @if($order->notes)
                        <p class="text-slate-500 mt-1 italic">Catatan: "{{ $order->notes }}"</p>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-extrabold text-slate-900">Rincian Item Pesanan</div>
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] uppercase text-slate-500">
                        <tr>
                            <th class="py-2.5 px-5">Produk</th>
                            <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($order->items as $item)
                            <tr>
                                <td class="py-3 px-5">
                                    <div class="font-bold text-slate-900">{{ $item->product_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $item->unit }}</div>
                                </td>
                                <td class="py-3 px-3 text-right tabular-nums">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center font-bold">{{ $item->quantity }}</td>
                                <td class="py-3 px-5 text-right font-extrabold tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="p-5 bg-slate-50 border-t border-slate-200 space-y-1.5 text-xs max-w-xs ml-auto">
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-bold tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Ongkos Kirim</span><span class="font-bold tabular-nums">{{ $order->delivery_fee === 0 ? 'GRATIS' : 'Rp '.number_format($order->delivery_fee, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                        <span>Total</span>
                        <span class="text-emerald-700 tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
                <h2 class="text-sm font-extrabold text-slate-900">Kontrol Proses &amp; Pembayaran</h2>
                <div class="space-y-1">
                    <div>Metode: <strong>{{ $order->paymentMethodLabel() }}</strong></div>
                    <div>Status Bayar: <strong class="{{ $order->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $order->paymentStatusLabel() }}</strong></div>
                    @if($order->payment_due_at)
                        <div>Jatuh Tempo Faktur: <strong class="text-rose-700">{{ $order->payment_due_at->format('d M Y') }}</strong></div>
                    @endif
                    @if($order->midtrans_transaction_id)
                        <div>Midtrans TX: <code class="text-[11px]">{{ $order->midtrans_transaction_id }}</code></div>
                    @endif
                </div>

                <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="space-y-3 pt-3 border-t border-slate-100">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Status Pengiriman / Pesanan</label>
                        <select name="order_status" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold">
                            @foreach(['pending' => 'Menunggu Bayar', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Sedang Disiapkan', 'ready_for_pickup' => 'Siap Diambil di Gerai', 'out_for_delivery' => 'Sedang Diantar Kurir', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $v)
                                <option value="{{ $k }}" @selected($order->order_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Status Pembayaran</label>
                        <select name="payment_status" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold">
                            @foreach(['unpaid' => 'Menunggu Bayar / Faktur', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'] as $k => $v)
                                <option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                        Simpan Perubahan Status
                    </button>
                </form>

                @if(! in_array($order->payment_method, ['cod', 'b2b_invoice'], true))
                    <form action="{{ route('admin.orders.sync_midtrans', $order) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold cursor-pointer">
                            Sinkronkan Status dari Midtrans
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
