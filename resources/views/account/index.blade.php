@extends('layouts.app')

@section('title', 'Pengaturan Akun — TaniKita')

@section('content')
    <section class="bg-[#F6F7F5] min-h-[78vh] py-6 sm:py-9">
        <div class="tk-wrap">
            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18]">Akun Saya</h1>
                <p class="text-xs sm:text-sm text-[#58605B] mt-0.5">Kelola profil, alamat pengiriman, keamanan akun, dan pesanan Anda.</p>
            </div>

            <div class="grid lg:grid-cols-12 gap-6 items-start">
                {{-- Sidebar --}}
                <aside class="lg:col-span-3 space-y-3 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-full bg-[#171A18] text-white text-sm font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-[#171A18] text-sm truncate">{{ $user->name }}</div>
                                <div class="text-xs text-[#58605B] truncate">{{ $user->email }}</div>
                            </div>
                        </div>
                    </div>

                    <nav class="bg-white rounded-2xl border border-[#171A18]/10 p-2 space-y-0.5 text-[13px] font-semibold">
                        <a href="{{ route('account.index') }}" class="block px-3.5 py-2.5 rounded-xl bg-[#EFF8F3] text-[#135031] font-bold">
                            Profil &amp; Alamat
                        </a>
                        <a href="{{ route('orders.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#171A18] hover:bg-[#F6F7F5]">
                            <span>Pesanan Saya</span>
                            <span class="text-xs font-bold text-[#58605B]">{{ $summary['total_orders'] }}</span>
                        </a>
                        <a href="{{ route('orders.index', ['tab' => 'unpaid']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#171A18] hover:bg-[#F6F7F5]">
                            <span>Menunggu Pembayaran</span>
                            @if($summary['unpaid_orders'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">{{ $summary['unpaid_orders'] }}</span>
                            @endif
                        </a>
                        <a href="{{ route('orders.index', ['tab' => 'shipping']) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#171A18] hover:bg-[#F6F7F5]">
                            <span>Dalam Pengantaran</span>
                            @if($summary['in_progress_orders'] > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">{{ $summary['in_progress_orders'] }}</span>
                            @endif
                        </a>
                        <a href="{{ route('account.subscriptions') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#171A18] hover:bg-[#F6F7F5]">
                            <span>Langganan TaniBox</span>
                            <span class="text-xs font-bold text-[#58605B]">{{ $summary['active_subscriptions'] }}</span>
                        </a>
                        <a href="{{ route('b2b.portal') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#171A18] hover:bg-[#F6F7F5]">
                            <span>Portal TaniB2B</span>
                            <span class="text-[11px] font-bold text-[#1B6B42]">Grosir</span>
                        </a>
                        @if($user->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[#1B6B42] hover:bg-[#EFF8F3] font-bold">
                                <span>Dashboard Admin OMS</span>
                                <x-lucide-arrow-right class="w-4 h-4" />
                            </a>
                        @endif
                    </nav>
                </aside>

                {{-- Main Content --}}
                <div class="lg:col-span-9 space-y-5">
                    @if($errors->any())
                        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Quick Summary --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <a href="{{ route('orders.index', ['tab' => 'unpaid']) }}" class="bg-white rounded-2xl border border-[#171A18]/10 p-4 hover:border-[#1B6B42]/50 transition">
                            <div class="text-xs text-[#58605B] font-medium">Belum Dibayar</div>
                            <div class="text-2xl font-extrabold text-amber-600 mt-1 tabular-nums">{{ $summary['unpaid_orders'] }}</div>
                        </a>
                        <a href="{{ route('orders.index', ['tab' => 'shipping']) }}" class="bg-white rounded-2xl border border-[#171A18]/10 p-4 hover:border-[#1B6B42]/50 transition">
                            <div class="text-xs text-[#58605B] font-medium">Diproses / Diantar</div>
                            <div class="text-2xl font-extrabold text-blue-700 mt-1 tabular-nums">{{ $summary['in_progress_orders'] }}</div>
                        </a>
                        <a href="{{ route('orders.index', ['tab' => 'completed']) }}" class="bg-white rounded-2xl border border-[#171A18]/10 p-4 hover:border-[#1B6B42]/50 transition">
                            <div class="text-xs text-[#58605B] font-medium">Selesai</div>
                            <div class="text-2xl font-extrabold text-[#1B6B42] mt-1 tabular-nums">{{ $summary['completed_orders'] }}</div>
                        </a>
                        <a href="{{ route('account.subscriptions') }}" class="bg-white rounded-2xl border border-[#171A18]/10 p-4 hover:border-[#1B6B42]/50 transition">
                            <div class="text-xs text-[#58605B] font-medium">TaniBox Aktif</div>
                            <div class="text-2xl font-extrabold text-[#171A18] mt-1 tabular-nums">{{ $summary['active_subscriptions'] }}</div>
                        </a>
                    </div>

                    {{-- Profile Form --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6">
                        <h2 class="text-base font-extrabold text-[#171A18] mb-4">Profil &amp; Alamat Pengiriman</h2>
                        <form action="{{ route('account.profile.update') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1.5">Nama Lengkap</label>
                                    <input type="text" name="name" required value="{{ old('name', $user->name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1.5">No. WhatsApp / HP</label>
                                    <input type="text" name="phone" required value="{{ old('phone', $user->phone) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1.5">Email</label>
                                <input type="email" name="email" required value="{{ old('email', $user->email) }}" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1.5">Alamat Pengiriman Default</label>
                                <textarea name="address" rows="3" placeholder="Alamat lengkap untuk mempercepat checkout..." class="w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42]">{{ old('address', $user->address) }}</textarea>
                            </div>
                            <div>
                                <button type="submit" class="tk-btn px-5 h-10 rounded-xl bg-[#1B6B42] hover:bg-[#135031] text-white text-sm font-bold cursor-pointer">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Password Form --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6">
                        <h2 class="text-base font-extrabold text-[#171A18] mb-4">Ubah Kata Sandi</h2>
                        <form action="{{ route('account.password.update') }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-bold text-[#171A18] mb-1.5">Kata Sandi Saat Ini</label>
                                <input type="password" name="current_password" required class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1.5">Kata Sandi Baru</label>
                                    <input type="password" name="password" required minlength="6" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-[#171A18] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                                    <input type="password" name="password_confirmation" required minlength="6" class="w-full h-10 rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42]">
                                </div>
                            </div>
                            <div>
                                <button type="submit" class="tk-btn px-5 h-10 rounded-xl bg-[#171A18] hover:bg-black text-white text-sm font-bold cursor-pointer">
                                    Perbarui Kata Sandi
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Recent Orders --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 p-5 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base font-extrabold text-[#171A18]">Pesanan Terbaru</h2>
                            <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1B6B42] hover:underline">
                                <span>Lihat Semua</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </a>
                        </div>
                        @if($recentOrders->isEmpty())
                            <p class="text-sm text-[#58605B]">Belum ada transaksi pembelian.</p>
                        @else
                            <div class="divide-y divide-[#171A18]/8">
                                @foreach($recentOrders as $order)
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-[#FAFBF9] px-2 rounded-lg transition">
                                        <div>
                                            <div class="text-sm font-bold text-[#171A18]">{{ $order->order_number }}</div>
                                            <div class="text-xs text-[#58605B]">{{ $order->created_at->format('d M Y, H:i') }} · {{ $order->paymentMethodLabel() }}</div>
                                        </div>
                                        <div class="flex items-center gap-2 text-xs">
                                            <span class="px-2.5 py-1 rounded-full font-bold {{ $order->payment_status === 'paid' ? 'bg-[#EFF8F3] text-[#135031]' : 'bg-amber-100 text-amber-900' }}">
                                                {{ $order->paymentStatusLabel() }}
                                            </span>
                                            <span class="px-2.5 py-1 rounded-full font-bold bg-[#F6F7F5] text-[#58605B]">
                                                {{ $order->orderStatusLabel() }}
                                            </span>
                                            <span class="font-extrabold text-[#171A18] tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
