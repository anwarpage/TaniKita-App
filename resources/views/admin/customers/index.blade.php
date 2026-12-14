@extends('layouts.admin')

@section('title', 'Pelanggan (CRM) — TaniKita OMS')
@section('page_title', 'Daftar Pelanggan (Read-Only CRM)')
@section('page_subtitle', 'Data pelanggan retail & B2B. Penambahan akun tim internal hanya dilakukan melalui Undangan Staff.')

@section('admin_content')
    <div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-2">
        <span><strong>Kebijakan Keamanan RBAC:</strong> Akun pelanggan tidak dapat dipromosikan menjadi Admin/Staff. Untuk menambah tim internal, gunakan menu <strong>Tim &amp; Undangan Staff</strong>.</span>
        @if(auth()->user()->hasPermission('team'))
            <a href="{{ route('admin.team.index') }}" class="inline-flex items-center gap-1 font-extrabold text-emerald-700 hover:underline">
                <span>Buka Undangan Staff</span>
                <x-lucide-arrow-right class="w-3.5 h-3.5" />
            </a>
        @endif
    </div>

    <form action="{{ route('admin.customers.index') }}" method="GET" class="flex gap-2 max-w-md text-xs">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau nomor HP pelanggan..." class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2">
        <button type="submit" class="px-4 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">Cari</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-3">Kontak</th>
                        <th class="py-3 px-3">Segmen</th>
                        <th class="py-3 px-3 text-center">Total Order</th>
                        <th class="py-3 px-4 text-right">Total Belanja Lunas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $cust)
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $cust->name }}</div>
                                <div class="text-[11px] text-slate-500">Bergabung {{ $cust->created_at->format('d M Y') }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div>{{ $cust->email }}</div>
                                <div class="text-[11px] text-slate-500">{{ $cust->phone ?: '-' }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @if($cust->b2bProfile && $cust->b2bProfile->isApproved())
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold">B2B · {{ $cust->b2bProfile->company_name }}</span>
                                @elseif($cust->b2bProfile)
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">B2B ({{ $cust->b2bProfile->statusLabel() }})</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 text-[10px] font-bold">Retail</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center font-bold">{{ $cust->orders_count }}</td>
                            <td class="py-3 px-4 text-right font-extrabold tabular-nums">Rp {{ number_format((int) $cust->total_spent, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada data pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $customers->links() }}</div>
    </div>
@endsection
