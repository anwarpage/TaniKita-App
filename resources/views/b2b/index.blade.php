@extends('layouts.app')

@section('title', 'TaniKita Bisnis (B2B) — Pasokan Grosir Kafe, Resto & Katering')

@section('content')
    <section class="bg-[#F6F7F5] py-8 sm:py-12">
        <div class="tk-wrap space-y-10">
            {{-- B2B Hero Banner --}}
            <div class="rounded-3xl bg-[#171A18] text-white p-7 sm:p-11 grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7">
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-extrabold tracking-wide">
                        TANIKITA BISNIS · PASOKAN GROSIR HORECA
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight mt-3 leading-tight">
                        Suplai Bahan Segar &amp; Sembako Grosir Langsung ke Dapur Usaha Anda.
                    </h1>
                    <p class="text-sm sm:text-base text-white/75 mt-3 leading-relaxed max-w-xl">
                        Dirancang untuk kafe, restoran, warung makan, katering, dan hotel di seluruh Banjarbakula, Kalimantan Selatan. Nikmati harga grosir terstruktur, pengiriman subuh sebelum pukul 07:30 WITA, dan fasilitas Faktur Tempo NET 7/14 hari.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if($profile && $profile->isApproved())
                            <a href="{{ route('b2b.portal') }}" class="px-6 h-12 inline-flex items-center gap-2 rounded-xl bg-[#1B6B42] hover:bg-[#22804F] text-white text-sm font-extrabold">
                                <span>Buka Portal Grosir &amp; Buat PO</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        @elseif($profile)
                            <a href="{{ route('b2b.portal') }}" class="px-6 h-12 inline-flex items-center gap-2 rounded-xl bg-amber-400 text-slate-950 text-sm font-extrabold">
                                <span>Cek Status Pengajuan ({{ $profile->statusLabel() }})</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        @else
                            <a href="#daftar-mitra" class="px-6 h-12 inline-flex items-center rounded-xl bg-[#1B6B42] hover:bg-[#22804F] text-white text-sm font-extrabold">
                                Daftar Mitra B2B Sekarang
                            </a>
                        @endif
                        <a href="#form-rfq" class="px-5 h-12 inline-flex items-center rounded-xl bg-white/10 hover:bg-white/15 text-white text-sm font-bold">
                            Minta Penawaran Khusus (RFQ)
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-white/8 border border-white/10 p-4">
                        <div class="text-2xl font-extrabold text-emerald-300">5–15%</div>
                        <div class="text-xs font-bold text-white mt-1">Harga Grosir Tier</div>
                        <p class="text-[11px] text-white/65 mt-1">Harga otomatis lebih hemat untuk pembelian sesuai MOQ usaha.</p>
                    </div>
                    <div class="rounded-2xl bg-white/8 border border-white/10 p-4">
                        <div class="text-2xl font-extrabold text-emerald-300">05:30</div>
                        <div class="text-xs font-bold text-white mt-1">Kirim Subuh WITA</div>
                        <p class="text-[11px] text-white/65 mt-1">Bahan tiba segar sebelum dapur restoran &amp; kafe buka.</p>
                    </div>
                    <div class="rounded-2xl bg-white/8 border border-white/10 p-4">
                        <div class="text-2xl font-extrabold text-emerald-300">NET 14</div>
                        <div class="text-xs font-bold text-white mt-1">Termin &amp; Limit Kredit</div>
                        <p class="text-[11px] text-white/65 mt-1">Faktur resmi berjangka untuk mitra usaha terverifikasi.</p>
                    </div>
                    <div class="rounded-2xl bg-white/8 border border-white/10 p-4">
                        <div class="text-2xl font-extrabold text-emerald-300">Rp 0</div>
                        <div class="text-xs font-bold text-white mt-1">Gratis Ongkir Grosir</div>
                        <p class="text-[11px] text-white/65 mt-1">Bebas ongkir untuk setiap PO mulai Rp 500.000.</p>
                    </div>
                </div>
            </div>

            {{-- Simulasi Harga Grosir --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/10 p-6">
                <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#171A18]">Estimasi Harga Grosir B2B (Indogrosir-Style MOQ)</h2>
                        <p class="text-xs text-[#58605B]">Contoh perbandingan harga eceran vs estimasi harga Mitra B2B (diskon dasar 8%).</p>
                    </div>
                    @if($profile && $profile->isApproved())
                        <a href="{{ route('b2b.portal') }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#1B6B42] hover:underline">
                            <span>Lihat semua katalog grosir</span>
                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                        </a>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#171A18]/10 text-[#58605B] uppercase text-[11px]">
                                <th class="py-2.5 pr-4">Produk</th>
                                <th class="py-2.5 px-3">Satuan</th>
                                <th class="py-2.5 px-3">MOQ Grosir</th>
                                <th class="py-2.5 px-3">Harga Eceran</th>
                                <th class="py-2.5 pl-3 text-right">Estimasi Harga B2B</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#171A18]/8">
                            @foreach($sampleProducts as $p)
                                <tr>
                                    <td class="py-3 pr-4 font-bold text-[#171A18]">{{ $p->name }}</td>
                                    <td class="py-3 px-3 text-[#58605B]">{{ $p->unit }}</td>
                                    <td class="py-3 px-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-[#135031] font-bold">Min. {{ $p->b2b_min_qty }}</span></td>
                                    <td class="py-3 px-3 text-[#58605B] line-through tabular-nums">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                                    <td class="py-3 pl-3 text-right font-extrabold text-[#1B6B42] tabular-nums">Rp {{ number_format($p->b2bUnitPrice($profile), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Dual Forms: Pengajuan Mitra B2B & RFQ Terautentikasi --}}
            <div class="grid lg:grid-cols-12 gap-6 items-start">
                {{-- Form Pengajuan Akun Mitra --}}
                <div id="daftar-mitra" class="lg:col-span-7 bg-white rounded-2xl border border-[#171A18]/10 p-6 sm:p-8">
                    <h2 class="text-lg font-extrabold text-[#171A18]">Daftar Akun Mitra Bisnis (B2B)</h2>
                    <p class="text-xs text-[#58605B] mt-1 mb-5">Setelah disetujui Tim B2B, akun Anda langsung mendapat akses Portal Grosir, diskon tier, dan termin pembayaran.</p>

                    @if($errors->any())
                        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(isset($isStaffPreview) && $isStaffPreview)
                        <div class="rounded-xl bg-slate-100 border border-slate-300 p-4 text-xs text-slate-700">
                            Anda masuk sebagai <strong>Tim Internal</strong>. Pengelolaan mitra B2B dilakukan melalui menu <a href="{{ route('admin.b2b.index') }}" class="font-bold text-emerald-700 underline">Mitra B2B di Admin OMS</a>.
                        </div>
                    @elseif(! auth()->check())
                        <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="font-extrabold text-sm text-[#135031]">Masuk atau Daftar Akun Terlebih Dahulu</div>
                                <p class="text-xs text-[#58605B] mt-1">Gunakan akun pelanggan Anda untuk mengajukan verifikasi Mitra Bisnis B2B.</p>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-[#1B6B42] text-white text-xs font-extrabold">Masuk</a>
                                <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl border border-[#1B6B42] bg-white text-[#1B6B42] text-xs font-extrabold">Daftar</a>
                            </div>
                        </div>
                    @elseif($profile && in_array($profile->status, ['pending', 'approved'], true))
                        <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-extrabold text-sm text-[#135031]">{{ $profile->company_name }}</div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-white text-[#135031]">{{ $profile->statusLabel() }}</span>
                            </div>
                            <p class="text-xs text-[#58605B]">
                                {{ $profile->isApproved() ? 'Akun Mitra B2B Anda sudah aktif! Buka Portal Grosir untuk membuat Purchase Order.' : 'Pengajuan Anda sedang ditinjau oleh Tim B2B TaniKita.' }}
                            </p>
                            <a href="{{ route('b2b.portal') }}" class="inline-flex items-center gap-1.5 mt-2 px-4 py-2 rounded-xl bg-[#1B6B42] text-white text-xs font-extrabold">
                                <span>Buka Portal B2B</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    @else
                        @if($profile && $profile->status === 'rejected')
                            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900">
                                <strong>Pengajuan sebelumnya ditolak:</strong> {{ $profile->rejection_reason ?: 'Lengkapi data usaha Anda dan ajukan kembali.' }}
                            </div>
                        @endif

                        <form action="{{ route('b2b.apply') }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Usaha / Perusahaan</label>
                                    <input type="text" name="company_name" required value="{{ old('company_name', $profile?->company_name) }}" placeholder="Mis. Kopi Banua Roastery" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Jenis Usaha</label>
                                    <select name="business_type" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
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
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Penanggung Jawab (PIC)</label>
                                    <input type="text" name="pic_name" required value="{{ old('pic_name', auth()->user()->name) }}" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">No. Telepon / WA PIC</label>
                                    <input type="text" name="pic_phone" required value="{{ old('pic_phone', auth()->user()->phone) }}" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Cabang Pasokan Utama</label>
                                    <select name="preferred_store_id" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                        @foreach($stores as $st)
                                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->region ?: $st->city }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Estimasi Belanja / Bln (Rp)</label>
                                    <input type="number" name="estimated_monthly_spend" required min="500000" step="100000" value="{{ old('estimated_monthly_spend', 5000000) }}" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">NPWP / NIB (Opsional)</label>
                                    <input type="text" name="tax_id" value="{{ old('tax_id') }}" placeholder="Nomor NIB / NPWP" class="w-full rounded-xl border border-[#171A18]/15 px-3 py-2.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1">Alamat Pengiriman Dapur / Usaha</label>
                                <textarea name="business_address" rows="3" required placeholder="Alamat lengkap lokasi usaha & patokan penerimaan barang..." class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">{{ old('business_address', auth()->user()->address) }}</textarea>
                            </div>

                            <button type="submit" class="w-full h-11 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm cursor-pointer">
                                Kirim Pengajuan Mitra B2B
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Form Request for Quotation (RFQ) — Terautentikasi & Terlacak --}}
                <div id="form-rfq" class="lg:col-span-5 bg-white rounded-2xl border border-[#171A18]/10 p-6 sm:p-8 space-y-4">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[11px] font-extrabold">REQUEST FOR QUOTATION (RFQ)</span>
                        <h2 class="text-lg font-extrabold text-[#171A18] mt-2">Butuh Penawaran Partai Besar?</h2>
                        <p class="text-xs text-[#58605B] mt-1">Kirim daftar kebutuhan grosir/acara Anda. Setiap pengajuan mendapatkan <strong>Nomor Tiket RFQ</strong> yang tercatat resmi di akun Anda.</p>
                    </div>

                    @if(isset($isStaffPreview) && $isStaffPreview)
                        <div class="rounded-xl bg-slate-100 border border-slate-300 p-4 text-xs text-slate-700">
                            Akun tim internal tidak dapat mengirim RFQ di etalase. Pantau seluruh permintaan penawaran di menu <a href="{{ route('admin.b2b.index', ['view' => 'quotes']) }}" class="font-bold text-emerald-700 underline">RFQ di Admin OMS</a>.
                        </div>
                    @elseif(! auth()->check())
                        <div class="rounded-2xl bg-amber-50/80 border border-amber-200 p-5 space-y-3">
                            <div class="font-extrabold text-sm text-amber-950">Masuk untuk Mengajukan Penawaran (RFQ)</div>
                            <p class="text-xs text-amber-900 leading-relaxed">
                                Pengajuan penawaran hanya tersedia untuk akun yang sudah masuk agar identitas pemesan tercatat resmi, mendapatkan nomor tiket <strong>RFQ-XXXX</strong>, dan dapat memantau balasan harga dari Tim B2B.
                            </p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('login') }}" class="px-4 py-2.5 rounded-xl bg-[#171A18] hover:bg-black text-white text-xs font-extrabold">Masuk ke Akun</a>
                                <a href="{{ route('register') }}" class="px-4 py-2.5 rounded-xl border border-[#171A18]/20 bg-white text-[#171A18] text-xs font-extrabold">Daftar Gratis</a>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 px-3.5 py-2.5 text-[11px] text-[#135031] flex items-center justify-between gap-2">
                            <span>Tercatat atas: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})</span>
                            <span class="px-1.5 py-0.5 rounded bg-white text-[#1B6B42] font-extrabold shrink-0">Terverifikasi ✓</span>
                        </div>

                        <form action="{{ route('b2b.rfq') }}" method="POST" class="space-y-3.5">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1">Nama Usaha / Instansi</label>
                                <input type="text" name="company_name" required value="{{ old('company_name', $profile?->company_name) }}" placeholder="Mis. Katering Banua Sejahtera" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">Nama PIC</label>
                                    <input type="text" name="contact_name" required value="{{ old('contact_name', auth()->user()->name) }}" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1">No. HP / WA</label>
                                    <input type="text" name="contact_phone" required value="{{ old('contact_phone', auth()->user()->phone) }}" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1">Target Tanggal Kirim (Opsional)</label>
                                <input type="date" name="requested_delivery_date" value="{{ old('requested_delivery_date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1">Daftar Barang &amp; Estimasi Jumlah</label>
                                <textarea name="items_summary" rows="4" required placeholder="Contoh:&#10;- Ultra Milk Full Cream 1L: 48 karton&#10;- Dada Ayam Fillet: 25 kg&#10;- Tomat Merah Grade A: 20 kg" class="w-full rounded-xl border border-[#171A18]/15 px-3.5 py-2 text-sm outline-none focus:border-[#1B6B42]">{{ old('items_summary') }}</textarea>
                            </div>
                            <button type="submit" class="w-full h-11 rounded-xl bg-[#171A18] hover:bg-black text-white font-extrabold text-sm cursor-pointer">
                                Kirim Permintaan Penawaran
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Riwayat & Pelacakan RFQ Milik Akun Pelanggan --}}
            @if(isset($userQuotes) && $userQuotes->isNotEmpty())
                <div id="riwayat-rfq" class="bg-white rounded-2xl border border-[#171A18]/10 p-6 sm:p-7 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base sm:text-lg font-extrabold text-[#171A18]">Riwayat Permintaan Penawaran (RFQ) Anda</h2>
                            <p class="text-xs text-[#58605B]">Seluruh pengajuan RFQ tercatat atas akun <strong>{{ auth()->user()->email }}</strong> beserta status &amp; penawaran harga resmi dari Tim B2B.</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-[#EFF8F3] text-[#135031] text-xs font-extrabold">{{ $userQuotes->count() }} Tiket RFQ</span>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach($userQuotes as $q)
                            @php
                                $qBadge = match ($q->status) {
                                    'quoted' => 'bg-emerald-100 text-emerald-800',
                                    'reviewed' => 'bg-blue-100 text-blue-800',
                                    'closed' => 'bg-slate-900 text-white',
                                    'rejected' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-amber-100 text-amber-900',
                                };
                            @endphp
                            <div class="rounded-2xl border border-[#171A18]/10 bg-[#FAFBF9] p-4 text-xs space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-mono font-extrabold text-[#1B6B42] text-[11px]">{{ $q->quote_number ?? 'RFQ-'.$q->id }}</div>
                                        <div class="font-extrabold text-sm text-[#171A18] mt-0.5">{{ $q->company_name }}</div>
                                        <div class="text-[11px] text-[#58605B]">Diajukan {{ $q->created_at->format('d M Y, H:i') }} WITA · Target: {{ $q->requested_delivery_date?->format('d M Y') ?? 'Fleksibel' }}</div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $qBadge }}">{{ $q->statusLabel() }}</span>
                                </div>

                                <div class="p-3 rounded-xl bg-white border border-[#171A18]/8 whitespace-pre-line text-[#171A18] leading-relaxed">{{ $q->items_summary }}</div>

                                @if($q->quoted_total || $q->admin_notes)
                                    <div class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/20 p-3 space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#1B6B42]">Balasan Tim B2B</span>
                                            @if($q->responded_at)
                                                <span class="text-[10px] text-[#58605B]">{{ $q->responded_at->format('d M Y, H:i') }} WITA</span>
                                            @endif
                                        </div>
                                        @if($q->quoted_total)
                                            <div class="text-sm font-extrabold text-[#135031]">Estimasi Penawaran: Rp {{ number_format($q->quoted_total, 0, ',', '.') }}</div>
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
@endsection
