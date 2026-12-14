@extends('layouts.admin')

@section('title', 'Manajemen Mitra B2B & RFQ — TaniKita OMS')
@section('page_title', 'Mitra Bisnis (B2B HORECA) & Permintaan Penawaran')
@section('page_subtitle', 'Verifikasi pengajuan mitra usaha, atur tier diskon grosir, termin pembayaran NET, limit kredit, dan RFQ.')

@section('admin_content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Pengajuan Pending</div>
            <div class="text-xl font-extrabold text-amber-600 mt-0.5">{{ $summary['pending'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Mitra B2B Aktif</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-0.5">{{ $summary['approved'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">RFQ Baru Masuk</div>
            <div class="text-xl font-extrabold text-blue-700 mt-0.5">{{ $summary['new_quotes'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">Piutang Faktur NET</div>
            <div class="text-xl font-extrabold text-slate-900 mt-0.5 tabular-nums">Rp {{ number_format($summary['outstanding_net'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 text-xs font-bold">
        <a href="{{ route('admin.b2b.index', ['view' => 'profiles']) }}" class="px-3.5 py-1.5 rounded-lg {{ $viewTab === 'profiles' ? 'bg-slate-900 text-white' : 'text-slate-600' }}">
            Akun Mitra B2B ({{ $profiles->total() }})
        </a>
        <a href="{{ route('admin.b2b.index', ['view' => 'quotes']) }}" class="px-3.5 py-1.5 rounded-lg {{ $viewTab === 'quotes' ? 'bg-slate-900 text-white' : 'text-slate-600' }}">
            Permintaan Penawaran / RFQ ({{ $quotes->total() }})
        </a>
    </div>

    @if($viewTab === 'quotes')
        <div class="space-y-3">
            @forelse($quotes as $q)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 text-xs space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-emerald-300 font-mono text-[10px] font-extrabold">{{ $q->quote_number ?? 'RFQ-'.$q->id }}</span>
                                <span class="font-extrabold text-sm text-slate-900">{{ $q->company_name }}</span>
                                @if($q->b2bProfile)
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Mitra B2B</span>
                                @endif
                            </div>
                            <div class="text-slate-600 mt-1">
                                Akun Pengaju: <strong>{{ $q->user?->name ?? $q->contact_name }}</strong> ({{ $q->contact_email ?: $q->user?->email ?: '-' }}) · WA: <strong>{{ $q->contact_phone }}</strong>
                            </div>
                            <div class="text-slate-500 mt-0.5">
                                Diajukan {{ $q->created_at->format('d M Y, H:i') }} WITA · Target kirim: {{ $q->requested_delivery_date?->format('d M Y') ?? 'Fleksibel' }}
                                @if($q->responder)
                                    · Ditanggapi oleh {{ $q->responder->name }}
                                @endif
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $q->status === 'quoted' ? 'bg-emerald-100 text-emerald-800' : ($q->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900') }}">
                            {{ $q->statusLabel() }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 whitespace-pre-line text-slate-800">{{ $q->items_summary }}</div>
                    <form action="{{ route('admin.b2b.quotes.update', $q) }}" method="POST" class="grid sm:grid-cols-12 gap-2 items-center">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="sm:col-span-3 rounded-lg border border-slate-300 px-2.5 py-2 font-bold">
                            @foreach(['new' => 'Baru Masuk', 'reviewed' => 'Sedang Ditinjau', 'quoted' => 'Penawaran Dikirim', 'closed' => 'Selesai', 'rejected' => 'Ditolak'] as $k => $v)
                                <option value="{{ $k }}" @selected($q->status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="quoted_total" value="{{ $q->quoted_total }}" min="0" step="10000" placeholder="Harga penawaran (Rp)" class="sm:col-span-3 rounded-lg border border-slate-300 px-3 py-2 font-bold">
                        <input type="text" name="admin_notes" value="{{ $q->admin_notes }}" placeholder="Catatan penawaran resmi tim B2B..." class="sm:col-span-4 rounded-lg border border-slate-300 px-3 py-2">
                        <button type="submit" class="sm:col-span-2 h-9 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">Kirim Respon</button>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-500">Belum ada permintaan penawaran (RFQ).</div>
            @endforelse
            <div>{{ $quotes->links() }}</div>
        </div>
    @else
        <div class="space-y-4">
            @forelse($profiles as $prof)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 text-xs space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-sm text-slate-900">{{ $prof->company_name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $prof->isApproved() ? 'bg-emerald-100 text-emerald-800' : ($prof->status === 'pending' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800') }}">
                                    {{ $prof->statusLabel() }}
                                </span>
                            </div>
                            <div class="text-slate-600 mt-1">
                                {{ $prof->businessTypeLabel() }} · PIC: <strong>{{ $prof->pic_name }}</strong> ({{ $prof->pic_phone }}) · Akun: {{ $prof->user?->email }}
                            </div>
                            <div class="text-slate-500 mt-0.5">
                                Cabang: {{ $prof->preferredStore?->name }} · Estimasi belanja: Rp {{ number_format($prof->estimated_monthly_spend, 0, ',', '.') }}/bln · Total PO: {{ $prof->orders_count }}
                            </div>
                            <div class="text-slate-500 mt-0.5">Alamat: {{ $prof->business_address }} @if($prof->tax_id) · NPWP/NIB: {{ $prof->tax_id }} @endif</div>
                        </div>
                    </div>

                    <form action="{{ route('admin.b2b.profiles.update', $prof) }}" method="POST" class="grid sm:grid-cols-6 gap-2.5 items-end pt-3 border-t border-slate-100">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block font-bold mb-1">Status Verifikasi</label>
                            <select name="status" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 font-bold">
                                <option value="pending" @selected($prof->status === 'pending')>Pending</option>
                                <option value="approved" @selected($prof->status === 'approved')>Disetujui (Aktif)</option>
                                <option value="rejected" @selected($prof->status === 'rejected')>Ditolak</option>
                                <option value="suspended" @selected($prof->status === 'suspended')>Ditangguhkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Diskon Tier (%)</label>
                            <input type="number" name="discount_percent" value="{{ $prof->discount_percent }}" min="0" max="40" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-bold">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Termin Bayar</label>
                            <select name="payment_term_days" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 font-bold">
                                <option value="0" @selected($prof->payment_term_days === 0)>Prepaid (0 Hari)</option>
                                <option value="7" @selected($prof->payment_term_days === 7)>NET 7 Hari</option>
                                <option value="14" @selected($prof->payment_term_days === 14)>NET 14 Hari</option>
                                <option value="30" @selected($prof->payment_term_days === 30)>NET 30 Hari</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Limit Kredit (Rp)</label>
                            <input type="number" name="credit_limit" value="{{ $prof->credit_limit }}" min="0" step="500000" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-bold">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Alasan Tolak (Opsional)</label>
                            <input type="text" name="rejection_reason" value="{{ $prof->rejection_reason }}" placeholder="Jika ditolak" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </div>
                        <button type="submit" class="h-9 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                            Simpan Kebijakan
                        </button>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-500">Belum ada pengajuan Mitra B2B.</div>
            @endforelse
            <div>{{ $profiles->links() }}</div>
        </div>
    @endif
@endsection
