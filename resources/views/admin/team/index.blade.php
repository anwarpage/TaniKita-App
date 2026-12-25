@extends('layouts.admin')

@section('title', 'Tim & Hak Akses — TaniKita OMS')
@section('page_title', 'Tim Internal & Undangan Staff')
@section('page_subtitle', 'Undang anggota operasional berbasis Invite-Only dan atur scope cabang serta izin RBAC.')

@section('admin_content')
    @if(session('latest_invite_url'))
        <div class="rounded-xl bg-[#ebf4ef] border border-[#135031]/25 p-4 text-[13px] text-[#135031] space-y-2" x-data>
            <div class="font-semibold">Link Undangan Staff Siap Dikirim (Berlaku 48 Jam)</div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" readonly value="{{ session('latest_invite_url') }}" class="oms-input flex-1 min-w-[260px] h-9 px-3 font-mono text-[12px] bg-white">
                <button
                    type="button"
                    @click="navigator.clipboard?.writeText(@js(session('latest_invite_url'))); $store.toast.show('Link undangan disalin')"
                    class="oms-btn-primary h-9 px-4 text-[12.5px]"
                >
                    Salin Link
                </button>
            </div>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Invite Form --}}
        <section class="lg:col-span-4 oms-surface p-5">
            <h2 class="text-[14.5px] font-semibold text-[#141816]">Undang Staff Baru</h2>
            <p class="text-[12px] text-[#58605b] mt-0.5 mb-4">Gunakan email kerja baru yang belum terdaftar sebagai pelanggan.</p>

            <form action="{{ route('admin.team.invite') }}" method="POST" class="space-y-3.5 text-[13px]">
                @csrf
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Mis. Rizky Pratama" class="oms-input w-full h-9 px-3">
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Email Kerja</label>
                    <input type="email" name="email" required placeholder="rizky@tanikita.id" class="oms-input w-full h-9 px-3">
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Role &amp; Hak Akses</label>
                    <select name="role" required class="oms-input w-full h-9 px-3 font-medium">
                        @foreach($staffRoles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-[#2d3530] mb-1">Penugasan Cabang</label>
                    <select name="store_id" class="oms-input w-full h-9 px-3">
                        <option value="">Lintas Semua Cabang</option>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="oms-btn-primary w-full h-9 text-[12.5px]">Buat Link Undangan</button>
            </form>
        </section>

        {{-- Active Staff & Invitations --}}
        <div class="lg:col-span-8 space-y-5">
            <section class="oms-surface overflow-hidden">
                <div class="px-5 py-3.5 border-b border-black/8 flex items-center justify-between">
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Anggota Tim Internal ({{ $staffMembers->count() }})</h2>
                </div>
                <div class="divide-y divide-black/6 text-[13px]">
                    @foreach($staffMembers as $member)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[#141816]">{{ $member->name }}</span>
                                    <x-admin.status-dot :tone="$member->is_active ? 'success' : 'danger'" :label="$member->roleLabel()" />
                                    @if(! $member->is_active)
                                        <span class="text-[11px] font-semibold text-[#a61d24]">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="text-[12px] text-[#58605b] mt-0.5">{{ $member->email }} · {{ $member->assignedStore?->name ?? 'Semua Cabang' }}</div>
                            </div>

                            <form action="{{ route('admin.team.staff.update', $member) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <select name="role" aria-label="Role {{ $member->name }}" class="oms-input h-8 px-2 text-[12px] font-medium">
                                    @foreach($staffRoles as $r)
                                        <option value="{{ $r->value }}" @selected($member->roleEnum() === $r)>{{ $r->label() }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_store_id" aria-label="Cabang {{ $member->name }}" class="oms-input h-8 px-2 text-[12px]">
                                    <option value="">Semua Cabang</option>
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}" @selected($member->assigned_store_id === $st->id)>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                                <label class="inline-flex items-center gap-1.5 px-2 text-[12px] font-medium cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" @checked($member->is_active) class="accent-[#135031]"> Aktif
                                </label>
                                <button type="submit" class="oms-btn-secondary h-8 px-3 text-[12px]">Simpan</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="oms-surface overflow-hidden" x-data>
                <div class="px-5 py-3.5 border-b border-black/8">
                    <h2 class="text-[14.5px] font-semibold text-[#141816]">Riwayat Undangan Staff</h2>
                </div>
                <div class="divide-y divide-black/6 text-[13px]">
                    @forelse($invitations as $inv)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold text-[#141816]">{{ $inv->name }} <span class="text-[#58605b] font-normal">({{ $inv->email }})</span></div>
                                <div class="text-[12px] text-[#58605b] mt-0.5">
                                    Role: <strong class="text-[#141816]">{{ $inv->roleEnum()?->label() ?? $inv->role }}</strong> · {{ $inv->statusLabel() }} · Exp {{ $inv->expires_at->format('d M Y, H:i') }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($inv->isPending())
                                    <button
                                        type="button"
                                        @click="navigator.clipboard?.writeText(@js(route('staff.invitation.show', $inv->token))); $store.toast.show('Link undangan disalin')"
                                        class="oms-btn-secondary h-8 px-3 text-[12px]"
                                    >Salin Link</button>
                                    <form action="{{ route('admin.team.invitations.revoke', $inv) }}" method="POST" onsubmit="return confirm('Cabut undangan untuk {{ addslashes($inv->email) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="h-8 px-2.5 rounded-lg border border-[#a61d24]/25 bg-[#fef0f0] text-[#a61d24] text-[12px] font-semibold cursor-pointer">Cabut</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-admin.empty-state icon="lucide-mail" title="Belum ada undangan staff" description="Buat undangan baru dari panel sebelah kiri." />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
