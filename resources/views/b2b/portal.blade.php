@extends('layouts.app')

@section('title', 'Portal Grosir B2B — TaniKita Bisnis')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[75vh] py-8">
        <div class="tk-wrap space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#1B6B42]">Portal Mitra Bisnis (B2B)</div>
                    <h1 class="text-2xl font-extrabold text-[#171A18] mt-0.5">
                        {{ $profile ? $profile->company_name : 'Pengajuan Mitra Bisnis' }}
                    </h1>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('b2b.index') }}" class="px-4 py-2 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18]">Info Program B2B</a>
                    <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-xl border border-[#171A18]/15 bg-white text-xs font-bold text-[#171A18]">Riwayat Pesanan</a>
                </div>
            </div>

            @if(! $profile)
                <div class="bg-white rounded-2xl border border-[#171A18]/10 p-10 text-center">
                    <h2 class="text-base font-extrabold text-[#171A18]">Anda Belum Terdaftar sebagai Mitra B2B</h2>
                    <p class="text-xs text-[#58605B] mt-1">Ajukan akun usaha Anda untuk mendapatkan akses harga grosir, MOQ fleksibel, dan termin pembayaran NET.</p>
                    <a href="{{ route('b2b.index') }}#daftar-mitra" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 rounded-xl bg-[#1B6B42] text-white text-xs font-extrabold">
                        <span>Daftar Mitra B2B Sekarang</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </div>
            @elseif(! $profile->isApproved())
                <div class="bg-white rounded-2xl border border-[#171A18]/10 p-6 sm:p-8 max-w-2xl">
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $profile->status === 'pending' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800' }}">
                        Status: {{ $profile->statusLabel() }}
                    </span>
                    <h2 class="text-lg font-extrabold text-[#171A18] mt-3">{{ $profile->company_name }} · {{ $profile->businessTypeLabel() }}</h2>
                    <p class="text-xs text-[#58605B] mt-1 leading-relaxed">
                        @if($profile->status === 'pending')
                            Tim B2B TaniKita sedang memverifikasi profil usaha Anda untuk menentukan persentase diskon grosir, termin pembayaran (Prepaid/NET 7/NET 14), dan limit kredit.
                        @elseif($profile->status === 'rejected')
                            Alasan penolakan: <strong>{{ $profile->rejection_reason ?: 'Data belum lengkap.' }}</strong> Anda dapat mengajukan kembali melalui halaman program B2B.
                        @else
                            Akun Mitra B2B Anda sedang ditangguhkan. Hubungi Tim B2B TaniKita untuk informasi lebih lanjut.
                        @endif
                    </p>
                    <dl class="mt-5 pt-4 border-t border-[#171A18]/10 grid sm:grid-cols-2 gap-3 text-xs">
                        <div><dt class="text-[#58605B]">PIC</dt><dd class="font-bold text-[#171A18]">{{ $profile->pic_name }} ({{ $profile->pic_phone }})</dd></div>
                        <div><dt class="text-[#58605B]">Cabang Pasokan</dt><dd class="font-bold text-[#171A18]">{{ $profile->preferredStore?->name }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-[#58605B]">Alamat Usaha</dt><dd class="font-bold text-[#171A18]">{{ $profile->business_address }}</dd></div>
                    </dl>
                </div>
            @else
                {{-- KPI Strip for Approved B2B Partner --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                        <div class="text-[11px] font-bold text-[#58605B]">Diskon Grosir Aktif</div>
                        <div class="text-2xl font-extrabold text-[#1B6B42] mt-1">{{ $profile->discount_percent }}%</div>
                        <div class="text-[11px] text-[#58605B] mt-0.5">{{ $profile->businessTypeLabel() }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                        <div class="text-[11px] font-bold text-[#58605B]">Termin Pembayaran</div>
                        <div class="text-lg font-extrabold text-[#171A18] mt-1">{{ $profile->paymentTermLabel() }}</div>
                        <div class="text-[11px] text-[#58605B] mt-0.5">Cabang: {{ $store?->name }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                        <div class="text-[11px] font-bold text-[#58605B]">Sisa Limit Kredit</div>
                        <div class="text-lg font-extrabold text-[#1B6B42] mt-1 tabular-nums">Rp {{ number_format($availableCredit, 0, ',', '.') }}</div>
                        <div class="text-[11px] text-[#58605B] mt-0.5">Terpakai: Rp {{ number_format($usedCredit, 0, ',', '.') }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                        <div class="text-[11px] font-bold text-[#58605B]">Total PO Dibuat</div>
                        <div class="text-2xl font-extrabold text-[#171A18] mt-1">{{ $b2bOrders->count() }}</div>
                        <div class="text-[11px] text-[#1B6B42] mt-0.5">Gratis ongkir ≥ Rp 500rb</div>
                    </div>
                </div>

                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Indogrosir-Style Quick-Order Purchase Order Form --}}
                @php
                    $b2bCatalogJs = $products->map(fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->sku,
                        'category' => $p->category?->name ?? '-',
                        'unit' => $p->unit,
                        'retail_price' => $p->price,
                        'b2b_price' => $p->b2bUnitPrice($profile),
                        'min_qty' => $p->b2b_min_qty,
                        'stock' => $store ? $p->stockForStore($store->id) : 0,
                    ])->values();
                    $b2bPortalConfig = [
                        'catalog' => $b2bCatalogJs,
                        'deliverySlot' => $b2bSlots[0]['value'] ?? 'Subuh B2B · 05:30 - 07:30 WITA',
                        'paymentMethod' => $profile->payment_term_days > 0 ? 'b2b_invoice' : 'bca_va',
                    ];
                @endphp

                <script>
                    window.tanikitaB2bPortal = function () {
                        const cfg = @json($b2bPortalConfig);
                        return {
                            catalog: cfg.catalog || [],
                            qtyMap: {},
                            search: '',
                            deliverySlot: cfg.deliverySlot,
                            paymentMethod: cfg.paymentMethod,
                            get filtered() {
                                const q = this.search.trim().toLowerCase();
                                if (!q) return this.catalog;
                                return this.catalog.filter((i) =>
                                    i.name.toLowerCase().includes(q) ||
                                    i.sku.toLowerCase().includes(q) ||
                                    i.category.toLowerCase().includes(q)
                                );
                            },
                            get selectedItems() {
                                return this.catalog.filter((i) => Number(this.qtyMap[i.id] || 0) > 0);
                            },
                            get subtotal() {
                                return this.selectedItems.reduce((sum, i) => sum + (i.b2b_price * Number(this.qtyMap[i.id] || 0)), 0);
                            },
                            get deliveryFee() {
                                if (this.subtotal === 0) return 0;
                                if (this.deliverySlot.toLowerCase().includes('ambil') || this.subtotal >= 500000) return 0;
                                return 25000;
                            },
                            get grandTotal() {
                                return this.subtotal + this.deliveryFee;
                            },
                            setMoq(item) {
                                if (item.stock < item.min_qty) return;
                                const cur = Number(this.qtyMap[item.id] || 0);
                                this.qtyMap[item.id] = cur === 0 ? item.min_qty : cur + 1;
                            },
                            rupiah(n) {
                                return window.formatRupiah(n);
                            },
                        };
                    };
                </script>

                <form
                    action="{{ route('b2b.po.store') }}"
                    method="POST"
                    class="grid lg:grid-cols-12 gap-6 items-start"
                    x-data="tanikitaB2bPortal()"
                >
                    @csrf

                    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                        <div class="p-4 sm:p-5 border-b border-[#171A18]/10 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-extrabold text-[#171A18]">Katalog Grosir Cepat (Quick PO)</h2>
                                <p class="text-xs text-[#58605B]">Klik <strong>+ MOQ</strong> atau ketik jumlah sesuai kebutuhan dapur Anda.</p>
                            </div>
                            <input
                                type="search"
                                x-model="search"
                                placeholder="Cari SKU / nama produk..."
                                class="h-9 w-full sm:w-60 rounded-xl border border-[#171A18]/15 bg-[#F6F7F5] px-3 text-xs outline-none focus:border-[#1B6B42] focus:bg-white"
                            >
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-[#F6F7F5] text-[#58605B] uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-4">Produk &amp; Satuan</th>
                                        <th class="py-2.5 px-3">Harga Grosir</th>
                                        <th class="py-2.5 px-3">MOQ / Stok</th>
                                        <th class="py-2.5 px-4 text-right">Jumlah PO</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#171A18]/8">
                                    <template x-for="item in filtered" :key="item.id">
                                        <tr :class="Number(qtyMap[item.id] || 0) > 0 ? 'bg-[#EFF8F3]/60' : ''">
                                            <td class="py-3 px-4">
                                                <div class="font-bold text-[#171A18]" x-text="item.name"></div>
                                                <div class="text-[11px] text-[#58605B]" x-text="`${item.sku} · ${item.unit} · ${item.category}`"></div>
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <div class="font-extrabold text-[#1B6B42] tabular-nums" x-text="rupiah(item.b2b_price)"></div>
                                                <div class="text-[10px] text-[#58605B] line-through tabular-nums" x-text="rupiah(item.retail_price)"></div>
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <div class="font-bold text-[#171A18]" x-text="`Min. ${item.min_qty}`"></div>
                                                <div class="text-[11px]" :class="item.stock >= item.min_qty ? 'text-[#58605B]' : 'text-rose-600 font-bold'" x-text="`Stok: ${item.stock}`"></div>
                                            </td>
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <input
                                                        type="number"
                                                        :name="`items[${item.id}]`"
                                                        x-model.number="qtyMap[item.id]"
                                                        min="0"
                                                        :max="item.stock"
                                                        :disabled="item.stock < item.min_qty"
                                                        placeholder="0"
                                                        class="w-16 h-8 rounded-lg border border-[#171A18]/20 text-center text-xs font-extrabold tabular-nums disabled:bg-gray-100"
                                                    >
                                                    <button
                                                        type="button"
                                                        @click="setMoq(item)"
                                                        :disabled="item.stock < item.min_qty"
                                                        class="px-2.5 h-8 rounded-lg bg-[#EFF8F3] hover:bg-[#1B6B42] hover:text-white text-[#135031] text-[11px] font-extrabold transition disabled:opacity-40 cursor-pointer"
                                                    >+ MOQ</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- PO Summary & Checkout Panel --}}
                    <div class="lg:col-span-4 bg-white rounded-2xl border border-[#171A18]/10 p-5 sticky top-24 space-y-4">
                        <h2 class="text-base font-extrabold text-[#171A18]">Ringkasan Purchase Order</h2>

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-[#171A18] mb-1">Tanggal Pengiriman</label>
                                <input type="date" name="delivery_date" required min="{{ now()->toDateString() }}" value="{{ now()->addDay()->toDateString() }}" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2 text-xs font-semibold">
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1">Slot Pengiriman B2B</label>
                                <select name="delivery_slot" x-model="deliverySlot" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2 text-xs font-semibold">
                                    @foreach($b2bSlots as $slot)
                                        <option value="{{ $slot['value'] }}">{{ $slot['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1">Nomor PO Internal Anda (Opsional)</label>
                                <input type="text" name="po_reference" placeholder="Otomatis jika dikosongkan" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2 text-xs">
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1">Metode Pembayaran PO</label>
                                <select name="payment_method" x-model="paymentMethod" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2 text-xs font-bold">
                                    @if($profile->payment_term_days > 0)
                                        <option value="b2b_invoice">Faktur Tempo NET {{ $profile->payment_term_days }} Hari (Sisa Limit: Rp {{ number_format($availableCredit, 0, ',', '.') }})</option>
                                    @endif
                                    @foreach($onlinePaymentMethods as $m)
                                        <option value="{{ $m['code'] }}">{{ $m['label'] }} (Prepaid)</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1">Catatan Penerimaan Gudang</label>
                                <input type="text" name="notes" placeholder="Mis. hubungi Chef saat tiba" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2 text-xs">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#171A18]/10 space-y-1.5 text-xs">
                            <div class="flex justify-between text-[#58605B]">
                                <span>Item dipilih</span>
                                <span class="font-bold text-[#171A18]" x-text="`${selectedItems.length} SKU`"></span>
                            </div>
                            <div class="flex justify-between text-[#58605B]">
                                <span>Subtotal Grosir</span>
                                <span class="font-bold text-[#171A18] tabular-nums" x-text="rupiah(subtotal)"></span>
                            </div>
                            <div class="flex justify-between text-[#58605B]">
                                <span>Ongkir B2B</span>
                                <span class="font-bold text-[#1B6B42] tabular-nums" x-text="deliveryFee === 0 ? 'GRATIS' : rupiah(deliveryFee)"></span>
                            </div>
                            <div class="flex justify-between items-baseline pt-2 border-t border-[#171A18]/10 text-sm font-extrabold">
                                <span>Total PO</span>
                                <span class="text-lg text-[#1B6B42] tabular-nums" x-text="rupiah(grandTotal)"></span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="selectedItems.length === 0"
                            class="w-full h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:bg-gray-300 text-white font-extrabold text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 cursor-pointer transition"
                        >
                            <span>Terbitkan Purchase Order</span>
                            <x-lucide-arrow-right class="w-4 h-4" />
                        </button>
                    </div>
                </form>

                {{-- Riwayat Purchase Order --}}
                <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5">
                    <h2 class="text-base font-extrabold text-[#171A18] mb-4">Riwayat Purchase Order &amp; Faktur B2B</h2>
                    @if($b2bOrders->isEmpty())
                        <p class="text-xs text-[#58605B]">Belum ada Purchase Order yang diterbitkan.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-[#F6F7F5] text-[#58605B] text-[10px] uppercase">
                                    <tr>
                                        <th class="py-2.5 px-3">PO / Order</th>
                                        <th class="py-2.5 px-3">Jadwal Kirim</th>
                                        <th class="py-2.5 px-3">Pembayaran &amp; Jatuh Tempo</th>
                                        <th class="py-2.5 px-3">Status</th>
                                        <th class="py-2.5 px-3 text-right">Total</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#171A18]/8">
                                    @foreach($b2bOrders as $po)
                                        <tr>
                                            <td class="py-3 px-3">
                                                <div class="font-extrabold text-[#171A18]">{{ $po->po_number ?: $po->order_number }}</div>
                                                <div class="text-[11px] text-[#58605B]">{{ $po->displayInvoiceNumber() }} · {{ $po->items->count() }} SKU</div>
                                            </td>
                                            <td class="py-3 px-3">
                                                <div class="font-bold text-[#171A18]">{{ $po->delivery_date?->format('d M Y') ?? '-' }}</div>
                                                <div class="text-[11px] text-[#58605B]">{{ $po->delivery_slot }}</div>
                                            </td>
                                            <td class="py-3 px-3">
                                                <div class="font-semibold">{{ $po->paymentMethodLabel() }}</div>
                                                @if($po->payment_due_at)
                                                    <div class="text-[11px] text-amber-700 font-semibold">Jatuh tempo: {{ $po->payment_due_at->format('d M Y') }}</div>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-800">{{ $po->orderStatusLabel() }}</span>
                                                <div class="text-[10px] font-bold mt-0.5 {{ $po->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $po->paymentStatusLabel() }}</div>
                                            </td>
                                            <td class="py-3 px-3 text-right font-extrabold tabular-nums">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                                <a href="{{ route('orders.show', $po->order_number) }}" class="font-bold text-[#1B6B42] hover:underline mr-2">Detail</a>
                                                <a href="{{ route('orders.invoice', $po->order_number) }}" target="_blank" class="font-bold text-[#171A18] hover:underline">Faktur</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if($quotes->isNotEmpty())
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-[#171A18]">Riwayat Permintaan Penawaran (RFQ)</h2>
                            <a href="{{ route('b2b.index') }}#form-rfq" class="text-xs font-extrabold text-[#1B6B42] hover:underline">+ Ajukan RFQ Baru</a>
                        </div>
                        <div class="grid md:grid-cols-2 gap-3 text-xs">
                            @foreach($quotes as $q)
                                <div class="rounded-xl border border-[#171A18]/10 bg-[#FAFBF9] p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-extrabold text-[#1B6B42]">{{ $q->quote_number ?? 'RFQ-'.$q->id }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">{{ $q->statusLabel() }}</span>
                                    </div>
                                    <div class="text-[#171A18] whitespace-pre-line">{{ $q->items_summary }}</div>
                                    @if($q->quoted_total || $q->admin_notes)
                                        <div class="pt-2 border-t border-[#171A18]/8 text-[#135031]">
                                            @if($q->quoted_total)
                                                <div class="font-extrabold">Penawaran: Rp {{ number_format($q->quoted_total, 0, ',', '.') }}</div>
                                            @endif
                                            @if($q->admin_notes)
                                                <div class="text-[11px] mt-0.5">{{ $q->admin_notes }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
