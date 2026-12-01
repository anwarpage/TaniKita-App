@extends('layouts.app')

@section('title', 'Daftar Akun — TaniKita')

@section('content')
    <section class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-xs p-7">
            <h1 class="text-2xl font-extrabold text-gray-900">Buat Akun TaniKita</h1>
            <p class="text-xs text-gray-500 mt-1">Belanja bahan segar lebih praktis &amp; hemat.</p>

            @if($errors->any())
                <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('register') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">No. WhatsApp / HP</label>
                    <input type="text" name="phone" required value="{{ old('phone') }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Alamat (Opsional)</label>
                    <textarea name="address" rows="2" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">{{ old('address') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi</label>
                        <input type="password" name="password" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Konfirmasi</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm transition cursor-pointer">
                    Daftar Sekarang
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-gray-500">
                Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">Masuk</a>
            </p>
        </div>
    </section>
@endsection
