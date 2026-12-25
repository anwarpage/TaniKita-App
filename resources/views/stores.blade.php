@extends('layouts.app')

@section('title', 'Lokasi Gerai & Peta Jangkauan Banjarbakula — TaniKita')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
    <style>
        .maplibregl-map {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        .maplibregl-popup-content {
            border-radius: 14px !important;
            padding: 12px 14px !important;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16) !important;
        }
        .tk-pin-wrap {
            position: relative;
            width: 38px;
            height: 46px;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            cursor: pointer;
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
                mapLoaded: false,
                mapLayer: 'road',
                markers: {},
                activePopup: null,
                userMarker: null,

                init() {
                    this.$nextTick(() => {
                        this.waitForMapLibre();
                    });
                },

                waitForMapLibre(attempt = 0) {
                    if (this.map) return;
                    if (typeof window.maplibregl !== 'undefined') {
                        this.initMap();
                        return;
                    }
                    if (attempt < 50) {
                        setTimeout(() => this.waitForMapLibre(attempt + 1), 100);
                    }
                },

                setMapLayer(layer) {
                    this.mapLayer = layer;
                    if (!this.map || !this.mapLoaded || !this.map.getLayer('tk-satellite-layer')) return;
                    this.map.setLayoutProperty(
                        'tk-satellite-layer',
                        'visibility',
                        layer === 'satellite' ? 'visible' : 'none'
                    );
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
                    if (typeof window.maplibregl === 'undefined' || !document.getElementById('banjarbakula-map')) {
                        return;
                    }

                    const ml = window.maplibregl;
                    this.map = new ml.Map({
                        container: 'banjarbakula-map',
                        style: 'https://tiles.openfreemap.org/styles/liberty',
                        center: [114.70, -3.40],
                        zoom: 10,
                    });

                    this.map.addControl(new ml.NavigationControl({ showCompass: false }), 'top-left');

                    this.stores.forEach((store) => {
                        const el = this.createPinElement(store, store.id === this.selectedId);
                        el.addEventListener('click', (e) => {
                            e.stopPropagation();
                            this.selectStore(store.id, false);
                        });

                        const marker = new ml.Marker({ element: el, anchor: 'bottom' })
                            .setLngLat([store.longitude, store.latitude])
                            .addTo(this.map);

                        this.markers[store.id] = { marker, el };
                    });

                    this.map.on('load', () => {
                        this.mapLoaded = true;
                        this.ensureLayers();
                        if (this.selectedStore) {
                            this.drawCoverageCircle(this.selectedStore);
                        }
                        this.fitAllStores();
                    });
                },

                ensureLayers() {
                    if (!this.map || !this.mapLoaded) return;

                    if (!this.map.getSource('tk-satellite')) {
                        this.map.addSource('tk-satellite', {
                            type: 'raster',
                            tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                            tileSize: 256,
                            attribution: 'Tiles &copy; Esri',
                        });
                        this.map.addLayer({
                            id: 'tk-satellite-layer',
                            type: 'raster',
                            source: 'tk-satellite',
                            layout: { visibility: this.mapLayer === 'satellite' ? 'visible' : 'none' },
                        });
                    }

                    if (!this.map.getSource('tk-coverage')) {
                        this.map.addSource('tk-coverage', {
                            type: 'geojson',
                            data: { type: 'FeatureCollection', features: [] },
                        });
                        this.map.addLayer({
                            id: 'tk-coverage-fill',
                            type: 'fill',
                            source: 'tk-coverage',
                            paint: { 'fill-color': '#1B6B42', 'fill-opacity': 0.12 },
                        });
                        this.map.addLayer({
                            id: 'tk-coverage-line',
                            type: 'line',
                            source: 'tk-coverage',
                            paint: { 'line-color': '#1B6B42', 'line-width': 1.8, 'line-opacity': 0.7 },
                        });
                    }
                },

                pinSvgMarkup(store, isActive) {
                    const fill = isActive ? '#D45218' : (store.is_hub ? '#103E26' : '#1B6B42');
                    const stroke = '#FFFFFF';
                    const pulseHtml = isActive ? '<span class="tk-pin-pulse"></span>' : '';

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

                    return `
                        <div class="tk-pin-wrap ${isActive ? 'is-active' : ''}">
                            ${pulseHtml}
                            <svg width="38" height="46" viewBox="0 0 38 46" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:relative;z-index:2;">
                                <path d="M19 2C10.163 2 3 9.163 3 18c0 10.65 13.14 23.62 15.18 25.56a1.18 1.18 0 001.64 0C21.86 41.62 35 28.65 35 18 35 9.163 27.837 2 19 2z" fill="${fill}" stroke="${stroke}" stroke-width="2.4"/>
                                ${innerGlyph}
                                ${hubCrown}
                            </svg>
                        </div>
                    `;
                },

                createPinElement(store, isActive) {
                    const wrap = document.createElement('div');
                    wrap.innerHTML = this.pinSvgMarkup(store, isActive);
                    return wrap;
                },

                refreshPinStyles() {
                    this.stores.forEach((s) => {
                        if (this.markers[s.id]?.el) {
                            this.markers[s.id].el.innerHTML = this.pinSvgMarkup(s, s.id === this.selectedId);
                        }
                    });
                },

                buildCirclePolygon(lng, lat, radiusKm, steps = 64) {
                    const coords = [];
                    const earthKm = 6371;
                    const latRad = (lat * Math.PI) / 180;
                    for (let i = 0; i <= steps; i++) {
                        const angle = (i / steps) * 2 * Math.PI;
                        const dLat = (radiusKm / earthKm) * Math.sin(angle) * (180 / Math.PI);
                        const dLng = ((radiusKm / earthKm) * Math.cos(angle) * (180 / Math.PI)) / Math.cos(latRad);
                        coords.push([lng + dLng, lat + dLat]);
                    }
                    return {
                        type: 'Feature',
                        geometry: { type: 'Polygon', coordinates: [coords] },
                    };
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
                                <a href="https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}&travelmode=driving" target="_blank" rel="noopener" style="font-size: 11px; font-weight: 800; color: #1A73E8; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    <span>Buka di Google Maps</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </a>
                            </div>
                        </div>
                    `;
                },

                drawCoverageCircle(store) {
                    if (!this.map || !this.mapLoaded || !store) return;
                    const src = this.map.getSource('tk-coverage');
                    if (src) {
                        src.setData(this.buildCirclePolygon(store.longitude, store.latitude, store.coverage_radius_km || 15));
                    }
                },

                selectStore(storeId, fly = true) {
                    this.selectedId = Number(storeId);
                    const store = this.stores.find((s) => s.id === this.selectedId);
                    if (!store || !this.map) return;

                    this.refreshPinStyles();
                    this.drawCoverageCircle(store);

                    if (fly) {
                        this.map.flyTo({ center: [store.longitude, store.latitude], zoom: 13, duration: 650 });
                    }

                    if (this.activePopup) {
                        this.activePopup.remove();
                    }
                    this.activePopup = new window.maplibregl.Popup({ offset: 42, maxWidth: '280px' })
                        .setLngLat([store.longitude, store.latitude])
                        .setHTML(this.popupHtml(store))
                        .addTo(this.map);
                },

                filterByRegion(region) {
                    this.regionFilter = region;
                    if (!this.map) return;
                    const visible = this.filteredStores;
                    if (visible.length === 1) {
                        this.selectStore(visible[0].id, true);
                    } else if (visible.length > 1) {
                        const bounds = visible.reduce(
                            (b, s) => b.extend([s.longitude, s.latitude]),
                            new window.maplibregl.LngLatBounds([visible[0].longitude, visible[0].latitude], [visible[0].longitude, visible[0].latitude])
                        );
                        this.map.fitBounds(bounds, { padding: 56, duration: 600 });
                        if (!visible.some((s) => s.id === this.selectedId)) {
                            this.selectedId = visible[0].id;
                            this.refreshPinStyles();
                            this.drawCoverageCircle(visible[0]);
                        }
                    }
                },

                fitAllStores() {
                    if (!this.map || !this.stores.length) return;
                    const bounds = this.stores.reduce(
                        (b, s) => b.extend([s.longitude, s.latitude]),
                        new window.maplibregl.LngLatBounds([this.stores[0].longitude, this.stores[0].latitude], [this.stores[0].longitude, this.stores[0].latitude])
                    );
                    this.map.fitBounds(bounds, { padding: 48, duration: 500 });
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

                            if (this.map && typeof window.maplibregl !== 'undefined') {
                                if (this.userMarker) {
                                    this.userMarker.remove();
                                }
                                const dot = document.createElement('div');
                                dot.style.cssText = 'width:16px;height:16px;border-radius:9999px;background:#2563EB;border:3px solid #fff;box-shadow:0 3px 8px rgba(37,99,235,.5);';
                                this.userMarker = new window.maplibregl.Marker({ element: dot, anchor: 'center' })
                                    .setLngLat([this.userCoords.lng, this.userCoords.lat])
                                    .setPopup(new window.maplibregl.Popup({ offset: 14 }).setText('Lokasi Anda Saat Ini'))
                                    .addTo(this.map);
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

    <section class="bg-[#F4F6F5] min-h-[85vh] py-5 sm:py-7" x-data="tanikitaStoreLocator()">
        <div class="tk-wrap space-y-4">
            {{-- Compact Store Network Header & Controls --}}
            <div class="bg-white rounded-2xl border border-[#171A18]/10 p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-[#171A18]">Lokasi Gerai &amp; Hub Banjarbakula ({{ $stores->count() }})</h1>
                        <p class="text-xs text-[#58605B] mt-0.5">Pilih gerai aktif untuk stok real-time, tarif TaniExpress, atau ambil di gerai Rp 0.</p>
                    </div>
                    <div class="flex items-center gap-2">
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

                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-3 border-t border-[#171A18]/8">
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0">
                        <button
                            type="button"
                            @click="filterByRegion('all')"
                            :class="regionFilter === 'all' ? 'bg-[#171A18] text-white' : 'bg-[#F4F6F5] text-[#171A18] hover:bg-[#EFF8F3]'"
                            class="px-3 h-8 rounded-lg text-xs font-extrabold transition cursor-pointer shrink-0"
                        >
                            Semua ({{ $stores->count() }})
                        </button>
                        <template x-for="reg in regions" :key="reg">
                            <button
                                type="button"
                                @click="filterByRegion(reg)"
                                :class="regionFilter === reg ? 'bg-[#1B6B42] text-white' : 'bg-[#F4F6F5] text-[#171A18] hover:bg-[#EFF8F3]'"
                                class="px-3 h-8 rounded-lg text-xs font-bold transition cursor-pointer shrink-0"
                                x-text="reg + ' (' + countByRegion(reg) + ')'"
                            ></button>
                        </template>
                    </div>

                    <div class="relative w-full lg:w-64 shrink-0">
                        <x-lucide-search class="w-3.5 h-3.5 text-[#58605B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            type="search"
                            x-model="search"
                            placeholder="Cari gerai / kecamatan..."
                            class="h-9 w-full rounded-xl border border-[#171A18]/15 bg-[#FAFAFA] focus:bg-white pl-8 pr-3 text-xs outline-none focus:border-[#1B6B42]"
                        >
                    </div>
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
                                    :href="`https://www.google.com/maps/dir/?api=1&destination=${st.latitude},${st.longitude}&travelmode=driving`"
                                    target="_blank"
                                    rel="noopener"
                                    @click.stop
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#1A73E8] hover:underline"
                                >
                                    <span>Buka di Google Maps</span>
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
                                <span>Peta Gerai &amp; Jangkauan — Banjarbakula</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-[11px] text-[#58605B] font-semibold">
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#103E26] ring-2 ring-amber-400"></span> Hub Utama</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#1B6B42]"></span> Gerai Cabang</span>
                                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-[#D45218]"></span> Dipilih</span>
                                <div class="inline-flex rounded-lg bg-[#F4F6F5] border border-[#171A18]/10 p-0.5 text-[10px] font-extrabold">
                                    <button type="button" @click="setMapLayer('road')" :class="mapLayer === 'road' ? 'bg-[#1B6B42] text-white' : 'text-[#58605B] hover:text-[#171A18]'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Vektor</button>
                                    <button type="button" @click="setMapLayer('satellite')" :class="mapLayer === 'satellite' ? 'bg-[#1B6B42] text-white' : 'text-[#58605B] hover:text-[#171A18]'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Satelit</button>
                                </div>
                            </div>
                        </div>
                        <div id="banjarbakula-map" class="w-full h-[460px] sm:h-[580px] bg-[#EAF0EC]"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush
