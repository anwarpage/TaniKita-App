@extends('layouts.app')

@section('title', 'Pengaturan Akun — TaniKita')

@section('content')
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-gray-900">Akun &amp; Pengaturan Saya</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola profil, alamat pengiriman, keamanan akun, riwayat pembelian, dan status pengantaran.</p>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            {{-- Sidebar Menu Pengguna --}}
            <aside class="lg:col-span-3 space-y-2">
                <div class="bg-white rounded-2xl border border-gray-200 p-4">
                    <div class="font-bold text-gray-900 text-sm">{{ $user->name }}</div>
                    <div class="text-xs text-gray-500 truncate">{{ $user->email }}</div>
                    <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $user->isAdmin() ? 'Admin Store' : 'Pelanggan TaniKita' }}
                    </span>
                </div>

                <nav class="bg-white rounded-2xl border border-gray-200 p-2 space-y-1 text-sm font-semibold">
                    <a href="{{ route('account.index') }}" class="block px-3.5 py-2.5 rounded-xl bg-emerald-50 text-emerald-800 font-bold">
                        Pengaturan Profil &amp; Alamat
                    </a>
                    <a href="{{ route('orders.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-gray-700 hover:bg-gray-50">
                        <span>Riwayat Pembelian</span>
                        <span class="text-xs font-bold text-gray-500">{{ $summary['total_orders'] }}</span>
                    </a>
                    <a href="{{ route('orders.index', ['tab' => 'unpaid']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-gray-700 hover:bg-gray-50">
                        <span>Status Pembayaran</span>
                        @if($summary['unpaid_orders'] > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">{{ $summary['unpaid_orders'] }}</span>
                        @endif
                    </a>
                    <a href="{{ route('orders.index', ['tab' => 'shipping']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-gray-700 hover:bg-gray-50">
                        <span>Status Pengantaran</span>
                        @if($summary['in_progress_orders'] > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">{{ $summary['in_progress_orders'] }}</span>
                        @endif
                    </a>
                    <a href="{{ route('account.subscriptions') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-gray-700 hover:bg-gray-50">
                        <span>Langganan TaniBox</span>
                        <span class="text-xs font-bold text-gray-500">{{ $summary['active_subscriptions'] }}</span>
                    </a>
                    <a href="{{ route('b2b.portal') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-gray-700 hover:bg-gray-50">
                        <span>Portal Bisnis (B2B)</span>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900">GROSIR</span>
                    </a>
                    @if($user->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-emerald-700 hover:bg-emerald-50 font-bold">
                            <span>Dashboard Admin Store</span>
                            <x-lucide-arrow-right class="w-4 h-4" />
                        </a>
                    @endif
                </nav>
            </aside>

            {{-- Main Content --}}
            <div class="lg:col-span-9 space-y-6">
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Ringkasan Cepat --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <a href="{{ route('orders.index', ['tab' => 'unpaid']) }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-emerald-400 transition">
                        <div class="text-xs text-gray-500 font-semibold">Belum Dibayar</div>
                        <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $summary['unpaid_orders'] }}</div>
                    </a>
                    <a href="{{ route('orders.index', ['tab' => 'shipping']) }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-emerald-400 transition">
                        <div class="text-xs text-gray-500 font-semibold">Diproses / Diantar</div>
                        <div class="text-2xl font-extrabold text-blue-700 mt-1">{{ $summary['in_progress_orders'] }}</div>
                    </a>
                    <a href="{{ route('orders.index', ['tab' => 'completed']) }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-emerald-400 transition">
                        <div class="text-xs text-gray-500 font-semibold">Pesanan Selesai</div>
                        <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $summary['completed_orders'] }}</div>
                    </a>
                    <a href="{{ route('account.subscriptions') }}" class="bg-white rounded-xl border border-gray-200 p-4 hover:border-emerald-400 transition">
                        <div class="text-xs text-gray-500 font-semibold">TaniBox Aktif</div>
                        <div class="text-2xl font-extrabold text-gray-900 mt-1">{{ $summary['active_subscriptions'] }}</div>
                    </a>
                </div>

                {{-- Form Profil & Alamat --}}
                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">Profil &amp; Alamat Pengiriman</h2>
                    <form action="{{ route('account.profile.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                                <input type="text" name="name" required value="{{ old('name', $user->name) }}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">No. WhatsApp / HP</label>
                                <input type="text" name="phone" required value="{{ old('phone', $user->phone) }}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" required value="{{ old('email', $user->email) }}" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Pengiriman Default</label>
                            <textarea name="address" rows="3" placeholder="Alamat lengkap untuk mempercepat checkout..." class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">{{ old('address', $user->address) }}</textarea>
                        </div>
                        <div>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer">
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Form Ubah Password --}}
                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <h2 class="text-base font-extrabold text-gray-900 mb-4">Keamanan Akun (Ubah Kata Sandi)</h2>
                    <form action="{{ route('account.password.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi Saat Ini</label>
                            <input type="password" name="current_password" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi Baru</label>
                                <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                                <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-600">
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold cursor-pointer">
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Pesanan Terbaru --}}
                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-base font-extrabold text-gray-900">Aktivitas Pembelian Terbaru</h2>
                        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:underline">
                            <span>Lihat Semua</span>
                            <x-lucide-arrow-right class="w-3.5 h-3.5" />
                        </a>
                    </div>
                    @if($recentOrders->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada transaksi pembelian.</p>
                    @else
                        <div class="divide-y divide-gray-100">
                            @foreach($recentOrders as $order)
                                <a href="{{ route('orders.show', $order->order_number) }}" class="py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-gray-50 px-2 rounded-lg transition">
                                    <div>
                                        <div class="text-sm font-bold text-gray-900">{{ $order->order_number }}</div>
                                        <div class="text-xs text-gray-500">{{ $order->created_at->format('d M Y, H:i') }} · {{ $order->paymentMethodLabel() }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="px-2.5 py-1 rounded-full font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $order->paymentStatusLabel() }}
                                        </span>
                                        <span class="px-2.5 py-1 rounded-full font-bold bg-gray-100 text-gray-700">
                                            {{ $order->orderStatusLabel() }}
                                        </span>
                                        <span class="font-extrabold text-gray-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
