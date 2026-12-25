@extends('layouts.app')

@section('title', 'Checkout — TaniKita')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
    <style>
        .maplibregl-map {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        .maplibregl-ctrl-attrib {
            font-size: 9px !important;
        }
    </style>
    @if($midtransConfigured)
        <script src="{{ config('midtrans.snap_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    @php
        $zonesJs = $zones->map(fn ($z) => [
            'id' => $z->id,
            'name' => $z->name,
            'coverage_areas' => $z->coverage_areas,
            'distance' => $z->distanceLabel(),
            'delivery_fee' => (int) $z->delivery_fee,
            'instant_extra_fee' => (int) $z->instant_extra_fee,
            'estimated_minutes' => (int) $z->estimated_minutes,
        ])->values();

        $defaultZoneId = (int) ($zones->first()?->id ?? 0);

        $paymentMethodsMeta = collect($paymentMethods)->mapWithKeys(fn ($m, $code) => [
            $code => [
                'label' => $m['short_label'] ?? $m['label'],
                'logo' => ! empty($m['logo']) ? asset($m['logo']) : null,
            ],
        ])->all();

        $checkoutConfig = [
            'checkoutMode' => $checkoutMode ?? 'cart',
            'oldFulfillment' => old('fulfillment_type'),
            'defaultService' => $isInstantAvailable ? 'instant' : 'scheduled',
            'deliveryService' => old('delivery_service', $isInstantAvailable ? 'instant' : 'scheduled'),
            'courierProvider' => old('courier_provider', \App\Services\FulfillmentService::DEFAULT_COURIER),
            'zones' => $zonesJs,
            'zoneId' => (int) old('delivery_zone_id', $defaultZoneId),
            'slotsByService' => $slotsByService,
            'selectedSlot' => old('delivery_slot', ''),
            'paymentMethod' => old('payment_method', 'qris'),
            'paymentMethodsMeta' => $paymentMethodsMeta,
            'originalSubtotal' => (int) ($cart['original_subtotal'] ?? ((int) $cart['subtotal'] + (int) ($cart['savings'] ?? 0))),
            'subtotal' => (int) $cart['subtotal'],
            'itemSavings' => (int) ($cart['savings'] ?? 0),
            'freeDeliveryMin' => (int) ($store->free_delivery_min ?? 100000),
            'instantFreeSurcharge' => (int) $instantFreeSurcharge,
            'fallbackFee' => (int) ($store->delivery_fee ?? 10000),
            'codMaxAmount' => (int) $codMaxAmount,
            'midtransConfigured' => (bool) $midtransConfigured,
            'mlQuote' => $mlQuote,
            'availableVouchers' => $availableVouchers->values()->all(),
            'optimizeUrl' => route('delivery.optimize'),
            'voucherValidateUrl' => route('voucher.validate'),
            'geoSearchUrl' => route('geo.search'),
            'geoReverseUrl' => route('geo.reverse'),
            'geoRouteUrl' => route('geo.route'),
            'switchStoreUrl' => route('store.switch'),
            'isInstantAvailable' => (bool) $isInstantAvailable,
            'storeGeo' => [
                'id' => $store->id,
                'name' => $store->name,
                'lat' => (float) ($store->latitude ?? -3.3194),
                'lng' => (float) ($store->longitude ?? 114.5908),
                'coverageRadiusKm' => (int) ($store->coverage_radius_km ?? 15),
            ],
            'initialAddress' => old('shipping_address', auth()->user()?->address ?? ''),
            'oldLat' => old('delivery_latitude'),
            'oldLng' => old('delivery_longitude'),
            'oldVoucherCode' => old('voucher_code', ''),
        ];
    @endphp

    <script>
        window.tanikitaCheckout = function () {
            const cfg = @json($checkoutConfig);

            return {
                checkoutMode: cfg.checkoutMode || 'cart',
                fulfillment: cfg.oldFulfillment || localStorage.getItem('tanikita_fulfillment') || 'delivery',
                deliveryService: cfg.deliveryService || cfg.defaultService,
                defaultService: cfg.defaultService,
                courierProvider: cfg.courierProvider || 'taniexpress',
                zones: cfg.zones || [],
                zoneId: Number(cfg.zoneId || 0),
                slotsByService: cfg.slotsByService || {},
                selectedSlot: cfg.selectedSlot || '',
                paymentMethod: cfg.paymentMethod || 'qris',
                paymentMethodsMeta: cfg.paymentMethodsMeta || {},
                submitting: false,
                showAllItems: false,
                courierDrawerOpen: false,
                voucherDrawerOpen: false,
                optimizingDelivery: false,
                mlSource: cfg.mlQuote?.source || 'fallback',
                mlContext: cfg.mlQuote?.context || {},
                serviceability: cfg.mlQuote?.serviceability || { is_serviceable: true, instant_available: true, scheduled_available: true, max_instant_km: 20, max_scheduled_km: 30, reason: null },
                couriers: cfg.mlQuote?.couriers || [],
                switchingStore: false,
                availableVouchers: cfg.availableVouchers || [],
                voucherInput: cfg.oldVoucherCode || '',
                appliedVoucher: null,
                voucherLoading: false,
                voucherError: '',
                errorMessage: '',
                originalSubtotal: Number(cfg.originalSubtotal || (Number(cfg.subtotal || 0) + Number(cfg.itemSavings || 0))),
                subtotal: Number(cfg.subtotal || 0),
                itemSavings: Number(cfg.itemSavings || 0),
                freeDeliveryMin: Number(cfg.freeDeliveryMin || 100000),
                instantFreeSurcharge: Number(cfg.instantFreeSurcharge || 50000),
                fallbackFee: Number(cfg.fallbackFee || 10000),
                codMaxAmount: Number(cfg.codMaxAmount || 500000),
                midtransConfigured: Boolean(cfg.midtransConfigured),

                // Gojek-style Address Autocomplete + MapLibre GL Vector Pinpoint State
                isInstantAvailable: Boolean(cfg.isInstantAvailable),
                mapLayer: 'road',
                shippingAddress: cfg.initialAddress || '',
                addressSearch: '',
                addressResults: [],
                searchingAddress: false,
                showSuggestions: false,
                searchTimer: null,
                storeGeo: cfg.storeGeo || { id: 0, name: 'Gerai', lat: -3.3194, lng: 114.5908, coverageRadiusKm: 15 },
                deliveryLat: cfg.oldLat ? Number(cfg.oldLat) : null,
                deliveryLng: cfg.oldLng ? Number(cfg.oldLng) : null,
                deliveryDistanceKm: null,
                routeSource: '',
                routeDurationMin: null,
                withinCoverage: true,
                nearestStore: null,
                locatingGps: false,
                calculatingRoute: false,
                geoHint: 'Ketik alamat atau klik / geser pin oranye di peta untuk estimasi jarak & tiba otomatis.',
                map: null,
                mapLoaded: false,
                pendingRoute: null,
                destMarker: null,
                suppressZoneWatch: false,

                init() {
                    if (this.fulfillment !== 'pickup' && this.fulfillment !== 'delivery') {
                        this.fulfillment = 'delivery';
                    }
                    if (this.fulfillment === 'pickup') {
                        this.deliveryService = 'pickup';
                    } else if (this.deliveryService === 'pickup') {
                        this.deliveryService = this.defaultService;
                    }
                    this.ensureValidSlot();

                    this.$nextTick(() => {
                        if (this.fulfillment === 'delivery') {
                            this.waitForMapSdk();
                        }
                    });

                    this.$watch('fulfillment', (mode) => {
                        localStorage.setItem('tanikita_fulfillment', mode);
                        if (mode === 'pickup') {
                            this.deliveryService = 'pickup';
                            if (this.appliedVoucher && this.appliedVoucher.type === 'shipping') {
                                this.clearVoucher();
                            }
                            this.refreshMlQuotes();
                        } else {
                            if (this.deliveryService === 'pickup') {
                                this.deliveryService = this.defaultService;
                            }
                            this.$nextTick(() => {
                                this.waitForMapSdk();
                                if (this.map && typeof this.map.resize === 'function') {
                                    this.map.resize();
                                }
                            });
                            this.refreshMlQuotes();
                        }
                        this.ensureValidSlot();
                    });

                    this.$watch('deliveryService', (svc) => {
                        this.ensureValidSlot();
                        if (this.fulfillment === 'delivery' && (svc === 'instant' || svc === 'scheduled')) {
                            this.refreshMlQuotes();
                        }
                    });

                    this.$watch('zoneId', () => {
                        if (this.suppressZoneWatch) {
                            this.suppressZoneWatch = false;
                            return;
                        }
                        if (this.fulfillment === 'delivery') {
                            this.refreshMlQuotes();
                        }
                    });

                    this.$watch('courierProvider', () => {
                        this.refreshMlQuotes();
                    });

                    this.$watch('grandTotal', (val) => {
                        if (val > this.codMaxAmount && this.paymentMethod === 'cod') {
                            this.paymentMethod = 'qris';
                        }
                    });

                    if (this.voucherInput) {
                        this.applyVoucher(this.voucherInput, true);
                    }
                },

                waitForMapSdk(attempt = 0) {
                    if (this.map) return;
                    if (typeof window.maplibregl !== 'undefined') {
                        this.initDeliveryMap();
                        return;
                    }
                    if (attempt < 50) {
                        setTimeout(() => this.waitForMapSdk(attempt + 1), 100);
                    }
                },

                initDeliveryMap() {
                    if (this.map || typeof window.maplibregl === 'undefined') return;
                    const el = document.getElementById('checkout-delivery-map');
                    if (!el) return;

                    const ml = window.maplibregl;
                    const sLat = Number(this.storeGeo.lat || -3.3194);
                    const sLng = Number(this.storeGeo.lng || 114.5908);
                    const initLat = this.deliveryLat ?? (sLat + 0.0085);
                    const initLng = this.deliveryLng ?? (sLng + 0.0075);

                    this.map = new ml.Map({
                        container: el,
                        style: 'https://tiles.openfreemap.org/styles/liberty',
                        center: [initLng, initLat],
                        zoom: 13.5,
                        attributionControl: true,
                    });

                    this.map.addControl(new ml.NavigationControl({ showCompass: false }), 'top-left');

                    const storePin = document.createElement('div');
                    storePin.style.cssText = 'width:28px;height:28px;border-radius:9999px;background:#1B6B42;border:3px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,.28);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:800;cursor:pointer;';
                    storePin.textContent = 'TK';
                    storePin.title = this.storeGeo.name;

                    new ml.Marker({ element: storePin, anchor: 'center' })
                        .setLngLat([sLng, sLat])
                        .addTo(this.map);

                    const destPin = document.createElement('div');
                    destPin.style.cssText = 'position:relative;width:30px;height:38px;display:flex;align-items:flex-start;justify-content:center;cursor:grab;';
                    destPin.innerHTML = '<div style="width:28px;height:28px;border-radius:9999px 9999px 9999px 0;transform:rotate(-45deg);background:#D45218;border:3px solid #fff;box-shadow:0 6px 14px rgba(212,82,24,.45);display:flex;align-items:center;justify-content:center;"><div style="width:8px;height:8px;border-radius:9999px;background:#fff;transform:rotate(45deg);"></div></div>';

                    this.destMarker = new ml.Marker({
                        element: destPin,
                        anchor: 'bottom',
                        draggable: true,
                    })
                        .setLngLat([initLng, initLat])
                        .addTo(this.map);

                    this.destMarker.on('dragend', () => {
                        const pos = this.destMarker.getLngLat();
                        this.setPinLocation(pos.lat, pos.lng, true);
                    });

                    this.map.on('click', (e) => {
                        this.setPinLocation(e.lngLat.lat, e.lngLat.lng, true);
                    });

                    this.map.on('load', () => {
                        this.mapLoaded = true;
                        this.ensureMapLayers();
                        if (this.pendingRoute) {
                            this.drawRoutePolyline(this.pendingRoute.geometry, this.pendingRoute.source);
                            this.pendingRoute = null;
                        }
                    });

                    if (this.deliveryLat !== null && this.deliveryLng !== null) {
                        this.calculateRouteFromPin(this.deliveryLat, this.deliveryLng);
                    } else if (this.shippingAddress && this.shippingAddress.trim().length >= 4) {
                        this.autoGeocodeInitialAddress(this.shippingAddress.trim());
                    }
                },

                ensureMapLayers() {
                    if (!this.map || !this.mapLoaded) return;

                    // Optional Satellite overlay toggled cleanly inside the same MapLibre instance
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

                    // Turn-by-turn road route GeoJSON source + Google-Maps-style layered blue polyline
                    if (!this.map.getSource('tk-route')) {
                        this.map.addSource('tk-route', {
                            type: 'geojson',
                            data: { type: 'FeatureCollection', features: [] },
                        });

                        this.map.addLayer({
                            id: 'tk-route-casing',
                            type: 'line',
                            source: 'tk-route',
                            layout: { 'line-join': 'round', 'line-cap': 'round' },
                            paint: {
                                'line-color': '#1557B0',
                                'line-width': 8,
                                'line-opacity': 0.9,
                            },
                        });

                        this.map.addLayer({
                            id: 'tk-route-line',
                            type: 'line',
                            source: 'tk-route',
                            layout: { 'line-join': 'round', 'line-cap': 'round' },
                            paint: {
                                'line-color': '#1A73E8',
                                'line-width': 4.5,
                                'line-opacity': 1,
                            },
                        });
                    }
                },

                async autoGeocodeInitialAddress(query) {
                    try {
                        const res = await fetch(`${cfg.geoSearchUrl}?q=${encodeURIComponent(query)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (Array.isArray(data.items) && data.items.length > 0) {
                            const top = data.items[0];
                            this.addressSearch = top.short_name || '';
                            await this.setPinLocation(Number(top.lat), Number(top.lng), false);
                        }
                    } catch (e) {
                        // Keep manual pin quietly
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

                onAddressSearchInput() {
                    clearTimeout(this.searchTimer);
                    const q = String(this.addressSearch || '').trim();
                    if (q.length < 2) {
                        this.addressResults = [];
                        this.showSuggestions = false;
                        return;
                    }
                    this.searchingAddress = true;
                    this.showSuggestions = true;
                    this.searchTimer = setTimeout(async () => {
                        try {
                            const res = await fetch(`${cfg.geoSearchUrl}?q=${encodeURIComponent(q)}`, {
                                headers: { 'Accept': 'application/json' },
                            });
                            const data = await res.json();
                            this.addressResults = Array.isArray(data.items) ? data.items : [];
                        } catch (e) {
                            this.addressResults = [];
                        } finally {
                            this.searchingAddress = false;
                        }
                    }, 320);
                },

                selectFirstSuggestion() {
                    if (this.addressResults.length > 0) {
                        this.selectAddressSuggestion(this.addressResults[0]);
                    }
                },

                selectAddressSuggestion(item) {
                    this.showSuggestions = false;
                    this.addressSearch = item.short_name;
                    this.shippingAddress = item.display_name;
                    this.setPinLocation(Number(item.lat), Number(item.lng), false);
                },

                useCurrentGps() {
                    if (!navigator.geolocation) {
                        Alpine.store('toast').show('Browser Anda tidak mendukung GPS.');
                        return;
                    }
                    this.locatingGps = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.locatingGps = false;
                            this.setPinLocation(pos.coords.latitude, pos.coords.longitude, true);
                            Alpine.store('toast').show('Titik lokasi GPS berhasil dikunci!');
                        },
                        () => {
                            this.locatingGps = false;
                            Alpine.store('toast').show('Izin GPS ditolak. Geser pin manual di peta.');
                        },
                        { enableHighAccuracy: true, timeout: 8000 }
                    );
                },

                async setPinLocation(lat, lng, shouldReverseGeocode = true) {
                    this.deliveryLat = Number(lat.toFixed(7));
                    this.deliveryLng = Number(lng.toFixed(7));

                    if (this.destMarker) {
                        this.destMarker.setLngLat([this.deliveryLng, this.deliveryLat]);
                    }
                    if (this.map) {
                        this.map.easeTo({ center: [this.deliveryLng, this.deliveryLat], duration: 450 });
                    }

                    const tasks = [this.calculateRouteFromPin(this.deliveryLat, this.deliveryLng)];
                    if (shouldReverseGeocode) {
                        tasks.push(this.reverseGeocodePin(this.deliveryLat, this.deliveryLng));
                    }
                    await Promise.all(tasks);
                },

                async reverseGeocodePin(lat, lng) {
                    try {
                        const res = await fetch(`${cfg.geoReverseUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (data.ok && data.address) {
                            this.shippingAddress = data.address;
                            this.addressSearch = data.short_name || '';
                        }
                    } catch (e) {
                        // Keep existing address text silently
                    }
                },

                drawRoutePolyline(geometry, source) {
                    if (!Array.isArray(geometry) || geometry.length < 2) return;
                    if (!this.map || !this.mapLoaded) {
                        this.pendingRoute = { geometry, source };
                        return;
                    }

                    this.ensureMapLayers();
                    const isRealRoad = source === 'google' || source === 'osrm';
                    const coords = geometry.map((pt) => [Number(pt[1]), Number(pt[0])]);

                    const src = this.map.getSource('tk-route');
                    if (src) {
                        src.setData({
                            type: 'Feature',
                            geometry: { type: 'LineString', coordinates: coords },
                        });
                    }

                    if (this.map.getLayer('tk-route-line')) {
                        this.map.setPaintProperty('tk-route-line', 'line-dasharray', isRealRoad ? [1, 0] : [2, 2]);
                        this.map.setPaintProperty('tk-route-casing', 'line-opacity', isRealRoad ? 0.9 : 0.4);
                    }

                    const bounds = coords.reduce(
                        (b, c) => b.extend(c),
                        new window.maplibregl.LngLatBounds(coords[0], coords[0])
                    );
                    this.map.fitBounds(bounds, { padding: 48, maxZoom: 15.5, duration: 600 });
                },

                get googleMapsDirectionsUrl() {
                    if (this.deliveryLat === null || this.deliveryLng === null) return '';
                    return `https://www.google.com/maps/dir/?api=1&origin=${this.storeGeo.lat},${this.storeGeo.lng}&destination=${this.deliveryLat},${this.deliveryLng}&travelmode=driving`;
                },

                get routeSourceLabel() {
                    if (this.routeSource === 'google') return 'Google Directions';
                    if (this.routeSource === 'osrm') return 'Rute Jalan Asli';
                    if (this.routeSource === 'haversine') return 'Estimasi Offline';
                    return '';
                },

                formatWitaClock(date) {
                    try {
                        return new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false,
                        }).format(date).replace('.', ':');
                    } catch (e) {
                        return '';
                    }
                },

                get estimatedArrivalWindow() {
                    if (this.fulfillment === 'pickup' || !this.activeCourier) return '';
                    const etaMin = Number(this.activeCourier.eta_minutes || 0);
                    if (etaMin <= 0) return '';
                    if (this.deliveryService === 'instant' && !this.isInstantAvailable) {
                        return 'Dikirim besok mulai 07:30 WITA';
                    }
                    const now = Date.now();
                    const low = new Date(now + Math.max(15, etaMin - 7) * 60000);
                    const high = new Date(now + (etaMin + 8) * 60000);
                    return `Tiba ~${this.formatWitaClock(low)}–${this.formatWitaClock(high)} WITA`;
                },

                slotDisplayLabel(slot) {
                    if (this.fulfillment === 'delivery' && this.deliveryService === 'instant' && this.isInstantAvailable && this.activeCourier) {
                        const eta = this.activeCourier.eta_label || '45–90 mnt';
                        const clock = this.estimatedArrivalWindow;
                        return `Kirim Sekarang · Estimasi ${eta}${clock ? ' (' + clock + ')' : ''}`;
                    }
                    return slot.label;
                },

                async calculateRouteFromPin(lat, lng) {
                    this.calculatingRoute = true;
                    try {
                        const res = await fetch(cfg.geoRouteUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: JSON.stringify({
                                lat,
                                lng,
                                store_id: this.storeGeo.id,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) return;

                        this.deliveryDistanceKm = Number(data.distance_km);
                        this.routeSource = data.route_source || 'haversine';
                        this.routeDurationMin = data.duration_minutes || null;
                        this.withinCoverage = Boolean(data.within_coverage);
                        this.nearestStore = data.nearest_store || null;
                        this.geoHint = `Titik terkunci · Jarak tempuh jalan ${this.deliveryDistanceKm} km dari ${this.storeGeo.name}`;

                        if (Array.isArray(data.geometry)) {
                            this.drawRoutePolyline(data.geometry, this.routeSource);
                        }

                        if (data.matched_zone_id && Number(data.matched_zone_id) !== Number(this.zoneId)) {
                            this.suppressZoneWatch = true;
                            this.zoneId = Number(data.matched_zone_id);
                        }

                        await this.refreshMlQuotes();
                    } catch (e) {
                        // Keep existing distance silently
                    } finally {
                        this.calculatingRoute = false;
                    }
                },

                async refreshMlQuotes() {
                    this.optimizingDelivery = true;
                    try {
                        const payload = {
                            delivery_zone_id: this.zoneId || null,
                            delivery_service: this.deliveryService === 'instant' ? 'instant' : 'scheduled',
                            courier_provider: this.courierProvider,
                            fulfillment_type: this.fulfillment,
                            checkout_mode: this.checkoutMode,
                        };
                        if (this.deliveryLat !== null && this.deliveryLng !== null) {
                            payload.delivery_latitude = this.deliveryLat;
                            payload.delivery_longitude = this.deliveryLng;
                        }
                        if (this.deliveryDistanceKm !== null) {
                            payload.distance_km = this.deliveryDistanceKm;
                        }
                        if (this.routeDurationMin !== null && this.routeDurationMin > 0) {
                            payload.route_duration_minutes = this.routeDurationMin;
                        }

                        const res = await fetch(cfg.optimizeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json();
                        if (data.ok && Array.isArray(data.couriers)) {
                            this.mlSource = data.source || 'fallback';
                            this.mlContext = data.context || {};
                            if (data.serviceability) {
                                this.serviceability = data.serviceability;
                            }
                            if (data.nearest_store) {
                                this.nearestStore = data.nearest_store;
                            }
                            this.couriers = data.couriers;
                            if (Array.isArray(data.available_vouchers)) {
                                this.availableVouchers = data.available_vouchers;
                            }
                            if (this.appliedVoucher) {
                                this.applyVoucher(this.appliedVoucher.code, true);
                            }
                        }
                    } catch (e) {
                        // Keep existing quotes silently
                    } finally {
                        this.optimizingDelivery = false;
                    }
                },

                async applyVoucher(codeOverride = null, silent = false) {
                    const code = String(codeOverride !== null ? codeOverride : this.voucherInput).trim().toUpperCase();
                    if (!code) {
                        this.voucherError = 'Masukkan kode voucher terlebih dahulu.';
                        return;
                    }

                    this.voucherInput = code;
                    this.voucherLoading = true;
                    this.voucherError = '';

                    try {
                        const res = await fetch(cfg.voucherValidateUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: JSON.stringify({
                                code,
                                checkout_mode: this.checkoutMode,
                                fulfillment_type: this.fulfillment,
                                delivery_service: this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService,
                                courier_provider: this.courierProvider,
                                delivery_zone_id: this.zoneId || null,
                                delivery_latitude: this.deliveryLat,
                                delivery_longitude: this.deliveryLng,
                                delivery_distance_km: this.deliveryDistanceKm,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            this.appliedVoucher = null;
                            this.voucherError = data.message || 'Kode voucher tidak berlaku.';
                            return;
                        }

                        this.appliedVoucher = {
                            code: data.code,
                            name: data.name,
                            type: data.type,
                            discount: Number(data.discount || 0),
                        };
                        this.voucherDrawerOpen = false;
                        if (!silent) {
                            Alpine.store('toast').show(data.message || `Voucher ${data.code} diterapkan`);
                        }
                    } catch (e) {
                        this.voucherError = 'Gagal memeriksa voucher. Coba lagi.';
                    } finally {
                        this.voucherLoading = false;
                    }
                },

                clearVoucher() {
                    this.appliedVoucher = null;
                    this.voucherInput = '';
                    this.voucherError = '';
                },

                selectCourier(provider) {
                    const target = this.couriers.find((c) => c.provider === provider);
                    if (target && target.serviceable === false) {
                        Alpine.store('toast').show(target.unserviceable_reason || 'Kurir ini tidak menjangkau jarak tujuan Anda.');
                        return;
                    }
                    this.courierProvider = provider;
                    this.courierDrawerOpen = false;
                },

                async switchToNearestStore() {
                    if (!this.nearestStore || !this.nearestStore.id || this.switchingStore) return;
                    this.switchingStore = true;
                    try {
                        const fd = new FormData();
                        fd.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
                        fd.append('store_id', String(this.nearestStore.id));
                        await fetch(cfg.switchStoreUrl, {
                            method: 'POST',
                            body: fd,
                            credentials: 'same-origin',
                        });
                        window.location.reload();
                    } catch (e) {
                        this.switchingStore = false;
                        Alpine.store('toast').show('Gagal berpindah gerai. Coba lagi.');
                    }
                },

                get isDeliveryBlocked() {
                    if (this.fulfillment !== 'delivery') return false;
                    if (this.activeCourier && this.activeCourier.serviceable === false) return true;
                    return this.serviceability && this.serviceability.is_serviceable === false;
                },

                get activeSubsidyCap() {
                    return Number(this.activeCourier?.free_delivery_subsidy_cap || this.mlContext?.free_delivery_subsidy_cap || 15000);
                },

                get activeFreeDeliverySubsidy() {
                    if (this.fulfillment === 'pickup') return 0;
                    return Number(this.activeCourier?.free_delivery_subsidy || 0);
                },

                get activeZone() {
                    return this.zones.find((z) => Number(z.id) === Number(this.zoneId)) || this.zones[0] || null;
                },

                get activeCourier() {
                    return this.couriers.find((c) => c.provider === this.courierProvider) || this.couriers[0] || null;
                },

                get currentSlots() {
                    const key = this.fulfillment === 'pickup' ? 'pickup' : this.deliveryService;
                    return this.slotsByService[key] || [];
                },

                ensureValidSlot() {
                    const slots = this.currentSlots;
                    if (!slots.length) {
                        this.selectedSlot = '';
                        return;
                    }
                    if (!slots.some((s) => s.value === this.selectedSlot)) {
                        this.selectedSlot = slots[0].value;
                    }
                },

                get effectiveFreeMin() {
                    if (this.fulfillment === 'pickup') return 0;
                    if (this.activeCourier && !this.activeCourier.is_own_fleet) return 0;
                    return this.deliveryService === 'instant'
                        ? this.freeDeliveryMin + this.instantFreeSurcharge
                        : this.freeDeliveryMin;
                },

                get freeRemaining() {
                    if (this.fulfillment === 'pickup' || this.effectiveFreeMin <= 0) return 0;
                    return Math.max(0, this.effectiveFreeMin - this.subtotal);
                },

                get freeProgress() {
                    if (this.fulfillment === 'pickup' || this.effectiveFreeMin <= 0) return 100;
                    return Math.min(100, Math.round((this.subtotal / this.effectiveFreeMin) * 100));
                },

                get baseDeliveryFee() {
                    if (this.fulfillment === 'pickup') return 0;
                    return this.activeCourier ? Number(this.activeCourier.raw_ml_fee || this.activeCourier.baseline_fee || 0) : this.fallbackFee;
                },

                get deliveryFee() {
                    if (this.fulfillment === 'pickup') return 0;
                    return this.activeCourier ? Number(this.activeCourier.optimized_fee || 0) : this.fallbackFee;
                },

                get voucherDiscount() {
                    return this.appliedVoucher ? Number(this.appliedVoucher.discount || 0) : 0;
                },

                get deliverySavings() {
                    if (this.fulfillment === 'pickup') return 0;
                    return Math.max(0, this.baseDeliveryFee - this.deliveryFee);
                },

                get totalSavings() {
                    return this.itemSavings + this.deliverySavings + this.voucherDiscount;
                },

                get grandTotal() {
                    return Math.max(0, this.subtotal + this.deliveryFee - this.voucherDiscount);
                },

                get codAllowed() {
                    return this.grandTotal <= this.codMaxAmount;
                },

                get selectedPaymentMeta() {
                    return this.paymentMethodsMeta[this.paymentMethod] || null;
                },

                rupiah(n) {
                    return window.formatRupiah(n);
                },

                async handleSubmit(event) {
                    if (this.isDeliveryBlocked) {
                        event.preventDefault();
                        this.errorMessage = this.activeCourier?.unserviceable_reason || this.serviceability?.reason || 'Alamat di luar jangkauan layanan kurir. Silakan pindah ke gerai terdekat atau pilih Ambil di Gerai.';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    if (!this.midtransConfigured || this.paymentMethod === 'cod' || typeof window.snap === 'undefined') {
                        if (this.submitting) { event.preventDefault(); return; }
                        this.submitting = true;
                        return;
                    }

                    event.preventDefault();
                    if (this.submitting) return;
                    this.submitting = true;
                    this.errorMessage = '';

                    try {
                        const formData = new FormData(event.target);
                        const res = await fetch(event.target.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                            },
                            body: formData,
                        });
                        const data = await res.json();

                        if (!res.ok || !data.ok) {
                            const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                            this.errorMessage = firstError || data.message || 'Gagal memproses checkout. Periksa kembali isian Anda.';
                            this.submitting = false;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }

                        if (data.snap_token) {
                            window.openMidtransSnap(data.snap_token, data.sync_url, data.redirect_url);
                        } else {
                            window.location.href = data.redirect_url;
                        }
                    } catch (e) {
                        this.errorMessage = 'Terjadi gangguan jaringan saat membuat pesanan. Silakan coba lagi.';
                        this.submitting = false;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },
            };
        };
    </script>

    <section class="bg-[#F5F6F5] min-h-[82vh] py-6 sm:py-8 pb-28 lg:pb-12" x-data="tanikitaCheckout()">
        <div class="tk-wrap">
            {{-- Page Header --}}
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#58605B] hover:text-[#1B6B42] transition-colors">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" />
                        <span>Kembali ke Keranjang</span>
                    </a>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[#171A18] mt-1">
                        {{ ($checkoutMode ?? 'cart') === 'buy_now' ? 'Checkout Cepat (Beli Langsung)' : 'Checkout' }}
                    </h1>
                </div>

                <div class="inline-flex items-center gap-1.5 text-xs text-[#58605B]">
                    <x-lucide-store class="w-3.5 h-3.5 text-[#1B6B42] shrink-0" />
                    <span>Gerai: <strong class="text-[#171A18]">{{ $store->name }}</strong></span>
                </div>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="errorMessage" x-cloak class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs font-semibold text-rose-800" x-text="errorMessage"></div>

            <form id="checkout-form" action="{{ route('checkout.store') }}" method="POST" @submit="handleSubmit($event)" class="grid lg:grid-cols-12 gap-6 items-start">
                @csrf
                <input type="hidden" name="checkout_mode" value="{{ $checkoutMode ?? 'cart' }}">
                <input type="hidden" name="fulfillment_type" :value="fulfillment">
                <input type="hidden" name="delivery_service" :value="fulfillment === 'pickup' ? 'pickup' : deliveryService">
                <input type="hidden" name="courier_provider" :value="fulfillment === 'pickup' ? 'taniexpress' : courierProvider">
                <input type="hidden" name="voucher_code" :value="appliedVoucher ? appliedVoucher.code : ''">
                <input type="hidden" name="delivery_latitude" :value="fulfillment === 'delivery' && deliveryLat !== null ? deliveryLat : ''">
                <input type="hidden" name="delivery_longitude" :value="fulfillment === 'delivery' && deliveryLng !== null ? deliveryLng : ''">
                <input type="hidden" name="delivery_distance_km" :value="fulfillment === 'delivery' && deliveryDistanceKm !== null ? deliveryDistanceKm : ''">

                {{-- LEFT COLUMN --}}
                <div class="lg:col-span-8 space-y-4">
                    {{-- CARD 1: Alamat & Cara Terima --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-base font-extrabold text-[#171A18]">Alamat Pengiriman</h2>

                            <div class="grid grid-cols-2 rounded-xl bg-[#F5F6F5] p-1 text-xs font-bold w-full sm:w-auto">
                                <button
                                    type="button"
                                    @click="fulfillment = 'delivery'"
                                    :class="fulfillment === 'delivery' ? 'bg-white text-[#171A18] shadow-xs' : 'text-[#58605B] hover:text-[#171A18]'"
                                    class="px-3.5 h-8 rounded-lg transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                                >
                                    <x-lucide-truck class="w-3.5 h-3.5" />
                                    <span>Antar Alamat</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fulfillment = 'pickup'"
                                    :class="fulfillment === 'pickup' ? 'bg-white text-[#171A18] shadow-xs' : 'text-[#58605B] hover:text-[#171A18]'"
                                    class="px-3.5 h-8 rounded-lg transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                                >
                                    <x-lucide-store class="w-3.5 h-3.5" />
                                    <span>Ambil di Gerai</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="fulfillment === 'pickup'" x-cloak class="rounded-xl bg-[#F6F9F7] border border-[#1B6B42]/20 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-sm font-bold text-[#171A18]">{{ $store->name }}</div>
                                <p class="text-xs text-[#58605B] mt-0.5">{{ $store->address }} · {{ $store->opening_hours }}</p>
                            </div>
                            <span class="shrink-0 text-xs font-bold text-[#1B6B42]">Siap 15–30 mnt · Gratis</span>
                        </div>

                        <div class="grid sm:grid-cols-3 gap-3.5 text-xs">
                            <div>
                                <label class="block font-semibold text-[#171A18] mb-1.5">Nama Penerima</label>
                                <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name) }}" class="w-full h-10 rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#171A18] mb-1.5">No. HP / WhatsApp</label>
                                <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()?->phone) }}" class="w-full h-10 rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#171A18] mb-1.5">Email Nota</label>
                                <input type="email" name="customer_email" required value="{{ old('customer_email', auth()->user()?->email) }}" class="w-full h-10 rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3 text-sm outline-none focus:border-[#1B6B42] transition">
                            </div>
                        </div>

                        <div x-show="fulfillment === 'delivery'" class="space-y-4">
                            {{-- Pinpoint & Address Search --}}
                            <div class="rounded-xl bg-[#F8F9F8] border border-[#171A18]/8 p-3.5 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#171A18]">
                                        <x-lucide-map-pin class="w-3.5 h-3.5 text-[#1B6B42]" />
                                        <span>Pin Lokasi Pengantaran</span>
                                    </span>
                                    <button
                                        type="button"
                                        @click="useCurrentGps()"
                                        :disabled="locatingGps"
                                        class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg bg-white hover:bg-[#EFF8F3] text-[#135031] border border-[#171A18]/12 text-xs font-bold transition cursor-pointer"
                                    >
                                        <x-lucide-locate-fixed class="w-3.5 h-3.5" />
                                        <span x-text="locatingGps ? 'Mencari...' : 'Lokasi Saat Ini'"></span>
                                    </button>
                                </div>

                                <div class="relative" @click.away="showSuggestions = false">
                                    <x-lucide-search class="w-4 h-4 text-[#58605B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        type="text"
                                        x-model="addressSearch"
                                        @input="onAddressSearchInput()"
                                        @keydown.enter.prevent="selectFirstSuggestion()"
                                        @focus="if (addressResults.length) showSuggestions = true"
                                        placeholder="Cari jalan, komplek, atau patokan..."
                                        class="w-full h-10 pl-9 pr-9 rounded-xl border border-[#171A18]/12 bg-white text-xs sm:text-sm outline-none focus:border-[#1B6B42] transition"
                                    >
                                    <button
                                        type="button"
                                        x-show="addressSearch.length > 0"
                                        x-cloak
                                        @click="addressSearch = ''; addressResults = []; showSuggestions = false"
                                        aria-label="Hapus pencarian alamat"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full hover:bg-[#F4F6F5] text-[#58605B] inline-flex items-center justify-center cursor-pointer"
                                    >
                                        <x-lucide-x class="w-3.5 h-3.5" />
                                    </button>
                                    <div
                                        x-show="showSuggestions"
                                        x-cloak
                                        class="absolute left-0 right-0 top-full mt-1 z-30 bg-white rounded-xl border border-[#171A18]/12 shadow-lg overflow-hidden max-h-60 overflow-y-auto"
                                    >
                                        <div x-show="searchingAddress" class="px-3.5 py-2.5 text-xs text-[#58605B]">Mencari lokasi...</div>
                                        <template x-for="(item, idx) in addressResults" :key="idx">
                                            <button
                                                type="button"
                                                @click="selectAddressSuggestion(item)"
                                                class="w-full text-left px-3.5 py-2.5 hover:bg-[#F6F7F5] border-b border-[#171A18]/6 last:border-0 transition cursor-pointer flex items-start gap-2.5"
                                            >
                                                <x-lucide-map-pin class="w-3.5 h-3.5 text-[#1B6B42] mt-0.5 shrink-0" />
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-[#171A18] truncate" x-text="item.short_name"></div>
                                                    <div class="text-[11px] text-[#58605B] line-clamp-1" x-text="item.display_name"></div>
                                                </div>
                                            </button>
                                        </template>
                                        <div x-show="!searchingAddress && addressResults.length === 0" class="px-3.5 py-2.5 text-xs text-[#58605B]">
                                            Lokasi tidak ditemukan. Geser pin oranye langsung di peta.
                                        </div>
                                    </div>
                                </div>

                                <div class="relative rounded-xl overflow-hidden border border-[#171A18]/10 bg-[#EAEFEA]">
                                    <div id="checkout-delivery-map" class="w-full h-[220px] sm:h-[250px]"></div>

                                    <div class="pointer-events-none absolute top-2.5 left-12 right-2.5 z-20 flex flex-wrap items-center justify-between gap-2">
                                        <span class="pointer-events-auto inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/95 border border-[#171A18]/10 shadow-xs text-[11px] font-semibold text-[#171A18]">
                                            <span class="w-2 h-2 rounded-full" :class="deliveryDistanceKm !== null ? 'bg-[#1B6B42]' : 'bg-amber-500'"></span>
                                            <span x-show="calculatingRoute">Menghitung rute...</span>
                                            <span x-show="!calculatingRoute && deliveryDistanceKm !== null" x-text="`${deliveryDistanceKm} km` + (routeDurationMin ? ` · ~${routeDurationMin} mnt` : '')"></span>
                                            <span x-show="!calculatingRoute && deliveryDistanceKm === null">Geser pin ke alamat Anda</span>
                                        </span>

                                        <div class="pointer-events-auto inline-flex rounded-lg bg-white/95 border border-[#171A18]/10 shadow-xs p-0.5 text-[10px] font-bold">
                                            <button type="button" @click="setMapLayer('road')" :class="mapLayer === 'road' ? 'bg-[#171A18] text-white' : 'text-[#58605B]'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Peta</button>
                                            <button type="button" @click="setMapLayer('satellite')" :class="mapLayer === 'satellite' ? 'bg-[#171A18] text-white' : 'text-[#58605B]'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Satelit</button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="googleMapsDirectionsUrl" x-cloak class="flex items-center justify-end text-[11px]">
                                    <a :href="googleMapsDirectionsUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[#1B6B42] hover:underline">
                                        <span>Buka di Google Maps</span>
                                        <x-lucide-external-link class="w-3 h-3" />
                                    </a>
                                </div>

                                {{-- Out-of-coverage / Nearest Branch Suggestion --}}
                                <div x-show="!withinCoverage || nearestStore || isDeliveryBlocked" x-cloak class="rounded-xl px-3.5 py-2.5 text-xs border flex flex-wrap items-center justify-between gap-2.5" :class="isDeliveryBlocked ? 'bg-rose-50 border-rose-200 text-rose-950' : (!withinCoverage ? 'bg-amber-50 border-amber-200 text-amber-950' : 'bg-[#EFF8F3] border-[#1B6B42]/20 text-[#135031]')">
                                    <div class="min-w-0 flex-1">
                                        <div x-show="isDeliveryBlocked" class="font-bold" x-text="activeCourier?.unserviceable_reason || serviceability?.reason || 'Lokasi melebihi batas pengantaran.'"></div>
                                        <div x-show="!isDeliveryBlocked && !withinCoverage" class="font-bold">Di luar radius {{ $store->name }} ({{ $store->coverage_radius_km ?? 15 }} km).</div>
                                        <template x-if="nearestStore">
                                            <div class="text-[11px] mt-0.5">Gerai terdekat: <strong x-text="nearestStore.name"></strong> (~<span x-text="nearestStore.distance_km"></span> km).</div>
                                        </template>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        <template x-if="nearestStore">
                                            <button type="button" @click="switchToNearestStore()" :disabled="switchingStore" class="px-3 h-8 rounded-lg bg-[#1B6B42] hover:bg-[#135031] text-white text-xs font-bold transition cursor-pointer" x-text="switchingStore ? 'Memindahkan...' : 'Pindah ke ' + nearestStore.name"></button>
                                        </template>
                                        <button x-show="isDeliveryBlocked && serviceability && serviceability.scheduled_available && deliveryService === 'instant'" type="button" @click="deliveryService = 'scheduled'" class="px-3 h-8 rounded-lg bg-white border border-rose-300 text-rose-900 text-xs font-bold cursor-pointer">Pakai Terjadwal</button>
                                        <button x-show="isDeliveryBlocked && serviceability && !serviceability.scheduled_available" type="button" @click="fulfillment = 'pickup'" class="px-3 h-8 rounded-lg bg-white border border-rose-300 text-rose-900 text-xs font-bold cursor-pointer">Ambil di Gerai</button>
                                    </div>
                                </div>
                            </div>

                            <div class="text-xs">
                                <label class="block font-semibold text-[#171A18] mb-1.5">Detail Alamat &amp; Patokan</label>
                                <textarea name="shipping_address" rows="2" x-model="shippingAddress" :required="fulfillment === 'delivery'" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." class="w-full rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#1B6B42] transition"></textarea>
                            </div>

                            @if($zones->isNotEmpty())
                                <div>
                                    <div class="flex items-center justify-between mb-2 text-xs">
                                        <label class="font-semibold text-[#171A18]">Zona Pengiriman</label>
                                        <span class="text-[11px] text-[#58605B]" x-text="deliveryDistanceKm !== null ? ('Otomatis · ' + deliveryDistanceKm + ' km') : '{{ $store->city }}'"></span>
                                    </div>
                                    <div class="grid sm:grid-cols-3 gap-2.5">
                                        @foreach($zones as $z)
                                            <label
                                                class="p-3 rounded-xl border cursor-pointer transition block"
                                                :class="Number(zoneId) === {{ $z->id }} ? 'border-[#1B6B42] bg-[#EFF8F3]/60' : 'border-[#171A18]/12 hover:border-[#171A18]/25 bg-white'"
                                            >
                                                <input type="radio" name="delivery_zone_id" value="{{ $z->id }}" x-model.number="zoneId" class="sr-only">
                                                <div class="flex items-center justify-between gap-1 text-xs">
                                                    <span class="font-bold text-[#171A18]">{{ $z->name }}</span>
                                                    <span class="text-[11px] text-[#58605B]">{{ $z->distanceLabel() }}</span>
                                                </div>
                                                <div class="mt-1.5 flex items-center justify-between text-xs">
                                                    <span class="font-extrabold text-[#171A18] tabular-nums">Rp {{ number_format($z->delivery_fee, 0, ',', '.') }}</span>
                                                    <span class="text-[11px] text-[#58605B]">~{{ $z->estimated_minutes }} mnt</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- CARD 2: Pesanan & Pengiriman --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6 space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-extrabold text-[#171A18]">Pesanan ({{ $cart['count'] }} item)</h2>
                            <a href="{{ route('cart.index') }}" class="text-xs font-bold text-[#1B6B42] hover:underline">Ubah Keranjang</a>
                        </div>

                        @php
                            $itemCount = count($cart['items']);
                            $hasManyItems = $itemCount > 3;
                        @endphp
                        <div class="divide-y divide-[#171A18]/8 border-y border-[#171A18]/8" :class="showAllItems ? 'max-h-96 overflow-y-auto' : ''">
                            @foreach($cart['items'] as $idx => $item)
                                <div class="py-3 flex items-center gap-3.5" @if($idx >= 3) x-show="showAllItems" x-cloak @endif>
                                    <img src="{{ asset($item['product']->image ?? 'images/products/tomat.webp') }}" alt="{{ $item['product']->name }}" class="w-12 h-12 rounded-xl object-cover bg-[#F4F6F5] shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-bold text-[#171A18] truncate">{{ $item['product']->name }}</div>
                                        <div class="text-xs text-[#58605B] mt-0.5">{{ $item['unit'] }} · {{ $item['quantity'] }} × Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</div>
                                    </div>
                                    <div class="text-sm font-bold text-[#171A18] tabular-nums shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</div>
                                </div>
                            @endforeach
                        </div>

                        @if($hasManyItems)
                            <button
                                type="button"
                                @click="showAllItems = !showAllItems"
                                class="w-full py-2 rounded-xl border border-[#171A18]/10 hover:bg-[#F6F7F5] text-xs font-bold text-[#1B6B42] inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                            >
                                <span x-text="showAllItems ? 'Sembunyikan sebagian' : 'Lihat semua ({{ $itemCount }} produk)'"></span>
                                <x-lucide-chevron-down class="w-3.5 h-3.5 transition-transform duration-200" ::class="showAllItems ? 'rotate-180' : ''" />
                            </button>
                        @endif

                        {{-- Delivery Service & Courier Selector --}}
                        <div x-show="fulfillment === 'delivery'" class="space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#171A18]">Pilih Pengiriman</span>
                                <span x-show="optimizingDelivery" x-cloak class="text-xs font-semibold text-[#1B6B42]">Menghitung ongkir...</span>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 text-xs">
                                <button
                                    type="button"
                                    @click="deliveryService = 'instant'"
                                    :class="deliveryService === 'instant' ? (serviceability && !serviceability.instant_available ? 'border-rose-400 bg-rose-50 text-rose-900' : 'border-[#1B6B42] bg-[#EFF8F3]/60 text-[#135031]') : 'border-[#171A18]/12 bg-white text-[#171A18]'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer"
                                >
                                    <div class="font-bold">Instan</div>
                                    <div class="text-[11px] text-[#58605B] mt-0.5" x-text="serviceability && !serviceability.instant_available ? 'Maks. 20 km' : (deliveryService === 'instant' && activeCourier ? ('Tiba ' + activeCourier.eta_label) : '60–90 menit')"></div>
                                </button>
                                <button
                                    type="button"
                                    @click="deliveryService = 'scheduled'"
                                    :class="deliveryService === 'scheduled' ? (serviceability && !serviceability.scheduled_available ? 'border-rose-400 bg-rose-50 text-rose-900' : 'border-[#1B6B42] bg-[#EFF8F3]/60 text-[#135031]') : 'border-[#171A18]/12 bg-white text-[#171A18]'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer"
                                >
                                    <div class="font-bold">Terjadwal</div>
                                    <div class="text-[11px] text-[#58605B] mt-0.5" x-text="serviceability && !serviceability.scheduled_available ? 'Maks. 30 km' : 'Same-Day / Besok'"></div>
                                </button>
                            </div>

                            <template x-if="activeCourier">
                                <div class="rounded-xl border p-3.5 flex items-center justify-between gap-3" :class="activeCourier.serviceable === false ? 'border-rose-300 bg-rose-50/40' : 'border-[#171A18]/12 bg-[#FAFBF9]'">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-[#171A18]" x-text="activeCourier.service_name"></span>
                                            <span x-show="activeCourier.serviceable !== false" class="text-xs text-[#58605B]" x-text="'· ' + activeCourier.eta_label"></span>
                                            <span x-show="activeCourier.serviceable === false" x-cloak class="text-xs font-bold text-rose-700">· Di luar radius</span>
                                        </div>
                                        <div class="text-[11px] text-[#58605B] mt-0.5 truncate" x-text="(mlContext.distance_km || 3) + ' km · ' + (mlContext.weather_label || 'Cerah') + ' · ' + (mlContext.traffic_label || 'Lancar')"></div>
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <div class="text-right">
                                            <div x-show="activeCourier.free_delivery_subsidy > 0 && !activeCourier.is_free" x-cloak class="text-[10px] text-[#58605B] line-through tabular-nums" x-text="rupiah(activeCourier.raw_ml_fee)"></div>
                                            <div class="text-sm font-extrabold tabular-nums" :class="activeCourier.serviceable === false ? 'text-rose-700' : (activeCourier.is_free ? 'text-[#1B6B42]' : 'text-[#171A18]')" x-text="activeCourier.serviceable === false ? '—' : (activeCourier.is_free ? 'Gratis' : rupiah(activeCourier.optimized_fee))"></div>
                                        </div>
                                        <button type="button" @click="courierDrawerOpen = true" class="px-3 h-8 rounded-lg border border-[#171A18]/15 bg-white hover:border-[#1B6B42] text-xs font-bold text-[#171A18] hover:text-[#1B6B42] transition cursor-pointer">
                                            Ubah
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <div x-show="effectiveFreeMin > 0 && freeRemaining > 0 && (!activeCourier || activeCourier.serviceable !== false)" x-cloak class="text-xs text-[#58605B] flex items-center justify-between gap-3">
                                <span>Tambah <strong class="text-[#171A18]" x-text="rupiah(freeRemaining)"></strong> lagi untuk subsidi ongkir TaniExpress.</span>
                                <div class="w-24 h-1.5 rounded-full bg-[#171A18]/10 overflow-hidden shrink-0">
                                    <div class="h-full rounded-full bg-[#1B6B42]" :style="'width: ' + freeProgress + '%'"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Time Slot Picker --}}
                        <div>
                            <label class="block text-xs font-bold text-[#171A18] mb-2" x-text="fulfillment === 'pickup' ? 'Jam Ambil (WITA)' : 'Jadwal Pengantaran (WITA)'"></label>
                            <div class="grid sm:grid-cols-2 gap-2">
                                <template x-for="slot in currentSlots" :key="slot.value">
                                    <label
                                        class="px-3.5 py-2.5 rounded-xl border cursor-pointer transition flex items-center justify-between gap-2 text-xs bg-white"
                                        :class="selectedSlot === slot.value ? 'border-[#1B6B42] bg-[#EFF8F3]/60 font-bold text-[#135031]' : 'border-[#171A18]/12 hover:border-[#171A18]/25 text-[#171A18]'"
                                    >
                                        <div class="flex items-center gap-2 min-w-0">
                                            <input type="radio" name="delivery_slot" :value="slot.value" x-model="selectedSlot" class="accent-[#1B6B42]" required>
                                            <span class="truncate" x-text="slotDisplayLabel(slot)"></span>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#58605B] shrink-0" x-text="slot.badge"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        {{-- Note --}}
                        <div class="text-xs">
                            <label class="block font-semibold text-[#171A18] mb-1.5">Catatan (Opsional)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: titip di pos satpam" class="w-full h-10 rounded-xl border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3.5 text-sm outline-none focus:border-[#1B6B42] transition">
                        </div>
                    </div>

                    {{-- CARD 3: Metode Pembayaran --}}
                    <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6 space-y-4">
                        <h2 class="text-base font-extrabold text-[#171A18]">Metode Pembayaran</h2>
                        <x-payment-selector
                            :methods="$paymentMethods"
                            model="paymentMethod"
                            :include-cod="true"
                            :cod-max-amount="$codMaxAmount"
                            :midtrans-configured="$midtransConfigured"
                        />
                    </div>
                </div>

                {{-- RIGHT COLUMN: Sticky Ringkasan Belanja --}}
                <div class="lg:col-span-4 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-[#171A18]/8 p-5 sm:p-6 space-y-5">
                        {{-- Promo / Voucher Selector --}}
                        <div class="space-y-2.5">
                            <button
                                type="button"
                                @click="voucherDrawerOpen = true"
                                class="w-full rounded-xl border border-[#1B6B42]/25 bg-[#EFF8F3]/50 hover:bg-[#EFF8F3] px-3.5 py-3 flex items-center justify-between gap-3 transition cursor-pointer text-left"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <x-lucide-ticket-percent class="w-4 h-4 text-[#1B6B42] shrink-0" />
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-[#171A18] truncate" x-text="appliedVoucher ? ('Voucher ' + appliedVoucher.code + ' aktif') : 'Makin hemat pakai promo'"></div>
                                        <div class="text-[11px] font-semibold text-[#1B6B42] truncate" x-text="appliedVoucher ? ('Hemat ' + rupiah(appliedVoucher.discount)) : ('{{ count($availableVouchers) }} voucher tersedia')"></div>
                                    </div>
                                </div>
                                <x-lucide-chevron-right class="w-4 h-4 text-[#1B6B42] shrink-0" />
                            </button>

                            <template x-if="!appliedVoucher">
                                <div class="flex gap-1.5">
                                    <input
                                        type="text"
                                        x-model="voucherInput"
                                        @keydown.enter.prevent="applyVoucher()"
                                        placeholder="Masukkan kode promo"
                                        class="flex-1 h-9 rounded-lg border border-[#171A18]/12 bg-[#FAFAFA] focus:bg-white px-3 text-xs font-semibold uppercase outline-none focus:border-[#1B6B42]"
                                    >
                                    <button
                                        type="button"
                                        @click="applyVoucher()"
                                        :disabled="voucherLoading"
                                        class="px-3.5 h-9 rounded-lg bg-[#171A18] hover:bg-black text-white text-xs font-bold cursor-pointer transition shrink-0"
                                        x-text="voucherLoading ? '...' : 'Pakai'"
                                    ></button>
                                </div>
                            </template>

                            <template x-if="appliedVoucher">
                                <div class="flex items-center justify-between gap-2 text-xs px-0.5">
                                    <span class="text-[#58605B]">Kode: <strong class="font-mono text-[#135031]" x-text="appliedVoucher.code"></strong></span>
                                    <button type="button" @click="clearVoucher()" class="font-bold text-rose-600 hover:underline cursor-pointer">Lepas</button>
                                </div>
                            </template>

                            <div x-show="voucherError" x-cloak class="text-[11px] font-semibold text-rose-600" x-text="voucherError"></div>
                        </div>

                        <div class="pt-4 border-t border-[#171A18]/8 space-y-2.5">
                            <h2 class="text-sm font-extrabold text-[#171A18]">Ringkasan Belanja</h2>

                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between text-[#58605B]">
                                    <span x-text="itemSavings > 0 ? 'Total Harga Produk' : 'Total Harga ({{ $cart['count'] }} barang)'"></span>
                                    <span class="font-semibold text-[#171A18] tabular-nums" x-text="rupiah(itemSavings > 0 ? originalSubtotal : subtotal)"></span>
                                </div>
                                <div class="flex justify-between text-[#C8322B] font-semibold" x-show="itemSavings > 0" x-cloak>
                                    <span>Diskon Promo Katalog</span>
                                    <span class="tabular-nums" x-text="'− ' + rupiah(itemSavings)"></span>
                                </div>
                                <div class="flex justify-between text-[#58605B]">
                                    <span x-text="fulfillment === 'pickup' ? 'Ambil di Gerai' : 'Ongkos Kirim'"></span>
                                    <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums">
                                        <span x-show="fulfillment === 'delivery' && deliverySavings > 0" x-cloak class="text-[11px] text-[#58605B]/70 line-through" x-text="rupiah(baseDeliveryFee)"></span>
                                        <span :class="deliveryFee === 0 ? 'text-[#1B6B42]' : 'text-[#171A18]'" x-text="deliveryFee === 0 ? 'Gratis' : rupiah(deliveryFee)"></span>
                                    </span>
                                </div>
                                <div class="flex justify-between text-[#1B6B42] font-semibold" x-show="voucherDiscount > 0" x-cloak>
                                    <span x-text="'Voucher (' + (appliedVoucher?.code || '') + ')'"></span>
                                    <span class="tabular-nums" x-text="'− ' + rupiah(voucherDiscount)"></span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#171A18]/10 space-y-4">
                            <div class="flex items-baseline justify-between">
                                <span class="text-sm font-extrabold text-[#171A18]">Total Tagihan</span>
                                <span class="text-xl font-extrabold text-[#171A18] tabular-nums" x-text="rupiah(grandTotal)"></span>
                            </div>

                            <div x-show="totalSavings > 0" x-cloak class="text-xs font-semibold text-[#1B6B42]">
                                Hemat <span x-text="rupiah(totalSavings)"></span> pada pesanan ini
                            </div>

                            <button
                                type="submit"
                                :disabled="submitting || isDeliveryBlocked"
                                class="tk-btn w-full h-12 rounded-xl bg-[#1B6B42] hover:bg-[#135031] disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed text-white font-bold text-sm cursor-pointer inline-flex items-center justify-center gap-2"
                            >
                                <span x-text="isDeliveryBlocked ? 'Alamat di Luar Radius' : (submitting ? 'Memproses...' : 'Buat Pesanan')"></span>
                                <x-lucide-arrow-right x-show="!submitting && !isDeliveryBlocked" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- Mobile Sticky Pay Bar --}}
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#171A18]/12 px-4 py-3 flex items-center justify-between gap-3 shadow-xl">
            <div>
                <div class="text-[11px] text-[#58605B]">Total Tagihan</div>
                <div class="text-base font-extrabold text-[#D45218] tabular-nums" x-text="rupiah(grandTotal)"></div>
            </div>
            <button
                type="button"
                @click="document.getElementById('checkout-form')?.requestSubmit()"
                :disabled="submitting || isDeliveryBlocked"
                class="px-5 h-11 rounded-xl bg-[#1B6B42] disabled:bg-gray-300 disabled:text-gray-600 text-white text-xs font-extrabold cursor-pointer"
                x-text="isDeliveryBlocked ? 'Luar Radius' : (submitting ? 'Memproses...' : 'Buat Pesanan')"
            ></button>
        </div>

        {{-- Drawer: Pilih Kurir Pengiriman (TaniExpress Default + 3PL + ML Insights) --}}
        <x-ui.drawer show="courierDrawerOpen" title="Pilih Kurir Pengiriman" subtitle="Tarif & estimasi tiba dioptimasi berdasarkan jarak, cuaca, dan lalu lintas.">
            <div class="p-4 space-y-2.5">
                <div class="rounded-xl bg-[#F6F7F5] px-3.5 py-2.5 text-[11px] text-[#58605B] flex flex-wrap items-center gap-2">
                    <x-lucide-route class="w-3.5 h-3.5 text-[#1B6B42]" />
                    <span>Cuaca: <strong class="text-[#171A18]" x-text="mlContext.weather_label || 'Cerah'"></strong></span>
                    <span>·</span>
                    <span>Trafik: <strong class="text-[#171A18]" x-text="mlContext.traffic_label || 'Lancar'"></strong></span>
                    <span>·</span>
                    <span>Jarak: <strong class="text-[#171A18]" x-text="(mlContext.distance_km || 3) + ' km'"></strong></span>
                </div>

                <template x-for="c in couriers" :key="c.provider">
                    <button
                        type="button"
                        @click="selectCourier(c.provider)"
                        :disabled="c.serviceable === false"
                        :class="c.serviceable === false ? 'border-[#171A18]/10 bg-[#F7F8F7] opacity-65 cursor-not-allowed' : (courierProvider === c.provider ? 'border-[#1B6B42] bg-[#EFF8F3]/75 ring-2 ring-[#1B6B42]/15 cursor-pointer' : 'border-[#171A18]/12 bg-white hover:border-[#1B6B42]/45 cursor-pointer')"
                        class="w-full text-left p-4 rounded-2xl border-2 transition space-y-1.5"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-sm font-extrabold text-[#171A18]" x-text="c.service_name"></span>
                                    <span x-show="c.is_own_fleet" class="px-1.5 py-0.5 rounded bg-[#1B6B42] text-white text-[10px] font-extrabold">Default</span>
                                    <span x-show="c.recommended" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-extrabold">Pilihan Terbaik</span>
                                    <span x-show="c.serviceable === false" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-extrabold" x-text="'Maks. ' + c.max_radius_km + ' km'"></span>
                                </div>
                                <div class="text-[11px] text-[#58605B] mt-0.5" x-text="c.tagline"></div>
                                <div x-show="c.fee_breakdown && c.fee_breakdown.summary && c.serviceable !== false" class="text-[10px] text-[#58605B] mt-1" x-text="c.fee_breakdown?.summary"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <div x-show="c.free_delivery_subsidy > 0 && !c.is_free" class="text-[10px] text-[#58605B] line-through tabular-nums" x-text="rupiah(c.raw_ml_fee)"></div>
                                <div class="text-sm font-extrabold tabular-nums" :class="c.serviceable === false ? 'text-rose-700' : (c.is_free ? 'text-[#1B6B42]' : 'text-[#171A18]')" x-text="c.serviceable === false ? 'Luar Radius' : (c.is_free ? 'GRATIS' : rupiah(c.optimized_fee))"></div>
                                <div x-show="c.serviceable !== false" class="text-[11px] text-[#58605B]" x-text="c.eta_label"></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-[11px] pt-1.5 border-t border-[#171A18]/8">
                            <span :class="c.serviceable === false ? 'text-rose-700 font-semibold' : 'text-[#135031] font-semibold'" x-text="c.reason"></span>
                            <span x-show="c.serviceable !== false" class="text-[#58605B] shrink-0" x-text="'Segar ' + c.freshness_score + '/100'"></span>
                        </div>
                    </button>
                </template>
            </div>
        </x-ui.drawer>

        {{-- Drawer: Pilih Voucher / Promo (Authentic Perforated Coupon Tickets) --}}
        <x-ui.drawer show="voucherDrawerOpen" title="Pilih Voucher Promo" subtitle="Pilih kupon yang memenuhi syarat untuk diterapkan ke pesanan Anda.">
            <div class="p-4 space-y-3 bg-[#F6F7F5] min-h-full">
                <template x-for="v in availableVouchers" :key="v.code">
                    <div
                        class="tk-voucher-ticket relative flex rounded-xl border overflow-hidden bg-white transition"
                        :class="appliedVoucher && appliedVoucher.code === v.code ? 'border-[#1B6B42] ring-1 ring-[#1B6B42]/20' : (v.eligible ? 'border-[#171A18]/12' : 'border-[#171A18]/10 opacity-70')"
                    >
                        {{-- Left Colored Stub --}}
                        <div
                            class="w-[84px] shrink-0 px-2 py-3 text-white flex flex-col items-center justify-center text-center"
                            :class="!v.eligible ? 'bg-[#8A928D]' : (v.type === 'shipping' ? 'bg-[#1B6B42]' : (v.type === 'percent' ? 'bg-[#D45218]' : 'bg-[#135031]'))"
                        >
                            <span class="text-[10px] font-semibold opacity-90" x-text="v.type === 'shipping' ? 'Gratis Ongkir' : (v.type === 'percent' ? 'Diskon' : 'Potongan')"></span>
                            <span class="text-sm font-extrabold tabular-nums mt-0.5 leading-tight" x-text="v.type === 'percent' ? (v.value + '%') : ('Rp ' + Math.round((v.value || 0) / 1000) + 'rb')"></span>
                        </div>

                        {{-- Perforation Divider & Notches --}}
                        <div class="relative w-0 border-l border-dashed border-[#171A18]/15 shrink-0">
                            <span class="tk-coupon-notch-top -left-[7px] bg-[#F6F7F5]"></span>
                            <span class="tk-coupon-notch-bottom -left-[7px] bg-[#F6F7F5]"></span>
                        </div>

                        {{-- Coupon Details --}}
                        <div class="flex-1 min-w-0 p-3 flex flex-col justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-[#171A18] leading-snug" x-text="v.benefit_label"></div>
                                <div class="text-[11px] mt-0.5" :class="v.eligible ? 'text-[#58605B]' : 'text-amber-800 font-medium'" x-text="v.eligible ? ('Min. belanja ' + rupiah(v.min_subtotal) + (v.ends_at ? ' · s/d ' + v.ends_at : '')) : v.reason"></div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-dashed border-[#171A18]/10">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-mono text-[11px] font-bold text-[#58605B] truncate" x-text="v.code"></span>
                                    <template x-if="v.eligible && v.estimated_discount > 0">
                                        <span class="text-[11px] font-bold text-[#1B6B42] shrink-0" x-text="'Hemat ' + rupiah(v.estimated_discount)"></span>
                                    </template>
                                </div>
                                <button
                                    type="button"
                                    @click="applyVoucher(v.code)"
                                    :disabled="!v.eligible"
                                    :class="appliedVoucher && appliedVoucher.code === v.code ? 'bg-[#EFF8F3] text-[#135031] border border-[#1B6B42]/30' : (v.eligible ? 'bg-[#1B6B42] hover:bg-[#135031] text-white cursor-pointer' : 'bg-[#E5EAE7] text-[#58605B] cursor-not-allowed')"
                                    class="px-3 h-7 rounded-lg text-[11px] font-bold shrink-0 transition"
                                    x-text="appliedVoucher && appliedVoucher.code === v.code ? 'Dipakai' : (v.eligible ? 'Pakai' : 'Belum cukup')"
                                ></button>
                            </div>
                        </div>
                    </div>
                </template>

                <div x-show="availableVouchers.length === 0" x-cloak class="py-10 text-center text-xs text-[#58605B]">
                    Belum ada voucher aktif saat ini.
                </div>
            </div>
        </x-ui.drawer>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
@endpush
