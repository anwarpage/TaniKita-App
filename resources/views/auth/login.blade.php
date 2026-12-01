@extends('layouts.app')

@section('title', 'Masuk — TaniKita')

@section('content')
    <section class="max-w-md mx-auto px-4 py-12">
        <div class="bg-white rounded-3xl border border-gray-100 shadow-xs p-7">
            <h1 class="text-2xl font-extrabold text-gray-900">Masuk ke TaniKita</h1>
            <p class="text-xs text-gray-500 mt-1">Pantau pesanan &amp; belanja lebih cepat di cabang terdekat.</p>

            @if($errors->any())
                <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm focus:border-emerald-500 outline-none">
                </div>
                <label class="flex items-center gap-2 text-xs text-gray-600">
                    <input type="checkbox" name="remember" class="accent-emerald-600">
                    Ingat saya
                </label>
                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm transition cursor-pointer">
                    Masuk
                </button>
            </form>

            <div class="mt-5 p-3.5 rounded-xl bg-gray-50 border border-gray-100 text-[11px] text-gray-600 space-y-1">
                <div class="font-bold text-gray-800">Akun Demo (Seeder):</div>
                <div>Admin Toko: <code>admin@tanikita.id</code> / <code>password</code></div>
                <div>Pelanggan: <code>pelanggan@tanikita.id</code> / <code>password</code></div>
            </div>

            <p class="mt-5 text-center text-xs text-gray-500">
                Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:underline">Daftar Sekarang</a>
            </p>
        </div>
    </section>
@endsection
