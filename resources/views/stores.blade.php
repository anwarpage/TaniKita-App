@extends('layouts.app')

@section('title', 'Lokasi Gerai & Peta Jangkauan Banjarbakula — TaniKita')

@push('head')
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <style>
        .leaflet-container {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            z-index: 10;
        }
        .tk-pin-wrap {
            position: relative;
            width: 38px;
            height: 46px;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
            filter: drop-shadow(0 6px 10px rgba(19, 80, 49, 0.34));
        }
        .tk-pin-wrap.is-active {
            transform: scale(1.22) translateY(-3px);
            filter: drop-shadow(0 10px 16px rgba(212, 82, 24, 0.45));
            z-index: 900 !important;
        }
        .tk-pin-pulse {
            position: absolute;
            top: 2px;
            left: 50%;
            width: 34px;
            height: 34px;
            margin-left: -17px;
            border-radius: 9999px;
            background: rgba(212, 82, 24, 0.28);
            animation: tkPinPulse 1.8s ease-out infinite;
        }
        @keyframes tkPinPulse {
            0% { transform: scale(0.95); opacity: 0.85; }
            100% { transform: scale(1.75); opacity: 0; }
        }
    </style>
@endpush

@section('content')
    @php
        $storesPayload = $stores->map(fn ($st) => [
            'id' => $st->id,
            'name' => $st->name,
            'slug' => $st->slug,
            'city' => $st->city,
            'region' => $st->region ?: $st->city,
            'address' => $st->address,
            'phone' => $st->phone,
            'opening_hours' => $st->opening_hours,
            'latitude' => (float) ($st->latitude ?? -3.3194),
            'longitude' => (float) ($st->longitude ?? 114.5908),
            'coverage_radius_km' => (int) ($st->coverage_radius_km ?? 15),
            'is_hub' => (bool) $st->is_hub,
            'delivery_fee' => (int) $st->delivery_fee,
            'free_delivery_min' => (int) $st->free_delivery_min,
            'is_current' => $activeStore && $activeStore->id === $st->id,
            'zones' => $st->activeDeliveryZones->map(fn ($z) => [
                'name' => $z->name,
                'distance' => $z->distanceLabel(),
                'coverage' => $z->coverage_areas,
                'fee' => (int) $z->delivery_fee,
                'eta' => (int) $z->estimated_minutes,
            ])->values()->all(),
        ])->values()->all();

        $locatorConfig = [
            'stores' => $storesPayload,
            'regions' => $regions->values()->all(),
            'activeStoreId' => $activeStore?->id ?? ($stores->first()?->id ?? 0),
            'switchUrl' => route('store.switch'),
        ];
    @endphp

    <script>
        window.tanikitaStoreLocator = function () {
            const cfg = @json($locatorConfig);

            return {
                stores: cfg.stores || [],
                regions: cfg.regions || [],
                activeStoreId: Number(cfg.activeStoreId || 0),
                selectedId: Number(cfg.activeStoreId || (cfg.stores?.[0]?.id ?? 0)),
                regionFilter: 'all',
                search: '',
                userCoords: null,
                locating: false,
                locationNotice: '',
                map: null,
                markers: {},
                radiusCircle: null,
                userMarker: null,

                init() {
                    this.$nextTick(() => {
                        this.initMap();
                    });
                },

                get filteredStores() {
                    const q = this.search.trim().toLowerCase();
                    let list = this.stores.filter((s) => {
                        const matchRegion = this.regionFilter === 'all' || s.region === this.regionFilter;
                        const matchQuery = !q ||
                            s.name.toLowerCase().includes(q) ||
                            s.region.toLowerCase().includes(q) ||
                            s.city.toLowerCase().includes(q) ||
                            s.address.toLowerCase().includes(q) ||
                            s.zones.some((z) => (z.coverage || '').toLowerCase().includes(q));
                        return matchRegion && matchQuery;
                    });

                    if (this.userCoords) {
                        list = [...list].sort((a, b) => this.distanceKm(a) - this.distanceKm(b));
                    }
                    return list;
                },

                get selectedStore() {
                    return this.stores.find((s) => s.id === this.selectedId) || this.filteredStores[0] || this.stores[0] || null;
                },

                countByRegion(reg) {
                    return this.stores.filter((s) => s.region === reg).length;
                },

                rupiah(n) {
                    return window.formatRupiah(n);
                },

                distanceKm(store) {
                    if (!this.userCoords) {
                        return null;
                    }
                    const toRad = (deg) => (deg * Math.PI) / 180;
                    const R = 6371;
                    const dLat = toRad(store.latitude - this.userCoords.lat);
                    const dLng = toRad(store.longitude - this.userCoords.lng);
                    const a =
                        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(toRad(this.userCoords.lat)) *
                            Math.cos(toRad(store.latitude)) *
                            Math.sin(dLng / 2) *
                            Math.sin(dLng / 2);
                    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                },

                formatDistance(store) {
                    const d = this.distanceKm(store);
                    if (d === null) {
                        return '';
                    }
                    return d < 1 ? `${Math.round(d * 1000)} m` : `${d.toFixed(1)} km`;
                },

                initMap() {
                    if (typeof window.L === 'undefined' || !document.getElementById('banjarbakula-map')) {
                        return;
                    }

                    this.map = window.L.map('banjarbakula-map', {
                        center: [-3.40, 114.70],
                        zoom: 10,
                        scrollWheelZoom: true,
                    });

                    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors · TaniKita Banjarbakula',
                        maxZoom: 18,
                    }).addTo(this.map);

                    this.stores.forEach((store) => {
                        const marker = window.L.marker([store.latitude, store.longitude], {
                            icon: this.createPinIcon(store, store.id === this.selectedId),
                        }).addTo(this.map);

                        marker.bindPopup(this.popupHtml(store), { maxWidth: 280 });
                        marker.on('click', () => {
                            this.selectStore(store.id, false);
                        });

                        this.markers[store.id] = marker;
                    });

                    if (this.selectedStore) {
                        this.drawCoverageCircle(this.selectedStore);
                    }
                    this.fitAllStores();
                },

                createPinIcon(store, isActive) {
                    const fill = isActive ? '#D45218' : (store.is_hub ? '#103E26' : '#1B6B42');
                    const stroke = '#FFFFFF';
                    const pulseHtml = isActive ? '<span class="tk-pin-pulse"></span>' : '';

                    // Crisp Lucide-style inner icon: Warehouse for Hub, Storefront for Branch (zero "TK" text)
                    const innerGlyph = store.is_hub
                        ? `<g transform="translate(11, 9.5)" stroke="#FFFFFF" stroke-width="1.9" fill="none" stroke-linecap="round" stroke-linejoin="round">
                               <path d="M16 14V6l-8-4-8 4v8"/>
                               <path d="M4 14V9h8v5"/>
                               <path d="M4 11.5h8"/>
                           </g>`
                        : `<g transform="translate(11.5, 9.5)" stroke="#FFFFFF" stroke-width="1.9" fill="none" stroke-linecap="round" stroke-linejoin="round">
                               <path d="M1.5 5.5L3 1.5h9l1.5 4"/>
                               <path d="M1.5 5.5a2 2 0 004 0 2 2 0 004 0 2 2 0 004 0"/>
                               <path d="M3 7.5v6h9v-6"/>
                               <path d="M6.2 13.5V10h2.6v3.5"/>
                           </g>`;

                    const hubCrown = store.is_hub
                        ? `<circle cx="31" cy="7" r="5.5" fill="#F59E0B" stroke="#FFFFFF" stroke-width="1.5"/>
                           <path d="M31 4.4l.75 1.55 1.7.25-1.22 1.2.28 1.7-1.51-.8-1.51.8.28-1.7-1.22-1.2 1.7-.25z" fill="#171A18"/>`
                        : '';

                    const pinSvg = `
                        <div class="tk-pin-wrap ${isActive ? 'is-active' : ''}">
                            ${pulseHtml}
                            <svg width="38" height="46" viewBox="0 0 38 46" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:relative;z-index:2;">
                                <path d="M19 2C10.163 2 3 9.163 3 18c0 10.65 13.14 23.62 15.18 25.56a1.18 1.18 0 001.64 0C21.86 41.62 35 28.65 35 18 35 9.163 27.837 2 19 2z" fill="${fill}" stroke="${stroke}" stroke-width="2.4"/>
                                ${innerGlyph}
                                ${hubCrown}
                            </svg>
                        </div>
                    `;

                    return window.L.divIcon({
                        className: '',
                        html: pinSvg,
                        iconSize: [38, 46],
                        iconAnchor: [19, 44],
                        popupAnchor: [0, -42],
                    });
                },

                popupHtml(store) {
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                    const hubTag = store.is_hub ? ' · HUB UTAMA' : '';
                    const lat = Number(store.latitude) || 0;
                    const lng = Number(store.longitude) || 0;
                    return `
                        <div style="font-family: 'Plus Jakarta Sans', sans-serif; min-width: 225px;">
                            <div style="font-size: 10px; font-weight: 800; color: #1B6B42; text-transform: uppercase;">${esc(store.region)}${hubTag}</div>
                            <div style="font-size: 14px; font-weight: 800; color: #171A18; margin-top: 2px;">${esc(store.name)}</div>
                            <div style="font-size: 11px; color: #58605B; margin-top: 4px; line-height: 1.45;">${esc(store.address)}</div>
                            <div style="font-size: 11px; font-weight: 700; color: #171A18; margin-top: 6px;">${esc(store.opening_hours)} · Radius ${Number(store.coverage_radius_km) || 0} km</div>
                            <div style="margin-top: 8px; display: flex; gap: 8px; align-items: center;">
                                <a href="https://www.openstreetmap.org/directions?to=${lat},${lng}" target="_blank" rel="noopener" style="font-size: 11px; font-weight: 800; color: #1B6B42; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    <span>Buka Rute OpenStreetMap</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </a>
                            </div>
                        </div>
                    `;
                },

                drawCoverageCircle(store) {
                    if (!this.map || !store) return;
                    if (this.radiusCircle) {
                        this.map.removeLayer(this.radiusCircle);
                    }
                    this.radiusCircle = window.L.circle([store.latitude, store.longitude], {
                        radius: (store.coverage_radius_km || 15) * 1000,
                        color: '#1B6B42',
                        weight: 1.5,
                        fillColor: '#1B6B42',
                        fillOpacity: 0.1,
                    }).addTo(this.map);
                },

                selectStore(storeId, fly = true) {
                    this.selectedId = Number(storeId);
                    const store = this.stores.find((s) => s.id === this.selectedId);
                    if (!store || !this.map) return;

                    this.stores.forEach((s) => {
                        if (this.markers[s.id]) {
                            this.markers[s.id].setIcon(this.createPinIcon(s, s.id === this.selectedId));
                        }
                    });

                    this.drawCoverageCircle(store);

                    if (fly) {
                        this.map.flyTo([store.latitude, store.longitude], 13, { duration: 0.65 });
                    }
                    if (this.markers[store.id]) {
                        this.markers[store.id].openPopup();
                    }
                },

                filterByRegion(region) {
                    this.regionFilter = region;
                    if (!this.map) return;
                    const visible = this.filteredStores;
                    if (visible.length === 1) {
                        this.selectStore(visible[0].id, true);
                    } else if (visible.length > 1) {
                        const bounds = window.L.latLngBounds(visible.map((s) => [s.latitude, s.longitude]));
                        this.map.fitBounds(bounds.pad(0.22));
                        if (!visible.some((s) => s.id === this.selectedId)) {
                            this.selectedId = visible[0].id;
                            this.stores.forEach((s) => {
                                if (this.markers[s.id]) {
                                    this.markers[s.id].setIcon(this.createPinIcon(s, s.id === this.selectedId));
                                }
                            });
                            this.drawCoverageCircle(visible[0]);
                        }
                    }
                },

                fitAllStores() {
                    if (!this.map || !this.stores.length) return;
                    const bounds = window.L.latLngBounds(this.stores.map((s) => [s.latitude, s.longitude]));
                    this.map.fitBounds(bounds.pad(0.14));
                },

                locateNearest() {
                    if (!navigator.geolocation) {
                        this.locationNotice = 'Browser Anda tidak mendukung deteksi lokasi GPS.';
                        return;
                    }
                    this.locating = true;
                    this.locationNotice = 'Mendeteksi lokasi Anda di Banjarbakula...';

                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.locating = false;
                            this.userCoords = {
                                lat: pos.coords.latitude,
                                lng: pos.coords.longitude,
                            };

                            if (this.map) {
                                if (this.userMarker) {
                                    this.map.removeLayer(this.userMarker);
                                }
                                this.userMarker = window.L.circleMarker([this.userCoords.lat, this.userCoords.lng], {
                                    radius: 8,
                                    color: '#ffffff',
                                    weight: 3,
                                    fillColor: '#2563EB',
                                    fillOpacity: 1,
                                }).addTo(this.map).bindPopup('Lokasi Anda Saat Ini');
                            }

                            this.regionFilter = 'all';
                            const nearest = this.filteredStores[0];
                            if (nearest) {
                                this.locationNotice = `Gerai terdekat dari Anda: ${nearest.name} (${this.formatDistance(nearest)})`;
                                this.selectStore(nearest.id, true);
                            }
                        },
                        () => {
                            this.locating = false;
                            this.locationNotice = 'Izin lokasi ditolak. Pilih wilayah Banjarbakula secara manual di bawah.';
                        },
                        { enableHighAccuracy: true, timeout: 8000 }
                    );
                },
            };
        };
    </script>

    <section class="bg-[#F4F6F5] min-h-[85vh] py-6 sm:py-9" x-data="tanikitaStoreLocator()">
        <div class="tk-wrap space-y-5">
            {{-- Enterprise Banjarbakula Network Banner --}}
            <div class="rounded-3xl bg-[#135031] text-white p-6 sm:p-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-emerald-100 text-[11px] font-extrabold tracking-wide uppercase">
                        <x-lucide-map-pinned class="w-3.5 h-3.5" />
                        <span>Jaringan Omnichannel · Metropolitan Banjarbakula</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-3 leading-tight">
                        Lokasi Gerai &amp; Peta Jangkauan TaniKita Kalimantan Selatan
                    </h1>
                    <p class="text-xs sm:text-sm text-emerald-100/90 mt-2 leading-relaxed">
                        Tersebar merata di seluruh <strong>5 wilayah Banjarbakula</strong>: Kota Banjarmasin, Kota Banjarbaru, Kab. Banjar, Kab. Barito Kuala, dan Kab. Tanah Laut untuk layanan Instan 60–90 menit, Reguler WITA, Click &amp; Collect Rp 0, hingga pasokan subuh B2B.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 shrink-0">
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3 text-center">
                        <div class="text-xl sm:text-2xl font-extrabold">{{ $stores->count() }}</div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 mt-0.5">Gerai Aktif</div>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3 text-center">
                        <div class="text-xl sm:text-2xl font-extrabold">{{ $regions->count() }}</div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 mt-0.5">Kota / Kab.</div>
                    </div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3 text-center">
                        <div class="text-xl sm:text-2xl font-extrabold">4°C</div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 mt-0.5">Cold Chain</div>
                    </div>
                </div>
            </div>

            {{-- Filter & GPS Toolbar --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 lg:pb-0">
                    <button
                        type="button"
                        @click="filterByRegion('all')"
                        :class="regionFilter === 'all' ? 'bg-[#171A18] text-white' : 'bg-[#F4F6F5] text-[#171A18] hover:bg-[#EFF8F3]'"
                        class="px-3.5 h-9 rounded-xl text-xs font-extrabold transition cursor-pointer shrink-0"
                    >
                        Semua ({{ $stores->count() }})
                    </button>
                    <template x-for="reg in regions" :key="reg">
                        <button
                            type="button"
                            @click="filterByRegion(reg)"
                            :class="regionFilter === reg ? 'bg-[#1B6B42] text-white' : 'bg-[#F4F6F5] text-[#171A18] hover:bg-[#EFF8F3]'"
                            class="px-3.5 h-9 rounded-xl text-xs font-bold transition cursor-pointer shrink-0"
                            x-text="reg + ' (' + countByRegion(reg) + ')'"
                        ></button>
                    </template>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    <div class="relative w-full sm:w-52">
                        <x-lucide-search class="w-3.5 h-3.5 text-[#58605B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            type="search"
                            x-model="search"
                            placeholder="Cari gerai / kecamatan..."
                            class="h-9 w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white pl-8 pr-3 text-xs outline-none focus:border-[#1B6B42]"
                        >
                    </div>
                    <button
                        type="button"
                        @click="locateNearest()"
                        :disabled="locating"
                        class="h-9 px-3.5 rounded-xl bg-[#EFF8F3] hover:bg-[#1B6B42] text-[#135031] hover:text-white border border-[#1B6B42]/25 text-xs font-extrabold transition cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    >
                        <x-lucide-locate-fixed class="w-3.5 h-3.5" />
                        <span x-text="locating ? 'Mencari...' : 'Gerai Terdekat'"></span>
                    </button>
                    <button
                        type="button"
                        @click="fitAllStores()"
                        class="h-9 px-3 rounded-xl border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                    >
                        <x-lucide-rotate-ccw class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            <div x-show="locationNotice" x-cloak class="rounded-xl bg-[#EFF8F3] border border-[#1B6B42]/25 px-4 py-2.5 text-xs font-bold text-[#135031] flex items-center gap-2">
                <x-lucide-navigation class="w-4 h-4 text-[#1B6B42] shrink-0" />
                <span x-text="locationNotice"></span>
            </div>

            {{-- Enterprise Split Pane: Directory Left + OpenStreetMap Right --}}
            <div class="grid lg:grid-cols-12 gap-5 items-start">
                {{-- Left Directory List --}}
                <div class="lg:col-span-5 space-y-3 lg:max-h-[640px] lg:overflow-y-auto lg:pr-1">
                    <template x-for="st in filteredStores" :key="st.id">
                        <div
                            @click="selectStore(st.id, true)"
                            class="bg-white rounded-2xl border-2 p-4 transition cursor-pointer space-y-3"
                            :class="selectedId === st.id ? 'border-[#1B6B42] shadow-md ring-2 ring-[#1B6B42]/12' : 'border-[#171A18]/10 hover:border-[#1B6B42]/40'"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-[#F4F6F5] text-[#58605B] text-[10px] font-extrabold uppercase" x-text="st.region"></span>
                                        <span x-show="st.is_hub" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#171A18] text-emerald-300 text-[10px] font-extrabold uppercase">
                                            <x-lucide-warehouse class="w-3 h-3" />
                                            <span>Hub Utama</span>
                                        </span>
                                        <span x-show="st.is_current" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#EFF8F3] text-[#1B6B42] text-[10px] font-extrabold">
                                            <x-lucide-check class="w-3 h-3" />
                                            <span>Gerai Aktif</span>
                                        </span>
                                    </div>
                                    <h2 class="text-sm sm:text-base font-extrabold text-[#171A18] mt-1.5" x-text="st.name"></h2>
                                </div>
                                <span x-show="formatDistance(st)" class="px-2 py-1 rounded-lg bg-blue-50 text-blue-800 text-[11px] font-extrabold shrink-0" x-text="formatDistance(st)"></span>
                            </div>

                            <p class="text-xs text-[#58605B] leading-relaxed" x-text="st.address"></p>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] font-semibold text-[#171A18]">
                                <span class="inline-flex items-center gap-1 text-[#58605B]">
                                    <x-lucide-clock class="w-3.5 h-3.5 text-[#1B6B42]" />
                                    <span class="text-[#171A18]" x-text="st.opening_hours"></span>
                                </span>
                                <span class="inline-flex items-center gap-1 text-[#58605B]">
                                    <x-lucide-phone class="w-3.5 h-3.5 text-[#1B6B42]" />
                                    <span class="text-[#171A18]" x-text="st.phone"></span>
                                </span>
                                <span class="text-[#1B6B42]">Gratis ongkir min. <strong x-text="rupiah(st.free_delivery_min)"></strong></span>
                            </div>

                            {{-- Delivery Zones Preview --}}
                            <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-[#171A18]/8">
                                <template x-for="z in st.zones" :key="z.name">
                                    <div class="rounded-lg bg-[#F8FAF8] border border-[#171A18]/8 px-2 py-1.5">
                                        <div class="text-[10px] font-extrabold text-[#135031]" x-text="z.distance"></div>
                                        <div class="text-[11px] font-bold text-[#171A18] tabular-nums" x-text="rupiah(z.fee)"></div>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <a
                                    :href="`https://www.openstreetmap.org/directions?to=${st.latitude},${st.longitude}`"
                                    target="_blank"
                                    rel="noopener"
                                    @click.stop
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#58605B] hover:text-[#1B6B42]"
                                >
                                    <span>Buka Rute Peta</span>
                                    <x-lucide-external-link class="w-3.5 h-3.5" />
                                </a>

                                <form action="{{ route('store.switch') }}" method="POST" @click.stop>
                                    @csrf
                                    <input type="hidden" name="store_id" :value="st.id">
                                    <button
                                        type="submit"
                                        :disabled="st.is_current"
                                        :class="st.is_current ? 'bg-[#EFF8F3] text-[#135031] cursor-default' : 'bg-[#1B6B42] hover:bg-[#135031] text-white cursor-pointer'"
                                        class="px-3.5 h-8 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1"
                                    >
                                        <x-lucide-check x-show="st.is_current" x-cloak class="w-3.5 h-3.5" />
                                        <span x-text="st.is_current ? 'Sedang Dipilih' : 'Pilih Gerai Ini'"></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </template>

                    <div x-show="filteredStores.length === 0" x-cloak class="bg-white rounded-2xl border border-[#171A18]/10 p-8 text-center text-xs text-[#58605B]">
                        Tidak ada gerai yang cocok dengan pencarian Anda.
                    </div>
                </div>

                {{-- Right Interactive OpenStreetMap Canvas --}}
                <div class="lg:col-span-7 space-y-3 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-[#171A18]/10 overflow-hidden shadow-xs">
                        <div class="px-4 py-3 border-b border-[#171A18]/8 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="inline-flex items-center gap-1.5 font-extrabold text-[#171A18]">
                                <x-lucide-map class="w-4 h-4 text-[#1B6B42]" />
                                <span>Peta Interaktif OpenStreetMap — Banjarbakula</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-[11px] text-[#58605B] font-semibold">
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#103E26] ring-2 ring-amber-400"></span> Hub Utama</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#1B6B42]"></span> Gerai Cabang</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#D45218]"></span> Dipilih</span>
                            </div>
                        </div>
                        <div id="banjarbakula-map" class="w-full h-[420px] sm:h-[520px] bg-[#EAF0EC]"></div>
                    </div>

                    {{-- Selected Store Detail Strip --}}
                    <template x-if="selectedStore">
                        <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#1B6B42]" x-text="selectedStore.region + ' · Radius Layanan ' + selectedStore.coverage_radius_km + ' km'"></div>
                                <div class="font-extrabold text-sm text-[#171A18] mt-0.5" x-text="selectedStore.name"></div>
                                <div class="text-[#58605B] mt-0.5">
                                    Layanan: <strong>Instan 60–90 mnt</strong> · <strong>Terjadwal WITA</strong> · <strong>Click &amp; Collect Rp 0</strong> · <strong>B2B Subuh 05:30</strong>
                                </div>
                            </div>
                            <a href="{{ route('catalog') }}" class="px-4 h-9 inline-flex items-center gap-1.5 rounded-xl bg-[#171A18] hover:bg-black text-white font-extrabold transition">
                                <span>Belanja di Gerai Ini</span>
                                <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
@endpush
