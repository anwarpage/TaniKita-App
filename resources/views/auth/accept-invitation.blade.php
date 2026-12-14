@extends('layouts.admin')

@section('title', 'Aktivasi Undangan Tim Internal — TaniKita OMS')

@section('body')
    <div class="min-h-screen flex items-center justify-center p-4 bg-slate-100">
        <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <div class="flex items-center gap-2.5 mb-6">
                <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-8 h-8 rounded-lg">
                <div>
                    <div class="text-base font-extrabold text-slate-900 leading-none">Tani<span class="text-emerald-700">Kita</span> OMS</div>
                    <div class="text-[11px] font-semibold text-slate-500 mt-0.5">Aktivasi Akun Tim Internal</div>
                </div>
            </div>

            @if(session('error'))
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-semibold text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if(! $isValid || $emailTaken)
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900 space-y-2">
                    <div class="font-extrabold">Undangan Tidak Dapat Digunakan</div>
                    <p class="text-xs leading-relaxed">
                        @if($emailTaken)
                            Email <strong>{{ $invitation->email }}</strong> sudah terdaftar di sistem. Untuk keamanan, akun pelanggan tidak dapat dikonversi menjadi akun admin/staff. Mintalah Super Admin mengundang menggunakan email kerja terpisah.
                        @else
                            Status undangan ini adalah <strong>{{ $invitation->statusLabel() }}</strong>. Silakan hubungi Super Admin untuk mengirim undangan baru.
                        @endif
                    </p>
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-emerald-700 hover:underline">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" />
                        <span>Kembali ke halaman masuk</span>
                    </a>
                </div>
            @else
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 mb-5 text-xs text-emerald-950 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-emerald-800">Role Ditugaskan</span>
                        <span class="px-2 py-0.5 rounded-md font-extrabold {{ $invitation->roleEnum()?->badgeClasses() ?? 'bg-slate-800 text-white' }}">
                            {{ $invitation->roleEnum()?->label() ?? $invitation->role }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-emerald-800">Email Kerja</span>
                        <strong class="font-bold">{{ $invitation->email }}</strong>
                    </div>
                    @if($invitation->store)
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-emerald-800">Cabang Tugas</span>
                            <strong class="font-bold">{{ $invitation->store->name }}</strong>
                        </div>
                    @endif
                    <div class="text-[11px] text-emerald-700 pt-1">
                        Diundang oleh {{ $invitation->inviter?->name ?? 'Super Admin' }} · Berlaku hingga {{ $invitation->expires_at->format('d M Y, H:i') }} WITA
                    </div>
                </div>

                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('staff.invitation.accept', $invitation->token) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required value="{{ old('name', $invitation->name) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp Aktif</label>
                        <input type="text" name="phone" required value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru (min. 8 karakter)</label>
                        <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                        <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                    </div>

                    <button type="submit" class="w-full h-11 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-sm transition cursor-pointer">
                        Aktifkan Akun &amp; Masuk OMS
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
