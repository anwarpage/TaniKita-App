@extends('layouts.app')

@section('title', 'TaniExpress — Layanan Pengiriman Cold-Chain · TaniKita')

@section('content')
    @php
        $simConfig = [
            'optimizeUrl' => route('delivery.optimize'),
            'storeId' => $initialStore?->id ?? 0,
            'deliveryService' => 'instant',
            'distanceKm' => 4.0,
            'weather' => 'clear',
            'hourWita' => 10,
            'subtotal' => 85000,
            'initial' => $initialQuote,
        ];
    @endphp

    <div
        class="bg-[#F6F7F5] min-h-[82vh]"
        x-data="{
            cfg: @js($simConfig),
            storeId: {{ (int) ($initialStore?->id ?? 0) }},
            deliveryService: 'instant',
            distanceKm: 4,
            weather: 'clear',
            hourWita: 10,
            subtotal: 85000,
            loading: false,
            source: @js($initialQuote['source'] ?? 'fallback'),
            context: @js($initialQuote['context'] ?? []),
            couriers: @js($initialQuote['couriers'] ?? []),

            async simulate() {
                this.loading = true;
                try {
                    const res = await fetch(this.cfg.optimizeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                        },
                        body: JSON.stringify({
                            store_id: this.storeId,
                            checkout_mode: 'simulator',
                            delivery_service: this.deliveryService,
                            distance_km: Number(this.distanceKm),
                            weather_override: this.weather,
                            hour_override: Number(this.hourWita),
                            subtotal: Number(this.subtotal),
                        }),
                    });
                    const data = await res.json();
                    if (data.ok) {
                        this.source = data.source;
                        this.context = data.context || {};
                        this.couriers = data.couriers || [];
                    }
                } finally {
                    this.loading = false;
                }
            },

            rupiah(n) {
                return window.formatRupiah(n);
            }
        }"
    >
        {{-- Clean Service Header --}}
        <section class="bg-white border-b border-[#171A18]/8">
            <div class="tk-wrap py-8 sm:py-10">
                <div class="max-w-2xl space-y-2.5">
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-[#1B6B42]">
                        <x-lucide-truck class="w-4 h-4" />
                        <span>Layanan Logistik TaniKita</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.025em] text-[#171A18]">TaniExpress Cold-Chain Delivery</h1>
                    <p class="text-sm text-[#58605B] leading-relaxed">
                        Pengiriman berpendingin 4°C langsung dari gerai TaniKita terdekat dengan estimasi waktu tiba dan ongkir yang dihitung sesuai jarak, cuaca, serta kepadatan jalan.
                    </p>
                </div>

                <div class="mt-7 pt-6 border-t border-[#171A18]/8 grid md:grid-cols-3 gap-6">
                    <div>
                        <div class="text-xs font-bold text-[#1B6B42]">Instan Cold-Chain</div>
                        <div class="text-base font-extrabold text-[#171A18] mt-1">Tiba 45–90 Menit</div>
                        <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Kurir motor boks termal untuk sayur segar, daging dingin, dan buah dari gerai terdekat.</p>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-[#1B6B42]">Terjadwal Same-Day</div>
                        <div class="text-base font-extrabold text-[#171A18] mt-1">Gratis Ongkir Min. Rp 100rb</div>
                        <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Pengiriman terjadwal pada slot Pagi, Siang, dan Sore WITA di seluruh Banjarbakula.</p>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-[#1B6B42]">Armada B2B Subuh</div>
                        <div class="text-base font-extrabold text-[#171A18] mt-1">Tiba 05.30–07.30 WITA</div>
                        <p class="text-xs text-[#58605B] mt-1 leading-relaxed">Mobil berpendingin khusus pasokan dapur kafe, restoran, dan katering sebelum jam buka.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Live Shipping Cost Simulator --}}
        <section id="simulator-ml" class="py-8 sm:py-10">
            <div class="tk-wrap">
                <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold text-[#171A18]">Simulator Ongkir &amp; Estimasi Tiba (TaniExpress vs 3PL)</h2>
                            <p class="text-xs text-[#58605B] mt-0.5">Ubah jarak, cuaca, dan jam kirim untuk membandingkan estimasi tarif dan waktu tiba.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span x-show="loading" x-cloak class="text-xs font-bold text-[#1B6B42]">Menghitung ulang...</span>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border"
                                :class="source === 'ml-service' ? 'bg-[#EFF8F3] border-[#1B6B42]/20 text-[#135031]' : 'bg-[#F6F7F5] border-[#171A18]/10 text-[#58605B]'"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="source === 'ml-service' ? 'bg-[#1B6B42]' : 'bg-[#58605B]'"></span>
                                <span x-text="source === 'ml-service' ? 'Model ETA GBDT Aktif' : 'Mode Kalkulasi Standar'"></span>
                            </span>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 grid lg:grid-cols-12 gap-6 items-start">
                        {{-- Controls --}}
                        <div class="lg:col-span-4 space-y-4 text-xs">
                            <div>
                                <label class="block font-bold text-[#171A18] mb-1.5">Gerai Pengirim</label>
                                <select x-model.number="storeId" @change="simulate()" class="w-full h-10 rounded-xl border border-[#171A18]/15 px-3 bg-[#FAFAFA] outline-none focus:border-[#1B6B42]">
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->region ?: $st->city }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="deliveryService = 'instant'; simulate()" :class="deliveryService === 'instant' ? 'bg-[#1B6B42] text-white border-[#1B6B42]' : 'bg-white text-[#171A18] border-[#171A18]/15'" class="h-9 rounded-xl border font-bold cursor-pointer">Instan</button>
                                <button type="button" @click="deliveryService = 'scheduled'; simulate()" :class="deliveryService === 'scheduled' ? 'bg-[#1B6B42] text-white border-[#1B6B42]' : 'bg-white text-[#171A18] border-[#171A18]/15'" class="h-9 rounded-xl border font-bold cursor-pointer">Terjadwal</button>
                            </div>

                            <div>
                                <div class="flex justify-between font-bold text-[#171A18] mb-1">
                                    <span>Jarak Pengiriman</span>
                                    <span class="text-[#1B6B42]" x-text="distanceKm + ' km'"></span>
                                </div>
                                <input type="range" min="0.5" max="40" step="0.5" x-model.number="distanceKm" @change="simulate()" class="w-full accent-[#1B6B42]">
                                <div class="flex justify-between text-[11px] text-[#58605B] mt-0.5">
                                    <span>0,5 km</span>
                                    <span>20 km</span>
                                    <span>40 km</span>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1.5">Kondisi Cuaca</label>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach(['clear' => 'Cerah', 'cloudy' => 'Berawan', 'light_rain' => 'Hujan Ringan', 'heavy_rain' => 'Hujan Deras'] as $val => $lbl)
                                        <button type="button" @click="weather = '{{ $val }}'; simulate()" :class="weather === '{{ $val }}' ? 'bg-[#171A18] text-white border-[#171A18]' : 'bg-[#F6F7F5] text-[#171A18] border-transparent'" class="h-8 rounded-lg border font-semibold cursor-pointer">{{ $lbl }}</button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-[#171A18] mb-1.5">Jam Pengiriman (WITA)</label>
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button type="button" @click="hourWita = 10; simulate()" :class="hourWita === 10 ? 'bg-[#171A18] text-white' : 'bg-[#F6F7F5] text-[#171A18]'" class="h-8 rounded-lg font-semibold cursor-pointer">10:00</button>
                                    <button type="button" @click="hourWita = 12; simulate()" :class="hourWita === 12 ? 'bg-[#171A18] text-white' : 'bg-[#F6F7F5] text-[#171A18]'" class="h-8 rounded-lg font-semibold cursor-pointer">12:00</button>
                                    <button type="button" @click="hourWita = 17; simulate()" :class="hourWita === 17 ? 'bg-[#171A18] text-white' : 'bg-[#F6F7F5] text-[#171A18]'" class="h-8 rounded-lg font-semibold cursor-pointer">17:00</button>
                                </div>
                            </div>
                        </div>

                        {{-- Results --}}
                        <div class="lg:col-span-8 space-y-3">
                            <div class="flex flex-wrap items-center gap-3 text-xs bg-[#F6F7F5] rounded-xl px-4 py-2.5 text-[#58605B]">
                                <span>Cuaca: <strong class="text-[#171A18]" x-text="context.weather_label || 'Cerah'"></strong></span>
                                <span>·</span>
                                <span>Lalu lintas: <strong class="text-[#171A18]" x-text="context.traffic_label || 'Lancar'"></strong></span>
                                <span>·</span>
                                <span>Jarak: <strong class="text-[#171A18]" x-text="(context.distance_km || distanceKm) + ' km'"></strong></span>
                                <template x-if="context.eta_p50_minutes && context.eta_p90_minutes">
                                    <span>· Estimasi P50–P90: <strong class="text-[#171A18]" x-text="context.eta_p50_minutes + '–' + context.eta_p90_minutes + ' mnt'"></strong></span>
                                </template>
                            </div>

                            <div class="divide-y divide-[#171A18]/8 border border-[#171A18]/10 rounded-xl overflow-hidden">
                                <template x-for="c in couriers" :key="c.provider">
                                    <div class="p-4 flex flex-wrap items-center justify-between gap-3" :class="c.serviceable === false ? 'bg-[#F9FAF9] opacity-70' : (c.is_own_fleet ? 'bg-[#EFF8F3]/50' : 'bg-white')">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-extrabold text-[#171A18]" x-text="c.service_name"></span>
                                                <span x-show="c.recommended" class="px-2 py-0.5 rounded bg-[#1B6B42] text-white text-[10px] font-bold">Terbaik</span>
                                                <span x-show="c.cold_chain" class="px-2 py-0.5 rounded bg-sky-100 text-sky-900 text-[10px] font-bold">Cold-Chain</span>
                                                <span x-show="c.serviceable === false" class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold" x-text="'Maks. ' + c.max_radius_km + ' km'"></span>
                                            </div>
                                            <p class="text-xs mt-0.5" :class="c.serviceable === false ? 'text-rose-700 font-semibold' : 'text-[#58605B]'" x-text="c.reason"></p>
                                            <p x-show="c.fee_breakdown && c.fee_breakdown.summary" class="text-[11px] text-[#58605B]/85 mt-0.5" x-text="c.fee_breakdown?.summary"></p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-sm font-extrabold tabular-nums" :class="c.serviceable === false ? 'text-rose-700' : (c.is_free ? 'text-[#1B6B42]' : 'text-[#171A18]')" x-text="c.is_free ? 'Gratis' : rupiah(c.optimized_fee)"></div>
                                            <div class="text-xs text-[#58605B]" x-text="'ETA ' + c.eta_label"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <p class="text-[11px] text-[#58605B] leading-relaxed">
                                Catatan: Tarif GoSend, GrabExpress, Paxel, dan Lalamove pada simulator ini merupakan simulasi perbandingan estimasi dan tidak berafiliasi langsung dengan penyedia terkait.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
