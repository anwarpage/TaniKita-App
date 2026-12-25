@extends('layouts.admin')

@section('title', 'Mitra B2B & RFQ — TaniKita OMS')
@section('page_title', 'Mitra Bisnis (B2B HORECA) & RFQ')
@section('page_subtitle', 'Verifikasi pengajuan mitra usaha, atur tier diskon grosir, termin NET, limit kredit, dan respon RFQ.')

@section('admin_content')
    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-admin.stat-card label="Pengajuan Pending" :value="$summary['pending']" subtext="Menunggu verifikasi tim B2B" icon="lucide-user-plus" :tone="$summary['pending'] > 0 ? 'warn' : 'neutral'" />
        <x-admin.stat-card label="Mitra B2B Aktif" :value="$summary['approved']" subtext="Dapat menerbitkan PO grosir" icon="lucide-building-2" tone="brand" />
        <x-admin.stat-card label="RFQ Baru Masuk" :value="$summary['new_quotes']" subtext="Menunggu penawaran harga" icon="lucide-file-spreadsheet" :tone="$summary['new_quotes'] > 0 ? 'info' : 'neutral'" />
        <x-admin.stat-card label="Piutang Faktur NET" :value="'Rp '.number_format($summary['outstanding_net'], 0, ',', '.')" subtext="Total tagihan tempo berjalan" icon="lucide-landmark" />
    </div>

    {{-- Sub-View Switcher & Status Filter --}}
    <div class="oms-surface p-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1">
            <a href="{{ route('admin.b2b.index', ['view' => 'profiles']) }}" class="oms-tab {{ $viewTab === 'profiles' ? 'is-active' : '' }}">
                <span>Akun Mitra B2B</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums {{ $viewTab === 'profiles' ? 'bg-white/20 text-white' : 'bg-black/6 text-[#58605b]' }}">{{ $profiles->total() }}</span>
            </a>
            <a href="{{ route('admin.b2b.index', ['view' => 'quotes']) }}" class="oms-tab {{ $viewTab === 'quotes' ? 'is-active' : '' }}">
                <span>Permintaan Penawaran (RFQ)</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold tabular-nums {{ $viewTab === 'quotes' ? 'bg-white/20 text-white' : 'bg-black/6 text-[#58605b]' }}">{{ $quotes->total() }}</span>
            </a>
        </div>

        @if($viewTab === 'profiles')
            <div class="flex items-center gap-1 text-[12px]">
                @foreach(['all' => 'Semua', 'pending' => 'Pending', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'] as $sk => $sl)
                    <a
                        href="{{ route('admin.b2b.index', ['view' => 'profiles', 'status' => $sk]) }}"
                        class="px-2.5 py-1 rounded-lg font-medium transition {{ $statusFilter === $sk ? 'bg-[#ebf4ef] text-[#135031] font-semibold' : 'text-[#58605b] hover:bg-black/5' }}"
                    >
                        {{ $sl }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if($viewTab === 'quotes')
        <div class="space-y-4">
            @forelse($quotes as $q)
                @php
                    $qTone = match ($q->status) {
                        'quoted', 'closed' => 'success',
                        'rejected' => 'danger',
                        'reviewed' => 'info',
                        default => 'warn',
                    };
                @endphp
                <article class="oms-surface p-5 text-[13px] space-y-3.5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-[#141816] text-white font-mono text-[11px] font-semibold">{{ $q->quote_number ?? 'RFQ-'.$q->id }}</span>
                                <h2 class="text-[15px] font-semibold text-[#141816]">{{ $q->company_name }}</h2>
                                @if($q->b2bProfile)
                                    <span class="px-2 py-0.5 rounded-md bg-[#ebf4ef] text-[#135031] text-[11px] font-semibold">Mitra Terdaftar</span>
                                @endif
                            </div>
                            <div class="text-[#2d3530]">
                                PIC: <strong>{{ $q->user?->name ?? $q->contact_name }}</strong> ({{ $q->contact_email ?: $q->user?->email ?: '-' }}) · WA: <strong class="tabular-nums">{{ $q->contact_phone }}</strong>
                            </div>
                            <div class="text-[12px] text-[#58605b]">
                                Diajukan {{ $q->created_at->format('d M Y, H:i') }} WITA · Target kirim: {{ $q->requested_delivery_date?->format('d M Y') ?? 'Fleksibel' }}
                                @if($q->responder)
                                    · Ditanggapi oleh {{ $q->responder->name }}
                                @endif
                            </div>
                        </div>
                        <x-admin.status-dot :tone="$qTone" :label="$q->statusLabel()" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#f8f9f7] border border-black/8 whitespace-pre-line text-[12.5px] text-[#2d3530] leading-relaxed">{{ $q->items_summary }}</div>

                    <form action="{{ route('admin.b2b.quotes.update', $q) }}" method="POST" class="grid sm:grid-cols-12 gap-2.5 items-end pt-2 border-t border-black/8">
                        @csrf
                        @method('PATCH')
                        <div class="sm:col-span-3">
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Status RFQ</label>
                            <select name="status" class="oms-input w-full h-9 px-2.5 text-[12.5px] font-medium">
                                @foreach(['new' => 'Baru Masuk', 'reviewed' => 'Sedang Ditinjau', 'quoted' => 'Penawaran Dikirim', 'closed' => 'Selesai', 'rejected' => 'Ditolak'] as $k => $v)
                                    <option value="{{ $k }}" @selected($q->status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Total Penawaran (Rp)</label>
                            <input type="number" name="quoted_total" value="{{ $q->quoted_total }}" min="0" step="10000" placeholder="0" class="oms-input w-full h-9 px-3 text-[12.5px] font-semibold tabular-nums">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Catatan Penawaran Resmi</label>
                            <input type="text" name="admin_notes" value="{{ $q->admin_notes }}" placeholder="Catatan harga, jadwal panen, atau syarat kirim…" class="oms-input w-full h-9 px-3 text-[12.5px]">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="oms-btn-primary w-full h-9 text-[12.5px]">Kirim Respon</button>
                        </div>
                    </form>
                </article>
            @empty
                <div class="oms-surface">
                    <x-admin.empty-state icon="lucide-file-spreadsheet" title="Belum ada permintaan penawaran (RFQ)" description="Permintaan RFQ dari mitra hotel, restoran, dan katering akan muncul di sini." />
                </div>
            @endforelse
            <div>{{ $quotes->links() }}</div>
        </div>
    @else
        <div class="space-y-4">
            @forelse($profiles as $prof)
                @php
                    $profTone = match ($prof->status) {
                        'approved' => 'success',
                        'pending' => 'warn',
                        default => 'danger',
                    };
                @endphp
                <article class="oms-surface p-5 text-[13px] space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[15px] font-semibold text-[#141816]">{{ $prof->company_name }}</h2>
                                <x-admin.status-dot :tone="$profTone" :label="$prof->statusLabel()" />
                                <span class="px-2 py-0.5 rounded-md bg-[#eff1ee] text-[#424b46] text-[11px] font-medium">{{ $prof->businessTypeLabel() }}</span>
                            </div>
                            <div class="text-[#2d3530]">
                                PIC: <strong>{{ $prof->pic_name }}</strong> ({{ $prof->pic_phone }}) · {{ $prof->user?->email }}
                            </div>
                            <div class="text-[12px] text-[#58605b] tabular-nums">
                                Cabang: {{ $prof->preferredStore?->name }} · Estimasi belanja: <strong class="text-[#141816]">Rp {{ number_format($prof->estimated_monthly_spend, 0, ',', '.') }}/bln</strong> · Total PO: {{ $prof->orders_count }}
                            </div>
                            <div class="text-[12px] text-[#58605b]">
                                {{ $prof->business_address }} @if($prof->tax_id) · NPWP/NIB: <span class="font-mono">{{ $prof->tax_id }}</span> @endif
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('admin.b2b.profiles.update', $prof) }}" method="POST" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end pt-3.5 border-t border-black/8">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Status Verifikasi</label>
                            <select name="status" class="oms-input w-full h-9 px-2.5 text-[12.5px] font-medium">
                                <option value="pending" @selected($prof->status === 'pending')>Pending</option>
                                <option value="approved" @selected($prof->status === 'approved')>Disetujui (Aktif)</option>
                                <option value="rejected" @selected($prof->status === 'rejected')>Ditolak</option>
                                <option value="suspended" @selected($prof->status === 'suspended')>Ditangguhkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Diskon Tier (%)</label>
                            <input type="number" name="discount_percent" value="{{ $prof->discount_percent }}" min="0" max="40" required class="oms-input w-full h-9 px-3 text-[12.5px] font-semibold tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Termin Bayar</label>
                            <select name="payment_term_days" class="oms-input w-full h-9 px-2.5 text-[12.5px] font-medium">
                                <option value="0" @selected($prof->payment_term_days === 0)>Prepaid (0 Hari)</option>
                                <option value="7" @selected($prof->payment_term_days === 7)>NET 7 Hari</option>
                                <option value="14" @selected($prof->payment_term_days === 14)>NET 14 Hari</option>
                                <option value="30" @selected($prof->payment_term_days === 30)>NET 30 Hari</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Limit Kredit (Rp)</label>
                            <input type="number" name="credit_limit" value="{{ $prof->credit_limit }}" min="0" step="500000" required class="oms-input w-full h-9 px-3 text-[12.5px] font-semibold tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11.5px] font-semibold text-[#58605b] mb-1">Alasan Tolak</label>
                            <input type="text" name="rejection_reason" value="{{ $prof->rejection_reason }}" placeholder="Opsional jika ditolak" class="oms-input w-full h-9 px-3 text-[12.5px]">
                        </div>
                        <button type="submit" class="oms-btn-primary h-9 text-[12.5px]">
                            Simpan Kebijakan
                        </button>
                    </form>
                </article>
            @empty
                <div class="oms-surface">
                    <x-admin.empty-state icon="lucide-building-2" title="Belum ada pengajuan Mitra B2B" description="Pengajuan akun kemitraan HORECA akan tampil di daftar ini." />
                </div>
            @endforelse
            <div>{{ $profiles->links() }}</div>
        </div>
    @endif
@endsection
