@extends('layouts.app')

@section('title', 'Kotak Panen Mingguan — TaniKita')

@section('content')
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12" x-data="{ selectedPlan: 'keluarga' }">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold mb-2">LANGGANAN MINGGUAN TANIKITA</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900">Kotak Panen TaniKita</h1>
            <p class="text-sm sm:text-base text-gray-600 mt-2">
                Hemat waktu belanja ke pasar. Terima paket sayur segar, buah Grade A, dan kebutuhan dapur rutin setiap minggu langsung dari <strong>{{ $activeStore?->name }}</strong>.
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-6 mb-10">
            @foreach($plans as $plan)
                <div
                    @click="selectedPlan = '{{ $plan['slug'] }}'"
                    class="rounded-3xl bg-white p-6 border-2 transition cursor-pointer flex flex-col"
                    :class="selectedPlan === '{{ $plan['slug'] }}' ? 'border-emerald-600 shadow-md ring-2 ring-emerald-500/20' : 'border-gray-100 hover:border-emerald-300'"
                >
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 text-xs font-extrabold">{{ $plan['badge'] }}</span>
                    </div>
                    <h2 class="text-xl font-extrabold text-gray-900">{{ $plan['name'] }}</h2>
                    <p class="text-xs text-gray-500 mt-1">{{ $plan['subtitle'] }}</p>
                    <div class="my-5">
                        <span class="text-3xl font-extrabold text-emerald-700">Rp {{ number_format($plan['price'], 0, ',', '.') }}</span>
                        <span class="text-xs text-gray-500">/ minggu</span>
                    </div>
                    <ul class="space-y-2 text-sm text-gray-700 flex-1">
                        @foreach($plan['items'] as $li)
                            <li class="flex items-start gap-2">
                                <span class="text-emerald-600 font-bold">✓</span>
                                <span>{{ $li }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <button type="button" class="mt-6 w-full py-2.5 rounded-xl font-bold text-sm transition cursor-pointer" :class="selectedPlan === '{{ $plan['slug'] }}' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700'">
                        <span x-text="selectedPlan === '{{ $plan['slug'] }}' ? 'Paket Dipilih ✓' : 'Pilih Paket Ini'"></span>
                    </button>
                </div>
            @endforeach
        </div>

        <div class="max-w-2xl mx-auto bg-white rounded-3xl border border-gray-100 shadow-xs p-6 sm:p-8">
            <h2 class="text-xl font-extrabold text-gray-900 mb-4">Daftar Langganan Kotak Panen</h2>
            <form action="{{ route('subscriptions.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="plan_slug" x-model="selectedPlan">

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name) }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">No. WhatsApp</label>
                        <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()?->phone) }}" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jadwal Kirim Rutin</label>
                    <select name="delivery_day" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                        <option value="Senin & Kamis Pagi">Senin &amp; Kamis Pagi (08:00 WITA)</option>
                        <option value="Selasa & Jumat Pagi">Selasa &amp; Jumat Pagi (08:00 WITA)</option>
                        <option value="Sabtu Pagi">Setiap Sabtu Pagi (08:00 WITA)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Pengiriman</label>
                    <textarea name="shipping_address" rows="3" required class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">{{ old('shipping_address', auth()->user()?->address) }}</textarea>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow-xs transition cursor-pointer">
                    Aktifkan Langganan Kotak Panen
                </button>
            </form>
        </div>
    </section>
@endsection
