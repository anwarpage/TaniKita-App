@extends('layouts.app')

@section('title', 'TaniKita Bisnis (TaniB2B) — Pasokan Grosir Kafe, Resto & Katering')

@section('content')
    <div class="bg-[#F6F7F5]" x-data="{ tab: 'apply' }">
        {{-- Commercial Editorial Header --}}
        <section class="bg-white border-b border-[#171A18]/8">
            <div class="tk-wrap py-8 sm:py-11">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="max-w-2xl space-y-3">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#1B6B42]">
                            <x-lucide-building-2 class="w-4 h-4" />
                            <span>TaniKita Bisnis</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.025em] text-[#171A18] leading-tight">
                            Pasokan grosir untuk kafe, restoran, dan katering
                        </h1>
                        <p class="text-sm text-[#58605B] leading-relaxed">
                            Harga bertingkat langsung dari hub Banjarbakula dengan pengiriman subuh sebelum dapur mulai beroperasi.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        @if($profile && $profile->isApproved())
                            <a href="{{ route('b2b.portal') }}" class="tk-btn px-5 h-11 inline-flex items-center gap-1.5 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-sm font-bold">
                                <span>Buka Portal PO</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        @elseif($profile)
                            <a href="{{ route('b2b.portal') }}" class="px-5 h-11 inline-flex items-center gap-1.5 rounded-xl bg-amber-400 text-[#171A18] text-sm font-bold">
                                <span>Status: {{ $profile->statusLabel() }}</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        @else
                            <button type="button" @click="tab = 'apply'; document.getElementById('b2b-workspace')?.scrollIntoView({ behavior: 'smooth' })" class="tk-btn px-5 h-11 inline-flex items-center rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-sm font-bold cursor-pointer">
                                Daftar Mitra B2B
                            </button>
                        @endif
                        <button type="button" @click="tab = 'rfq'; document.getElementById('b2b-workspace')?.scrollIntoView({ behavior: 'smooth' })" class="px-4 h-11 inline-flex items-center rounded-xl border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-sm font-bold text-[#171A18] cursor-pointer transition-colors">
                            Minta Penawaran (RFQ)
                        </button>
                    </div>
                </div>

                <div class="mt-7 pt-6 border-t border-[#171A18]/8 grid grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <div class="text-sm font-extrabold text-[#171A18]">Diskon 5–15%</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Harga grosir sesuai volume PO</div>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#171A18]">Kirim 05.30 WITA</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Armada subuh sebelum jam buka</div>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#171A18]">Tempo NET 7 / 14</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Faktur resmi untuk mitra terverifikasi</div>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-[#1B6B42]">Gratis Ongkir</div>
                        <div class="text-xs text-[#58605B] mt-0.5">Minimal PO Rp 500.000</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-8 sm:py-10">
            <div class="tk-wrap space-y-6">
                {{-- Wholesale Pricing Reference --}}
                <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-[#171A18]">Simulasi Harga Grosir B2B</h2>
                        @if($profile && $profile->isApproved())
                            <a href="{{ route('b2b.portal') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] hover:underline">
                                <span>Lihat katalog grosir lengkap</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-[#171A18]/8 text-[#58605B] bg-[#FAFBF9]">
                                    <th class="py-3 px-5 font-bold">Produk</th>
                                    <th class="py-3 px-3 font-bold">Satuan</th>
                                    <th class="py-3 px-3 font-bold">Minimal Order</th>
                                    <th class="py-3 px-3 font-bold">Harga Eceran</th>
                                    <th class="py-3 px-5 text-right font-bold">Harga B2B</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#171A18]/8">
                                @foreach($sampleProducts as $p)
                                    <tr class="hover:bg-[#FAFBF9]">
                                        <td class="py-3 px-5 font-bold text-[#171A18]">{{ $p->name }}</td>
                                        <td class="py-3 px-3 text-[#58605B]">{{ $p->unit }}</td>
                                        <td class="py-3 px-3"><span class="px-2 py-0.5 rounded bg-[#EFF8F3] text-[#135031] font-bold">Min. {{ $p->b2b_min_qty }}</span></td>
                                        <td class="py-3 px-3 text-[#58605B] line-through tabular-nums">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right font-extrabold text-[#1B6B42] tabular-nums">Rp {{ number_format($p->b2bUnitPrice($profile), 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tabbed Workspace: Daftar Mitra vs RFQ --}}
                <div id="b2b-workspace" class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden scroll-mt-24">
                    <div class="px-5 pt-4 border-b border-[#171A18]/8 flex items-center gap-4">
                        <button
                            type="button"
                            @click="tab = 'apply'"
                            :class="tab === 'apply' ? 'border-[#1B6B42] text-[#135031]' : 'border-transparent text-[#58605B] hover:text-[#171A18]'"
                            class="px-1 pb-3 border-b-2 text-sm font-bold transition cursor-pointer"
                        >Daftar Akun Mitra B2B</button>
                        <button
                            type="button"
                            @click="tab = 'rfq'"
                            :class="tab === 'rfq' ? 'border-[#1B6B42] text-[#135031]' : 'border-transparent text-[#58605B] hover:text-[#171A18]'"
                            class="px-1 pb-3 border-b-2 text-sm font-bold transition cursor-pointer"
                        >Permintaan Penawaran (RFQ)</button>
                    </div>

                    @if($errors->any())
                        <div class="m-5 mb-0 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Tab 1: Partner Registration --}}
                    <div id="daftar-mitra" x-show="tab === 'apply'" class="p-5 sm:p-6">
                        @if(isset($isStaffPreview) && $isStaffPreview)
                            <div class="rounded-xl bg-[#F6F7F5] border border-[#171A18]/10 p-4 text-xs text-[#58605B]">
                                Kelola mitra B2B melalui <a href="{{ route('admin.b2b.index') }}" class="font-bold text-[#1B6B42] underline">Admin OMS</a>.
                            </div>
                        @elseif(! auth()->check())
                            <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 p-5 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="font-bold text-sm text-[#135031]">Masuk untuk mengajukan akun Mitra B2B</div>
                                    <p class="text-xs text-[#58605B] mt-0.5">Gunakan akun pelanggan Anda untuk proses verifikasi dan akses Portal PO.</p>
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('login') }}" class="px-4 h-9 inline-flex items-center rounded-xl bg-[#1B6B42] text-white text-xs font-bold">Masuk</a>
                                    <a href="{{ route('register') }}" class="px-4 h-9 inline-flex items-center rounded-xl border border-[#1B6B42] bg-white text-[#1B6B42] text-xs font-bold">Daftar</a>
                                </div>
                            </div>
                        @elseif($profile && in_array($profile->status, ['pending', 'approved'], true))
                            <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 p-5 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-extrabold text-sm text-[#135031]">{{ $profile->company_name }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white text-[#135031]">{{ $profile->statusLabel() }}</span>
                                    </div>
                                    <p class="text-xs text-[#58605B] mt-1">
                                        {{ $profile->isApproved() ? 'Akun mitra aktif. Buat Purchase Order langsung melalui Portal B2B.' : 'Pengajuan Anda sedang ditinjau oleh Tim B2B.' }}
                                    </p>
                                </div>
                                <a href="{{ route('b2b.portal') }}" class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-[#1B6B42] text-white text-xs font-bold">
                                    <span>Buka Portal B2B</span>
                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        @else
                            @if($profile && $profile->status === 'rejected')
                                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900">
                                    <strong>Pengajuan sebelumnya ditolak:</strong> {{ $profile->rejection_reason ?: 'Lengkapi data usaha dan ajukan kembali.' }}
                                </div>
                            @endif

                            <form action="{{ route('b2b.apply') }}" method="POST" class="space-y-4 max-w-3xl">
                                @csrf
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Usaha / Perusahaan</label>
                                        <input type="text" name="company_name" required value="{{ old('company_name', $profile?->company_name) }}" placeholder="Mis. Kopi Banua Roastery" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Jenis Usaha</label>
                                        <select name="business_type" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3 text-sm outline-none focus:border-[#1B6B42]">
                                            <option value="cafe">Kafe / Coffee Shop</option>
                                            <option value="restaurant">Restoran / Rumah Makan</option>
                                            <option value="catering">Katering</option>
                                            <option value="warung">Warung / Toko Kelontong</option>
                                            <option value="hotel">Hotel / Penginapan</option>
                                            <option value="reseller">Reseller / Agen Pangan</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nama PIC</label>
                                        <input type="text" name="pic_name" required value="{{ old('pic_name', auth()->user()->name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">No. HP / WA PIC</label>
                                        <input type="text" name="pic_phone" required value="{{ old('pic_phone', auth()->user()->phone) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Cabang Pasokan</label>
                                        <select name="preferred_store_id" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3 text-sm outline-none focus:border-[#1B6B42]">
                                            @foreach($stores as $st)
                                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->region ?: $st->city }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Estimasi Belanja / Bln (Rp)</label>
                                        <input type="number" name="estimated_monthly_spend" required min="500000" step="100000" value="{{ old('estimated_monthly_spend', 5000000) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">NPWP / NIB (Opsional)</label>
                                        <input type="text" name="tax_id" value="{{ old('tax_id') }}" placeholder="Nomor NIB / NPWP" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Alamat Pengiriman Usaha</label>
                                    <textarea name="business_address" rows="2" required class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">{{ old('business_address', auth()->user()->address) }}</textarea>
                                </div>

                                <button type="submit" class="tk-btn px-6 h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-bold text-sm cursor-pointer transition">
                                    Kirim Pengajuan Mitra
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Tab 2: RFQ --}}
                    <div id="form-rfq" x-show="tab === 'rfq'" x-cloak class="p-5 sm:p-6">
                        @if(isset($isStaffPreview) && $isStaffPreview)
                            <div class="rounded-xl bg-[#F6F7F5] border border-[#171A18]/10 p-4 text-xs text-[#58605B]">
                                Pantau seluruh permintaan penawaran di <a href="{{ route('admin.b2b.index', ['view' => 'quotes']) }}" class="font-bold text-[#1B6B42] underline">Admin OMS</a>.
                            </div>
                        @elseif(! auth()->check())
                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-5 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="font-bold text-sm text-amber-950">Masuk untuk mengajukan RFQ</div>
                                    <p class="text-xs text-amber-900 mt-0.5">Setiap pengajuan mendapat nomor tiket RFQ terlacak di akun Anda.</p>
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('login') }}" class="px-4 h-9 inline-flex items-center rounded-xl bg-[#171A18] text-white text-xs font-bold">Masuk</a>
                                    <a href="{{ route('register') }}" class="px-4 h-9 inline-flex items-center rounded-xl border border-[#171A18]/20 bg-white text-[#171A18] text-xs font-bold">Daftar</a>
                                </div>
                            </div>
                        @else
                            <form action="{{ route('b2b.rfq') }}" method="POST" class="space-y-4 max-w-2xl">
                                @csrf
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Usaha / Instansi</label>
                                        <input type="text" name="company_name" required value="{{ old('company_name', $profile?->company_name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Target Tanggal Kirim</label>
                                        <input type="date" name="requested_delivery_date" value="{{ old('requested_delivery_date') }}" min="{{ now()->toDateString() }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">Nama PIC</label>
                                        <input type="text" name="contact_name" required value="{{ old('contact_name', auth()->user()->name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-[#171A18] mb-1">No. HP / WA</label>
                                        <input type="text" name="contact_phone" required value="{{ old('contact_phone', auth()->user()->phone) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Daftar Kebutuhan &amp; Estimasi Jumlah</label>
                                    <textarea name="items_summary" rows="3" required placeholder="- Ultra Milk 1L: 48 karton&#10;- Dada Ayam Fillet: 25 kg" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">{{ old('items_summary') }}</textarea>
                                </div>
                                <button type="submit" class="tk-btn px-6 h-11 rounded-xl bg-[#171A18] hover:bg-black text-white font-bold text-sm cursor-pointer transition">
                                    Kirim Permintaan Penawaran
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Tracked RFQ History --}}
                @if(isset($userQuotes) && $userQuotes->isNotEmpty())
                    <div id="riwayat-rfq" class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6 space-y-4">
                        <h2 class="text-base font-extrabold text-[#171A18]">Riwayat RFQ Anda ({{ $userQuotes->count() }})</h2>

                        <div class="grid md:grid-cols-2 gap-3.5">
                            @foreach($userQuotes as $q)
                                @php
                                    $qBadge = match ($q->status) {
                                        'quoted' => 'bg-emerald-100 text-emerald-800',
                                        'reviewed' => 'bg-blue-100 text-blue-800',
                                        'closed' => 'bg-[#171A18] text-white',
                                        'rejected' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-amber-100 text-amber-900',
                                    };
                                @endphp
                                <div class="rounded-xl border border-[#171A18]/10 bg-[#FAFBF9] p-4 text-xs space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-mono font-bold text-[#1B6B42] text-[11px]">{{ $q->quote_number ?? 'RFQ-'.$q->id }}</div>
                                            <div class="font-extrabold text-sm text-[#171A18] mt-0.5">{{ $q->company_name }}</div>
                                            <div class="text-[11px] text-[#58605B]">{{ $q->created_at->format('d M Y, H:i') }} WITA</div>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $qBadge }}">{{ $q->statusLabel() }}</span>
                                    </div>

                                    <div class="p-2.5 rounded-lg bg-white border border-[#171A18]/8 whitespace-pre-line text-[#171A18]">{{ $q->items_summary }}</div>

                                    @if($q->quoted_total || $q->admin_notes)
                                        <div class="rounded-lg bg-[#EFF8F3] border border-[#1B6B42]/20 p-3 space-y-1">
                                            @if($q->quoted_total)
                                                <div class="text-sm font-extrabold text-[#135031]">Penawaran: Rp {{ number_format($q->quoted_total, 0, ',', '.') }}</div>
                                            @endif
                                            @if($q->admin_notes)
                                                <p class="text-xs text-[#135031]">{{ $q->admin_notes }}</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
