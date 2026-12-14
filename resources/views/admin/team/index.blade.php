@extends('layouts.admin')

@section('title', 'Tim & Undangan Staff — TaniKita OMS')
@section('page_title', 'Tim Internal & Undangan Staff (Invite-Only)')
@section('page_subtitle', 'Khusus Super Admin: undang staff baru dengan role spesifik dan kelola hak akses tim operasional.')

@section('admin_content')
    @if(session('latest_invite_url'))
        <div class="rounded-2xl bg-emerald-50 border-2 border-emerald-300 p-4 text-xs text-emerald-950 space-y-2" x-data>
            <div class="font-extrabold text-sm">Link Undangan Staff Siap Dikirim (Berlaku 48 Jam)</div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" readonly value="{{ session('latest_invite_url') }}" class="flex-1 min-w-[260px] rounded-lg border border-emerald-300 bg-white px-3 py-2 font-mono text-[11px]">
                <button
                    type="button"
                    @click="navigator.clipboard?.writeText(@js(session('latest_invite_url'))); $store.toast.show('Link undangan disalin!')"
                    class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer"
                >
                    Salin Link
                </button>
            </div>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Invite Form --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900">Undang Staff / Admin Baru</h2>
            <p class="text-[11px] text-slate-500 mt-0.5 mb-4">Gunakan email kerja baru yang belum terdaftar sebagai pelanggan.</p>

            <form action="{{ route('admin.team.invite') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Nama Lengkap Staff</label>
                    <input type="text" name="name" required placeholder="Mis. Rizky Pratama" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">Email Kerja</label>
                    <input type="email" name="email" required placeholder="rizky@tanikita.id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold mb-1">Role &amp; Hak Akses</label>
                    <select name="role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                        @foreach($staffRoles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Penugasan Cabang (Opsional)</label>
                    <select name="store_id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">Lintas Semua Cabang</option>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full h-10 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold cursor-pointer">
                    Buat Link Undangan Staff
                </button>
            </form>
        </div>

        {{-- Active Internal Staff --}}
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-extrabold text-slate-900">
                    Anggota Tim Internal Aktif ({{ $staffMembers->count() }})
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @foreach($staffMembers as $member)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-slate-900">{{ $member->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $member->roleEnum()->badgeClasses() }}">{{ $member->roleLabel() }}</span>
                                    @if(! $member->is_active)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-bold">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $member->email }} · Cabang: {{ $member->assignedStore?->name ?? 'Semua Cabang' }}</div>
                            </div>

                            <form action="{{ route('admin.team.staff.update', $member) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <select name="role" class="rounded-lg border border-slate-300 px-2 py-1 text-[11px] font-bold">
                                    @foreach($staffRoles as $r)
                                        <option value="{{ $r->value }}" @selected($member->roleEnum() === $r)>{{ $r->label() }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_store_id" class="rounded-lg border border-slate-300 px-2 py-1 text-[11px]">
                                    <option value="">Semua Cabang</option>
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}" @selected($member->assigned_store_id === $st->id)>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                                <label class="inline-flex items-center gap-1 px-2 text-[11px] font-semibold">
                                    <input type="checkbox" name="is_active" value="1" @checked($member->is_active)> Aktif
                                </label>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold cursor-pointer">Simpan</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Invitation Ledger --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden" x-data>
                <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-extrabold text-slate-900">
                    Riwayat Undangan Staff
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($invitations as $inv)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900">{{ $inv->name }} <span class="text-slate-500 font-normal">({{ $inv->email }})</span></div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Role: <strong>{{ $inv->roleEnum()?->label() ?? $inv->role }}</strong> · Status: <strong>{{ $inv->statusLabel() }}</strong> · Exp: {{ $inv->expires_at->format('d M Y, H:i') }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($inv->isPending())
                                    <button
                                        type="button"
                                        @click="navigator.clipboard?.writeText(@js(route('staff.invitation.show', $inv->token))); $store.toast.show('Link undangan disalin!')"
                                        class="px-2.5 py-1 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-800 font-bold cursor-pointer"
                                    >Salin Link</button>
                                    <form action="{{ route('admin.team.invitations.revoke', $inv) }}" method="POST" onsubmit="return confirm('Cabut undangan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 font-bold cursor-pointer">Cabut</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-500">Belum ada undangan staff yang dikirim.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
