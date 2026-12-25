@extends('layouts.admin')

@section('title', 'Pelanggan (CRM) — TaniKita OMS')
@section('page_title', 'Pelanggan & Segmen (CRM)')
@section('page_subtitle', 'Direktori pelanggan Retail & B2B beserta histori kontribusi belanja lunas (Read-Only RBAC).')

@section('topbar_actions')
    @if(auth()->user()->hasPermission('team'))
        <a href="{{ route('admin.team.index') }}" class="oms-btn-secondary h-9 px-3 text-[12.5px]">
            <x-lucide-user-plus class="w-3.5 h-3.5 text-[#58605b]" />
            <span>Undang Tim Internal</span>
        </a>
    @endif
@endsection

@section('admin_content')
    <div class="rounded-xl bg-[#eff1ee] border border-black/8 px-4 py-3 text-[12.5px] text-[#424b46] flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <x-lucide-shield-check class="w-4 h-4 text-[#135031] shrink-0" />
            <span><strong>Kebijakan Isolasi RBAC:</strong> Akun pelanggan tidak dapat dipromosikan menjadi Admin/Staff. Penambahan tim internal dilakukan lewat menu <strong>Tim &amp; Hak Akses</strong>.</span>
        </div>
    </div>

    <form action="{{ route('admin.customers.index') }}" method="GET" class="oms-surface p-3 flex flex-wrap items-center gap-2 max-w-xl text-[12.5px]">
        <div class="flex-1 min-w-[200px] relative">
            <x-lucide-search class="w-4 h-4 text-[#6c7570] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau nomor HP pelanggan…" class="oms-input w-full h-9 pl-9 pr-3">
        </div>
        <button type="submit" class="oms-btn-primary h-9 px-4 text-[12.5px]">Cari</button>
        @if($search !== '')
            <a href="{{ route('admin.customers.index') }}" class="oms-btn-secondary h-9 px-3 text-[12.5px]">Reset</a>
        @endif
    </form>

    <div class="oms-surface overflow-hidden">
        <div class="oms-ledger-wrap">
            <table class="oms-ledger text-[13px]">
                <thead>
                    <tr>
                        <th class="oms-pin pl-5">Pelanggan</th>
                        <th>Kontak</th>
                        <th>Segmen</th>
                        <th class="text-right">Total Order</th>
                        <th class="text-right pr-5">Total Belanja Lunas (LTV)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $cust)
                        <tr>
                            <th scope="row" class="oms-pin pl-5">
                                <div class="font-semibold text-[#141816]">{{ $cust->name }}</div>
                                <div class="text-[11.5px] text-[#58605b]">Bergabung {{ $cust->created_at->format('d M Y') }}</div>
                            </th>
                            <td>
                                <div class="text-[#141816]">{{ $cust->email }}</div>
                                <div class="text-[11.5px] text-[#58605b] tabular-nums">{{ $cust->phone ?: '-' }}</div>
                            </td>
                            <td>
                                @if($cust->b2bProfile && $cust->b2bProfile->isApproved())
                                    <x-admin.status-dot tone="warn" :label="'B2B · '.$cust->b2bProfile->company_name" />
                                @elseif($cust->b2bProfile)
                                    <x-admin.status-dot tone="neutral" :label="'B2B ('.$cust->b2bProfile->statusLabel().')'" />
                                @else
                                    <x-admin.status-dot tone="success" label="Retail" />
                                @endif
                            </td>
                            <td class="text-right font-semibold tabular-nums">{{ $cust->orders_count }}</td>
                            <td class="text-right pr-5 font-semibold text-[#141816] tabular-nums">Rp {{ number_format((int) $cust->total_spent, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="lucide-users" title="Belum ada data pelanggan" description="Pelanggan yang mendaftar di storefront akan tampil di sini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-black/8 bg-[#f8f9f7] flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#58605b] tabular-nums">
            <span>Menampilkan <strong class="text-[#141816]">{{ $customers->count() }}</strong> dari <strong class="text-[#141816]">{{ $customers->total() }}</strong> pelanggan</span>
            <div>{{ $customers->links() }}</div>
        </div>
    </div>
@endsection
