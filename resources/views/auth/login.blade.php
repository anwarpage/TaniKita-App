@extends('layouts.app')

@section('title', 'Masuk — TaniKita')

@section('content')
    @php
        $showDemoPanel = app()->environment(['local', 'testing']) || (bool) config('app.demo_mode');
        $demoAccounts = $showDemoPanel ? [
            'customer' => [
                [
                    'label' => 'Nadia Rahmawati',
                    'role' => 'Pelanggan + TaniBox',
                    'email' => 'nadia123@gmail.com',
                    'password' => 'password',
                    'badgeClass' => 'bg-emerald-100 text-emerald-800',
                ],
                [
                    'label' => 'Kopi Banua (Hendra)',
                    'role' => 'Mitra B2B Aktif',
                    'email' => 'kafe@tanikita.id',
                    'password' => 'password',
                    'badgeClass' => 'bg-amber-100 text-amber-900',
                ],
            ],
            'staff' => [
                [
                    'label' => 'Super Admin',
                    'role' => 'Full OMS & Tim',
                    'email' => 'admin@tanikita.id',
                    'password' => 'password',
                    'badgeClass' => 'bg-slate-900 text-white',
                ],
                [
                    'label' => 'Manajer Cabang',
                    'role' => 'Order & Inventori',
                    'email' => 'manager@tanikita.id',
                    'password' => 'password',
                    'badgeClass' => 'bg-blue-100 text-blue-800',
                ],
                [
                    'label' => 'Staf Gudang',
                    'role' => 'Packing & Stok',
                    'email' => 'gudang@tanikita.id',
                    'password' => 'password',
                    'badgeClass' => 'bg-teal-100 text-teal-800',
                ],
                [
                    'label' => 'Manajer B2B',
                    'role' => 'Mitra & RFQ',
                    'email' => 'b2b@tanikita.id',
                    'password' => 'password',
                    'badgeClass' => 'bg-violet-100 text-violet-800',
                ],
            ],
        ] : ['customer' => [], 'staff' => []];
    @endphp

    <script>
        window.tanikitaLogin = function () {
            return {
                email: @json(old('email', '')),
                password: '',
                showPassword: false,
                selectedLabel: '',
                selectedEmail: '',

                fillDemo(email, password, label) {
                    this.email = email;
                    this.password = password;
                    this.selectedEmail = email;
                    this.selectedLabel = label;

                    this.$nextTick(() => {
                        const btn = document.getElementById('login-submit-btn');
                        if (btn) {
                            btn.focus();
                        }
                    });
                },
            };
        };
    </script>

    <section class="bg-[#F4F6F5] min-h-[82vh] py-10 sm:py-14 px-4" x-data="tanikitaLogin()">
        <div class="{{ $showDemoPanel ? 'max-w-4xl grid lg:grid-cols-12 gap-6 items-start' : 'max-w-md' }} mx-auto">
            {{-- Left: Login Form --}}
            <div class="{{ $showDemoPanel ? 'lg:col-span-6' : '' }} bg-white rounded-3xl border border-[#171A18]/10 shadow-xs p-7 sm:p-8">
                <div class="flex items-center gap-2 mb-5">
                    <img src="{{ asset('images/brand/favicon.png') }}" alt="TaniKita" class="w-8 h-8 rounded-lg object-contain">
                    <span class="text-lg font-extrabold tracking-tight text-[#171A18]">Tani<span class="text-[#1B6B42]">Kita</span></span>
                </div>

                <h1 class="text-2xl font-extrabold text-[#171A18]">Masuk ke Akun Anda</h1>
                <p class="text-xs text-[#58605B] mt-1">Belanja bahan segar, pantau TaniBox, kelola PO B2B, atau masuk ke Admin OMS.</p>

                @if($errors->any())
                    <div class="mt-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div
                    x-show="selectedLabel"
                    x-cloak
                    class="mt-4 px-3.5 py-2.5 rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 text-xs font-bold text-[#135031] flex items-center justify-between gap-2"
                >
                    <span>✓ Form diisi untuk <strong x-text="selectedLabel"></strong></span>
                    <span class="text-[11px] font-semibold">Klik Masuk</span>
                </div>

                <form action="{{ route('login') }}" method="POST" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="login-email" class="block text-xs font-bold text-[#171A18] mb-1">Email</label>
                        <input
                            id="login-email"
                            type="email"
                            name="email"
                            x-model="email"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="w-full h-11 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm focus:border-[#1B6B42] outline-none transition"
                        >
                    </div>
                    <div>
                        <label for="login-password" class="block text-xs font-bold text-[#171A18] mb-1">Kata Sandi</label>
                        <div class="relative">
                            <input
                                id="login-password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                x-model="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="w-full h-11 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white pl-3.5 pr-16 text-sm focus:border-[#1B6B42] outline-none transition"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-[#58605B] hover:text-[#171A18] cursor-pointer"
                                x-text="showPassword ? 'Tutup' : 'Lihat'"
                            ></button>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-[#58605B] cursor-pointer">
                        <input type="checkbox" name="remember" class="accent-[#1B6B42] rounded">
                        <span>Ingat sesi saya di perangkat ini</span>
                    </label>

                    <button
                        id="login-submit-btn"
                        type="submit"
                        class="w-full h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white font-extrabold text-sm shadow-xs transition cursor-pointer focus:ring-4 focus:ring-[#1B6B42]/25"
                    >
                        Masuk Sekarang
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-[#58605B]">
                    Belum punya akun pelanggan?
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1 font-extrabold text-[#1B6B42] hover:underline">
                        <span>Daftar Gratis</span>
                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                    </a>
                </p>
            </div>

            @if($showDemoPanel)
                {{-- Right: 1-Click Demo Account Autofill Panel (Local/Testing Only) --}}
                <div class="lg:col-span-6 bg-white rounded-3xl border border-[#171A18]/10 shadow-xs p-6 sm:p-7 space-y-5">
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#EFF8F3] text-[#135031] text-[10px] font-extrabold uppercase tracking-wider">
                        Akses Cepat Demo · 1-Klik Isi Otomatis
                    </span>
                    <h2 class="text-base sm:text-lg font-extrabold text-[#171A18] mt-1.5">Pilih Akun Demo untuk Mencoba</h2>
                    <p class="text-xs text-[#58605B] mt-0.5">Klik kartu di bawah untuk langsung mengisi email &amp; kata sandi ke form login tanpa copy-paste.</p>
                </div>

                {{-- Customer & B2B Group --}}
                <div class="space-y-2">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#58605B]">Pelanggan &amp; Mitra Bisnis</div>
                    <div class="grid gap-2">
                        @foreach($demoAccounts['customer'] as $acc)
                            <button
                                type="button"
                                @click="fillDemo('{{ $acc['email'] }}', '{{ $acc['password'] }}', '{{ $acc['label'] }}')"
                                :class="selectedEmail === '{{ $acc['email'] }}' ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/10 bg-[#FAFAFA] hover:border-[#1B6B42]/45 hover:bg-white'"
                                class="w-full p-3.5 rounded-2xl border-2 text-left transition cursor-pointer flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs sm:text-sm font-extrabold text-[#171A18]">{{ $acc['label'] }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ $acc['badgeClass'] }}">{{ $acc['role'] }}</span>
                                    </div>
                                    <div class="text-xs font-mono text-[#58605B] mt-0.5 truncate">{{ $acc['email'] }}</div>
                                </div>
                                <span class="inline-flex items-center gap-1 text-xs font-extrabold text-[#1B6B42] shrink-0">
                                    <span x-show="selectedEmail === '{{ $acc['email'] }}'" x-cloak class="inline-flex items-center gap-1">
                                        <span>Terisi</span>
                                        <x-lucide-check class="w-3.5 h-3.5" />
                                    </span>
                                    <span x-show="selectedEmail !== '{{ $acc['email'] }}'" class="inline-flex items-center gap-1">
                                        <span>Isi</span>
                                        <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Internal Staff RBAC Group --}}
                <div class="space-y-2">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#58605B]">Tim Internal (Enterprise Admin OMS)</div>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach($demoAccounts['staff'] as $acc)
                            <button
                                type="button"
                                @click="fillDemo('{{ $acc['email'] }}', '{{ $acc['password'] }}', '{{ $acc['label'] }}')"
                                :class="selectedEmail === '{{ $acc['email'] }}' ? 'border-[#1B6B42] bg-[#EFF8F3]' : 'border-[#171A18]/10 bg-[#FAFAFA] hover:border-[#1B6B42]/45 hover:bg-white'"
                                class="p-3 rounded-2xl border-2 text-left transition cursor-pointer flex flex-col justify-between gap-1.5"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-extrabold text-[#171A18]">{{ $acc['label'] }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold {{ $acc['badgeClass'] }}">{{ $acc['role'] }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[11px] font-mono text-[#58605B] truncate">{{ $acc['email'] }}</span>
                                    <span class="text-[11px] font-extrabold text-[#1B6B42] shrink-0" x-text="selectedEmail === '{{ $acc['email'] }}' ? '✓' : 'Isi'"></span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
                </div>
            @endif
        </div>
    </section>
@endsection
