<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreDeliveryZone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeoRoutingService
{
    public const ROAD_TORTUOSITY_FACTOR = 1.28;

    private const USER_AGENT = 'TaniKitaApp/1.0 (cs@tanikita.id; Banjarbakula Delivery)';

    /**
     * Local Banjarbakula fallback landmarks when remote geocoders are unreachable.
     *
     * @var list<array{short_name: string, area: string, display_name: string, lat: float, lng: float}>
     */
    private const LOCAL_LANDMARKS = [
        ['short_name' => 'Jl. Brigjen H. Hasan Basri (Kayutangi)', 'area' => 'Banjarmasin Utara', 'display_name' => 'Jl. Brigjen H. Hasan Basri, Kayutangi, Banjarmasin Utara, Kalimantan Selatan', 'lat' => -3.2962, 'lng' => 114.5904],
        ['short_name' => 'Universitas Lambung Mangkurat (ULM)', 'area' => 'Banjarmasin Utara', 'display_name' => 'Universitas Lambung Mangkurat, Jl. Brigjen H. Hasan Basri, Pangeran, Banjarmasin Utara, Kalimantan Selatan', 'lat' => -3.2986, 'lng' => 114.5855],
        ['short_name' => 'Jl. Sultan Adam', 'area' => 'Banjarmasin Utara', 'display_name' => 'Jl. Sultan Adam, Sungai Miai, Banjarmasin Utara, Kalimantan Selatan', 'lat' => -3.3025, 'lng' => 114.6027],
        ['short_name' => 'Jl. Adhyaksa / Kayutangi', 'area' => 'Banjarmasin Utara', 'display_name' => 'Jl. Adhyaksa, Sungai Miai, Banjarmasin Utara, Kalimantan Selatan', 'lat' => -3.2952, 'lng' => 114.5948],
        ['short_name' => 'Jl. Jahri Saleh', 'area' => 'Banjarmasin Utara', 'display_name' => 'Jl. Jahri Saleh, Sungai Jingah, Banjarmasin Utara, Kalimantan Selatan', 'lat' => -3.3046, 'lng' => 114.6119],
        ['short_name' => 'Duta Mall Banjarmasin', 'area' => 'Banjarmasin Tengah', 'display_name' => 'Duta Mall Banjarmasin, Jl. A. Yani KM 2, Melayu, Banjarmasin Tengah, Kalimantan Selatan', 'lat' => -3.3245, 'lng' => 114.6033],
        ['short_name' => 'RSUD Ulin Banjarmasin', 'area' => 'Banjarmasin Tengah', 'display_name' => 'RSUD Ulin Banjarmasin, Jl. A. Yani KM 2,5, Sungai Baru, Banjarmasin Tengah, Kalimantan Selatan', 'lat' => -3.3237, 'lng' => 114.6009],
        ['short_name' => 'Jl. Lambung Mangkurat (Siring / Menara Pandang)', 'area' => 'Banjarmasin Tengah', 'display_name' => 'Jl. Lambung Mangkurat, Kertak Baru, Banjarmasin Tengah, Kalimantan Selatan', 'lat' => -3.3198, 'lng' => 114.5919],
        ['short_name' => 'Jl. Pangeran Antasari / Pasar Sentra Antasari', 'area' => 'Banjarmasin Tengah', 'display_name' => 'Jl. Pangeran Antasari, Pekapuran Laut, Banjarmasin Tengah, Kalimantan Selatan', 'lat' => -3.3266, 'lng' => 114.5974],
        ['short_name' => 'Jl. A. Yani KM 4,5 (Kebun Bunga)', 'area' => 'Banjarmasin Timur', 'display_name' => 'Jl. A. Yani KM 4,5, Kebun Bunga, Banjarmasin Timur, Kalimantan Selatan', 'lat' => -3.3364, 'lng' => 114.6147],
        ['short_name' => 'Jl. A. Yani KM 6 (Pemurus Luar)', 'area' => 'Banjarmasin Timur', 'display_name' => 'Jl. A. Yani KM 6, Pemurus Luar, Banjarmasin Timur, Kalimantan Selatan', 'lat' => -3.3477, 'lng' => 114.6251],
        ['short_name' => 'Jl. Pramuka', 'area' => 'Banjarmasin Timur', 'display_name' => 'Jl. Pramuka, Pemurus Luar, Banjarmasin Timur, Kalimantan Selatan', 'lat' => -3.3388, 'lng' => 114.6248],
        ['short_name' => 'Jl. Gatot Subroto', 'area' => 'Banjarmasin Timur', 'display_name' => 'Jl. Gatot Subroto, Kuripan, Banjarmasin Timur, Kalimantan Selatan', 'lat' => -3.3257, 'lng' => 114.6114],
        ['short_name' => 'Jl. Veteran Sungai Bilu', 'area' => 'Banjarmasin Timur', 'display_name' => 'Jl. Veteran, Sungai Bilu, Banjarmasin Timur, Kalimantan Selatan', 'lat' => -3.3204, 'lng' => 114.6056],
        ['short_name' => 'Komplek Bunyamin Permai', 'area' => 'Kertak Hanyar', 'display_name' => 'Komplek Bunyamin Permai, Jl. A. Yani KM 7, Kertak Hanyar, Kab. Banjar, Kalimantan Selatan', 'lat' => -3.3563, 'lng' => 114.6347],
        ['short_name' => 'CitraLand Banjarmasin', 'area' => 'Kertak Hanyar', 'display_name' => 'CitraLand Banjarmasin, Jl. A. Yani KM 7,8, Kertak Hanyar, Kab. Banjar, Kalimantan Selatan', 'lat' => -3.3621, 'lng' => 114.6409],
        ['short_name' => 'Jl. Sutoyo S / Teluk Dalam', 'area' => 'Banjarmasin Barat', 'display_name' => 'Jl. Sutoyo S, Teluk Dalam, Banjarmasin Barat, Kalimantan Selatan', 'lat' => -3.3248, 'lng' => 114.5768],
        ['short_name' => 'Jl. Belitung Darat', 'area' => 'Banjarmasin Barat', 'display_name' => 'Jl. Belitung Darat, Belitung Selatan, Banjarmasin Barat, Kalimantan Selatan', 'lat' => -3.3143, 'lng' => 114.5818],
        ['short_name' => 'Jl. Kelayan / Pekapuran Raya', 'area' => 'Banjarmasin Selatan', 'display_name' => 'Jl. Kelayan A, Kelayan Dalam, Banjarmasin Selatan, Kalimantan Selatan', 'lat' => -3.3372, 'lng' => 114.5979],
        ['short_name' => 'Jl. Gubernur Soebardjo / Lingkar Selatan', 'area' => 'Banjarmasin Selatan', 'display_name' => 'Jl. Gubernur Soebardjo, Basirih Selatan, Banjarmasin Selatan, Kalimantan Selatan', 'lat' => -3.3568, 'lng' => 114.5931],
        ['short_name' => 'Handil Bakti (Alalak)', 'area' => 'Barito Kuala', 'display_name' => 'Jl. Trans Kalimantan, Handil Bakti, Kec. Alalak, Barito Kuala, Kalimantan Selatan', 'lat' => -3.2665, 'lng' => 114.6152],
        ['short_name' => 'Jl. A. Yani Gambut', 'area' => 'Kab. Banjar', 'display_name' => 'Jl. A. Yani KM 14, Gambut, Kab. Banjar, Kalimantan Selatan', 'lat' => -3.4081, 'lng' => 114.6852],
        ['short_name' => 'Bandara Syamsudin Noor / Landasan Ulin', 'area' => 'Banjarbaru', 'display_name' => 'Bandara Internasional Syamsudin Noor, Landasan Ulin, Kota Banjarbaru, Kalimantan Selatan', 'lat' => -3.4408, 'lng' => 114.7541],
        ['short_name' => 'Q Mall Banjarbaru', 'area' => 'Banjarbaru Utara', 'display_name' => 'Q Mall Banjarbaru, Jl. A. Yani KM 36,8, Komet, Banjarbaru Utara, Kalimantan Selatan', 'lat' => -3.4414, 'lng' => 114.8442],
        ['short_name' => 'Jl. Panglima Batur / Lapangan Murjani', 'area' => 'Banjarbaru Selatan', 'display_name' => 'Jl. Panglima Batur, Loktabat Utara, Kota Banjarbaru, Kalimantan Selatan', 'lat' => -3.4426, 'lng' => 114.8325],
        ['short_name' => 'Jl. Sekumpul Martapura', 'area' => 'Martapura, Kab. Banjar', 'display_name' => 'Jl. Sekumpul, Martapura, Kab. Banjar, Kalimantan Selatan', 'lat' => -3.4148, 'lng' => 114.8492],
        ['short_name' => 'Jl. A. Yani Pelaihari', 'area' => 'Tanah Laut', 'display_name' => 'Jl. A. Yani, Pelaihari, Kab. Tanah Laut, Kalimantan Selatan', 'lat' => -3.7995, 'lng' => 114.7745],
    ];

    public function hasGoogleMapsKey(): bool
    {
        return trim((string) config('services.google_maps.api_key', '')) !== '';
    }

    /**
     * Autocomplete Indonesian addresses biased toward Kalimantan Selatan / Banjarbakula.
     * Uses Google Places API when GOOGLE_MAPS_API_KEY is configured, otherwise Photon + Nominatim
     * with local Banjarbakula fallback. Never caches empty results.
     *
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    public function searchAddress(string $query, ?Store $nearStore = null): array
    {
        $clean = trim($query);
        if (mb_strlen($clean) < 2) {
            return [];
        }

        $mode = $this->hasGoogleMapsKey() ? 'gmaps' : 'open';
        $cacheKey = 'tk_geo_search_v2_'.$mode.'_'.md5(mb_strtolower($clean).'|'.($nearStore?->city ?? 'kalsel'));

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        $results = [];

        if ($this->hasGoogleMapsKey()) {
            $results = $this->queryGooglePlaces($clean, $nearStore);
        }

        if (empty($results)) {
            $localMatches = $this->searchLocalLandmarks($clean);
            $photon = $this->queryPhoton($clean, $nearStore);
            $nominatim = count($photon) < 4 ? $this->queryNominatim($clean, $nearStore) : [];
            $results = $this->mergeAndDeduplicateResults($localMatches, $this->mergeAndDeduplicateResults($photon, $nominatim));
        }

        if (! empty($results)) {
            // Only cache if we got at least one live remote result (or Google result)
            $hasRemote = collect($results)->contains(fn (array $r): bool => ($r['source'] ?? '') !== 'local');
            if ($hasRemote) {
                Cache::put($cacheKey, $results, now()->addHours(12));
            }

            return $results;
        }

        return [];
    }

    /**
     * Reverse geocodes coordinates to a readable Indonesian street address.
     * Never caches fallback-only responses.
     *
     * @return array{address: string, short_name: string, area: string, lat: float, lng: float, source: string}
     */
    public function reverseGeocode(float $lat, float $lng): array
    {
        $roundedLat = round($lat, 4);
        $roundedLng = round($lng, 4);
        $mode = $this->hasGoogleMapsKey() ? 'gmaps' : 'open';
        $cacheKey = "tk_geo_rev_v2_{$mode}_{$roundedLat}_{$roundedLng}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['address'])) {
            return $cached;
        }

        if ($this->hasGoogleMapsKey()) {
            $google = $this->reverseWithGoogle($lat, $lng);
            if ($google !== null) {
                Cache::put($cacheKey, $google, now()->addHours(24));

                return $google;
            }
        }

        $nominatim = $this->reverseWithNominatim($lat, $lng);
        if ($nominatim !== null) {
            Cache::put($cacheKey, $nominatim, now()->addHours(24));

            return $nominatim;
        }

        $nearest = $this->nearestLandmark($lat, $lng);

        return [
            'address' => $nearest
                ? "Sekitar {$nearest['short_name']}, {$nearest['area']}"
                : sprintf('Titik Lokasi (%.5f, %.5f), Kalimantan Selatan', $lat, $lng),
            'short_name' => $nearest['short_name'] ?? 'Titik Pin Manual',
            'area' => $nearest['area'] ?? 'Kalimantan Selatan',
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'source' => 'fallback',
        ];
    }

    /**
     * Estimates real turn-by-turn road distance, road-following polyline, matching delivery zone,
     * and coverage check between an active TaniKita store and a customer delivery pinpoint.
     *
     * @return array<string, mixed>
     */
    public function estimateRoute(Store $store, float $destLat, float $destLng): array
    {
        $fromLat = (float) ($store->latitude ?? -3.3194);
        $fromLng = (float) ($store->longitude ?? 114.5908);

        $straightKm = $this->haversineKm($fromLat, $fromLng, $destLat, $destLng);
        $route = $this->fetchRoadRoute($fromLat, $fromLng, $destLat, $destLng, $straightKm);

        $distanceKm = (float) $route['distance_km'];
        $zones = $store->activeDeliveryZones()->get();
        $matchedZone = $this->matchZoneForDistance($zones, $distanceKm);

        $maxCoverage = max(10, (int) ($store->coverage_radius_km ?? 15));
        $withinCoverage = $distanceKm <= $maxCoverage;

        $nearestStorePayload = null;
        if (! $withinCoverage || $distanceKm > 5.0) {
            $nearest = Store::query()
                ->where('is_active', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get()
                ->map(function (Store $candidate) use ($destLat, $destLng): array {
                    $dist = round($this->haversineKm((float) $candidate->latitude, (float) $candidate->longitude, $destLat, $destLng) * self::ROAD_TORTUOSITY_FACTOR, 2);

                    return ['store' => $candidate, 'distance_km' => $dist];
                })
                ->sortBy('distance_km')
                ->first();

            if ($nearest && $nearest['store']->id !== $store->id && $distanceKm > $nearest['distance_km'] + 1.0) {
                $nearestStorePayload = [
                    'id' => $nearest['store']->id,
                    'name' => $nearest['store']->name,
                    'city' => $nearest['store']->city,
                    'distance_km' => $nearest['distance_km'],
                ];
            }
        }

        return [
            'store_id' => $store->id,
            'store_name' => $store->name,
            'from' => ['lat' => $fromLat, 'lng' => $fromLng],
            'to' => ['lat' => round($destLat, 7), 'lng' => round($destLng, 7)],
            'straight_distance_km' => round($straightKm, 2),
            'distance_km' => $distanceKm,
            'duration_minutes' => (int) $route['duration_minutes'],
            'route_source' => $route['source'],
            'geometry' => $route['geometry'],
            'matched_zone_id' => $matchedZone?->id,
            'matched_zone_name' => $matchedZone?->name,
            'within_coverage' => $withinCoverage,
            'coverage_radius_km' => $maxCoverage,
            'nearest_store' => $nearestStorePayload,
        ];
    }

    /**
     * @param  Collection<int, StoreDeliveryZone>  $zones
     */
    public function matchZoneForDistance($zones, float $distanceKm): ?StoreDeliveryZone
    {
        if ($zones->isEmpty()) {
            return null;
        }

        $exact = $zones->first(
            fn (StoreDeliveryZone $z): bool => $distanceKm >= (float) $z->min_distance_km && $distanceKm <= (float) $z->max_distance_km
        );

        if ($exact) {
            return $exact;
        }

        if ($distanceKm < (float) $zones->first()->min_distance_km) {
            return $zones->first();
        }

        return $zones->sortByDesc('max_distance_km')->first();
    }

    public function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt(max(0.0, $a))));
    }

    /**
     * Decodes a Google Maps encoded polyline string into a list of [lat, lng] coordinates.
     *
     * @return list<array{0: float, 1: float}>
     */
    public function decodeGooglePolyline(string $encoded): array
    {
        $length = strlen($encoded);
        $index = 0;
        $lat = 0;
        $lng = 0;
        $points = [];

        while ($index < $length) {
            $result = 0;
            $shift = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $length);
            $dLat = (($result & 1) !== 0) ? ~($result >> 1) : ($result >> 1);
            $lat += $dLat;

            if ($index >= $length) {
                break;
            }

            $result = 0;
            $shift = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $length);
            $dLng = (($result & 1) !== 0) ? ~($result >> 1) : ($result >> 1);
            $lng += $dLng;

            $points[] = [round($lat / 1e5, 6), round($lng / 1e5, 6)];
        }

        return $points;
    }

    /**
     * Builds an HTTP client with valid TLS CA certificate bundle resolution so HTTPS calls
     * succeed cleanly on Windows PHP installations where php.ini curl.cainfo is unset.
     */
    private function httpClient(float $timeout = 5.0): PendingRequest
    {
        $client = Http::withHeaders([
            'User-Agent' => self::USER_AGENT,
            'Accept-Language' => 'id,en;q=0.5',
        ])
            ->connectTimeout(min(3.0, $timeout))
            ->timeout($timeout)
            ->acceptJson();

        $caBundle = $this->resolveCaBundle();
        if ($caBundle !== null) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }

        return $client;
    }

    private function resolveCaBundle(): ?string
    {
        $configuredIni = (string) (ini_get('curl.cainfo') ?: ini_get('openssl.cafile') ?: '');
        if ($configuredIni !== '' && is_file($configuredIni)) {
            return null;
        }

        $candidates = array_filter([
            (string) config('services.geo.ca_bundle', ''),
            base_path('vendor/midtrans/midtrans-php/data/cacert.pem'),
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function queryGooglePlaces(string $query, ?Store $nearStore): array
    {
        $apiKey = (string) config('services.google_maps.api_key', '');
        if ($apiKey === '') {
            return [];
        }

        $lat = (float) ($nearStore?->latitude ?? -3.3194);
        $lng = (float) ($nearStore?->longitude ?? 114.5908);
        $searchQuery = $this->biasQueryToRegion($query, $nearStore);

        try {
            $response = $this->httpClient(5.0)->get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
                'query' => $searchQuery,
                'location' => "{$lat},{$lng}",
                'radius' => 35000,
                'language' => 'id',
                'region' => 'id',
                'key' => $apiKey,
            ]);

            if (! $response->successful() || $response->json('status') !== 'OK') {
                return [];
            }

            $rows = (array) $response->json('results', []);

            return collect($rows)
                ->take(6)
                ->map(function (array $row): array {
                    $loc = (array) ($row['geometry']['location'] ?? []);
                    $name = (string) ($row['name'] ?? '');
                    $formatted = (string) ($row['formatted_address'] ?? $name);

                    return [
                        'display_name' => $name !== '' && ! str_starts_with(mb_strtolower($formatted), mb_strtolower($name))
                            ? "{$name}, {$formatted}"
                            : $formatted,
                        'short_name' => $name !== '' ? $name : $formatted,
                        'area' => $formatted,
                        'lat' => round((float) ($loc['lat'] ?? 0), 7),
                        'lng' => round((float) ($loc['lng'] ?? 0), 7),
                        'source' => 'google',
                    ];
                })
                ->filter(fn (array $item): bool => $item['lat'] !== 0.0 && $item['lng'] !== 0.0)
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Photon (by Komoot) provides fast, typo-tolerant real-time autocomplete biased around the active store.
     *
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function queryPhoton(string $query, ?Store $nearStore): array
    {
        $lat = (float) ($nearStore?->latitude ?? -3.3194);
        $lng = (float) ($nearStore?->longitude ?? 114.5908);

        // Pass the user's raw query first with Kalsel bbox + store lat/lon bias so Photon
        // ranks exact street/POI matches instead of matching the appended city name.
        $results = $this->runPhotonRequest($query, $lat, $lng);
        if (! empty($results)) {
            return $results;
        }

        $biased = $this->biasQueryToRegion($query, $nearStore);
        if ($biased !== $query) {
            return $this->runPhotonRequest($biased, $lat, $lng);
        }

        return [];
    }

    /**
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function runPhotonRequest(string $q, float $lat, float $lng): array
    {
        try {
            $response = $this->httpClient(4.5)->get('https://photon.komoot.io/api/', [
                'q' => $q,
                'lat' => $lat,
                'lon' => $lng,
                'limit' => 6,
                'bbox' => '114.10,-4.15,115.70,-2.50',
            ]);

            if (! $response->successful()) {
                return [];
            }

            $features = $response->json('features');
            if (! is_array($features)) {
                return [];
            }

            return collect($features)
                ->map(function (array $feature): array {
                    $props = (array) ($feature['properties'] ?? []);
                    $coords = (array) ($feature['geometry']['coordinates'] ?? [0, 0]);
                    $name = (string) ($props['name'] ?? '');
                    $street = (string) ($props['street'] ?? '');
                    $house = (string) ($props['housenumber'] ?? '');
                    $district = (string) ($props['district'] ?? $props['locality'] ?? '');
                    $city = (string) ($props['city'] ?? $props['county'] ?? $props['state'] ?? 'Kalimantan Selatan');

                    $streetFull = trim($street.($house !== '' ? " No. {$house}" : ''));
                    $short = $name !== '' ? $name : ($streetFull !== '' ? $streetFull : ($district !== '' ? $district : $city));
                    $parts = array_values(array_unique(array_filter([
                        $name !== '' ? $name : null,
                        $streetFull !== '' && mb_strtolower($streetFull) !== mb_strtolower($name) ? $streetFull : null,
                        $district !== '' ? $district : null,
                        $city !== '' ? $city : null,
                    ])));

                    return [
                        'display_name' => implode(', ', $parts) ?: $short,
                        'short_name' => $short,
                        'area' => implode(', ', array_values(array_filter([$district, $city]))) ?: 'Kalimantan Selatan',
                        'lat' => round((float) ($coords[1] ?? 0), 7),
                        'lng' => round((float) ($coords[0] ?? 0), 7),
                        'source' => 'photon',
                    ];
                })
                ->filter(fn (array $item): bool => $item['lat'] !== 0.0 && $item['lng'] !== 0.0)
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function queryNominatim(string $query, ?Store $nearStore): array
    {
        $searchQuery = $this->biasQueryToRegion($query, $nearStore);

        try {
            $response = $this->httpClient(5.0)->get('https://nominatim.openstreetmap.org/search', [
                'q' => $searchQuery,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => 6,
                'countrycodes' => 'id',
                'viewbox' => '114.25,-3.90,115.40,-2.85',
                'bounded' => 0,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $rows = $response->json();
            if (! is_array($rows)) {
                return [];
            }

            return collect($rows)
                ->map(function (array $row): array {
                    $addr = (array) ($row['address'] ?? []);
                    $road = $addr['road'] ?? $row['name'] ?? null;
                    $suburb = $addr['suburb'] ?? $addr['village'] ?? $addr['city_district'] ?? null;
                    $city = $addr['city'] ?? $addr['town'] ?? $addr['county'] ?? $addr['municipality'] ?? 'Kalimantan Selatan';

                    $short = $road ?: ($suburb ?: (string) ($row['display_name'] ?? ''));
                    $area = implode(', ', array_values(array_filter([$suburb, $city])));

                    return [
                        'display_name' => (string) ($row['display_name'] ?? $short),
                        'short_name' => (string) $short,
                        'area' => $area !== '' ? $area : 'Kalimantan Selatan',
                        'lat' => round((float) ($row['lat'] ?? 0), 7),
                        'lng' => round((float) ($row['lon'] ?? 0), 7),
                        'source' => 'nominatim',
                    ];
                })
                ->filter(fn (array $item): bool => $item['lat'] !== 0.0 && $item['lng'] !== 0.0)
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return ?array{address: string, short_name: string, area: string, lat: float, lng: float, source: string}
     */
    private function reverseWithGoogle(float $lat, float $lng): ?array
    {
        $apiKey = (string) config('services.google_maps.api_key', '');
        if ($apiKey === '') {
            return null;
        }

        try {
            $response = $this->httpClient(5.0)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => "{$lat},{$lng}",
                'language' => 'id',
                'key' => $apiKey,
            ]);

            if (! $response->successful() || $response->json('status') !== 'OK') {
                return null;
            }

            $first = (array) ($response->json('results.0') ?? []);
            $formatted = (string) ($first['formatted_address'] ?? '');
            if ($formatted === '') {
                return null;
            }

            $parts = array_map('trim', explode(',', $formatted));

            return [
                'address' => $formatted,
                'short_name' => $parts[0] ?? $formatted,
                'area' => implode(', ', array_slice($parts, 1, 2)) ?: 'Kalimantan Selatan',
                'lat' => round($lat, 7),
                'lng' => round($lng, 7),
                'source' => 'google',
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return ?array{address: string, short_name: string, area: string, lat: float, lng: float, source: string}
     */
    private function reverseWithNominatim(float $lat, float $lng): ?array
    {
        try {
            $response = $this->httpClient(5.0)->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'zoom' => 18,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $data = (array) $response->json();
            if (empty($data['display_name']) && empty($data['address'])) {
                return null;
            }

            $addr = (array) ($data['address'] ?? []);
            $road = $addr['road'] ?? $addr['pedestrian'] ?? $addr['neighbourhood'] ?? $addr['hamlet'] ?? null;
            $house = $addr['house_number'] ?? null;
            $suburb = $addr['suburb'] ?? $addr['village'] ?? $addr['city_district'] ?? null;
            $city = $addr['city'] ?? $addr['town'] ?? $addr['county'] ?? $addr['municipality'] ?? 'Kalimantan Selatan';

            $parts = array_values(array_filter([
                $road ? trim($road.($house ? " No. {$house}" : '')) : null,
                $suburb,
                $city,
            ]));

            $formatted = ! empty($parts)
                ? implode(', ', $parts)
                : (string) ($data['display_name'] ?? sprintf('Titik %.5f, %.5f', $lat, $lng));

            return [
                'address' => $formatted,
                'short_name' => $road ?: ($suburb ?: $city),
                'area' => implode(', ', array_values(array_filter([$suburb, $city]))),
                'lat' => round($lat, 7),
                'lng' => round($lng, 7),
                'source' => 'nominatim',
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fetches real turn-by-turn road route (Google Directions API when key is configured,
     * otherwise OSRM full-geometry driving route). Never caches fallback straight-line estimates.
     *
     * @return array{distance_km: float, duration_minutes: int, source: string, geometry: list<array{0: float, 1: float}>}
     */
    private function fetchRoadRoute(float $fromLat, float $fromLng, float $toLat, float $toLng, float $straightKm): array
    {
        $mode = $this->hasGoogleMapsKey() ? 'gmaps' : 'osrm';
        $cacheKey = sprintf('tk_route_v2_%s_%.4f_%.4f_%.4f_%.4f', $mode, $fromLat, $fromLng, $toLat, $toLng);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && in_array($cached['source'] ?? '', ['google', 'osrm'], true)) {
            return $cached;
        }

        if ($this->hasGoogleMapsKey()) {
            $google = $this->fetchGoogleDirectionsRoute($fromLat, $fromLng, $toLat, $toLng);
            if ($google !== null) {
                Cache::put($cacheKey, $google, now()->addMinutes(30));

                return $google;
            }
        }

        $osrm = $this->fetchOsrmRoute($fromLat, $fromLng, $toLat, $toLng);
        if ($osrm !== null) {
            Cache::put($cacheKey, $osrm, now()->addMinutes(30));

            return $osrm;
        }

        $roadKm = max(0.4, round($straightKm * self::ROAD_TORTUOSITY_FACTOR, 2));

        return [
            'distance_km' => $roadKm,
            'duration_minutes' => max(8, (int) round($roadKm * 3.1)),
            'source' => 'haversine',
            'geometry' => [[$fromLat, $fromLng], [$toLat, $toLng]],
        ];
    }

    /**
     * @return ?array{distance_km: float, duration_minutes: int, source: string, geometry: list<array{0: float, 1: float}>}
     */
    private function fetchGoogleDirectionsRoute(float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
    {
        $apiKey = (string) config('services.google_maps.api_key', '');
        if ($apiKey === '') {
            return null;
        }

        try {
            $response = $this->httpClient(5.5)->get('https://maps.googleapis.com/maps/api/directions/json', [
                'origin' => "{$fromLat},{$fromLng}",
                'destination' => "{$toLat},{$toLng}",
                'mode' => 'driving',
                'departure_time' => 'now',
                'language' => 'id',
                'region' => 'id',
                'key' => $apiKey,
            ]);

            if (! $response->successful() || $response->json('status') !== 'OK') {
                return null;
            }

            $route = $response->json('routes.0');
            $leg = is_array($route) ? ($route['legs'][0] ?? null) : null;
            if (! is_array($route) || ! is_array($leg) || ! isset($leg['distance']['value'])) {
                return null;
            }

            $distKm = max(0.3, round(((float) $leg['distance']['value']) / 1000.0, 2));
            $durSec = (float) ($leg['duration_in_traffic']['value'] ?? $leg['duration']['value'] ?? ($distKm * 180));
            $durMin = max(5, (int) round($durSec / 60.0));

            // Prefer detailed step-level polylines so curves match roads tightly
            $latLngs = [];
            foreach ((array) ($leg['steps'] ?? []) as $step) {
                $stepEncoded = (string) ($step['polyline']['points'] ?? '');
                if ($stepEncoded !== '') {
                    foreach ($this->decodeGooglePolyline($stepEncoded) as $pt) {
                        $latLngs[] = $pt;
                    }
                }
            }

            if (empty($latLngs)) {
                $overview = (string) ($route['overview_polyline']['points'] ?? '');
                if ($overview !== '') {
                    $latLngs = $this->decodeGooglePolyline($overview);
                }
            }

            return [
                'distance_km' => $distKm,
                'duration_minutes' => $durMin,
                'source' => 'google',
                'geometry' => ! empty($latLngs) ? $latLngs : [[$fromLat, $fromLng], [$toLat, $toLng]],
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return ?array{distance_km: float, duration_minutes: int, source: string, geometry: list<array{0: float, 1: float}>}
     */
    private function fetchOsrmRoute(float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
    {
        try {
            $url = sprintf(
                'https://router.project-osrm.org/route/v1/driving/%.6f,%.6f;%.6f,%.6f',
                $fromLng,
                $fromLat,
                $toLng,
                $toLat
            );

            $response = $this->httpClient(6.0)->get($url, [
                'overview' => 'full',
                'geometries' => 'geojson',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $route = $response->json('routes.0');
            if (! is_array($route) || ! isset($route['distance'])) {
                return null;
            }

            $distKm = max(0.3, round(((float) $route['distance']) / 1000.0, 2));
            $durMin = max(5, (int) round(((float) ($route['duration'] ?? ($distKm * 180))) / 60.0));
            $coords = (array) ($route['geometry']['coordinates'] ?? []);
            $latLngs = collect($coords)
                ->filter(fn ($pair) => is_array($pair) && count($pair) >= 2)
                ->map(fn ($pair) => [round((float) $pair[1], 6), round((float) $pair[0], 6)])
                ->values()
                ->all();

            return [
                'distance_km' => $distKm,
                'duration_minutes' => $durMin,
                'source' => 'osrm',
                'geometry' => ! empty($latLngs) ? $latLngs : [[$fromLat, $fromLng], [$toLat, $toLng]],
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function biasQueryToRegion(string $query, ?Store $nearStore): string
    {
        return preg_match('/banjarmasin|banjarbaru|martapura|pelaihari|kalimantan|kalsel|marabahan|gambut|alalak|kertak hanyar|handil bakti/i', $query)
            ? $query
            : "{$query}, ".($nearStore?->city ?: 'Banjarmasin').', Kalimantan Selatan';
    }

    /**
     * @param  list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>  $primary
     * @param  list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>  $secondary
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function mergeAndDeduplicateResults(array $primary, array $secondary): array
    {
        $merged = [];
        foreach ([...$primary, ...$secondary] as $item) {
            $isDuplicate = false;
            foreach ($merged as $existing) {
                $sameCoord = abs($existing['lat'] - $item['lat']) < 0.0004 && abs($existing['lng'] - $item['lng']) < 0.0004;
                $sameLabel = mb_strtolower($existing['short_name']) === mb_strtolower($item['short_name']);
                if ($sameCoord && $sameLabel) {
                    $isDuplicate = true;
                    break;
                }
            }
            if (! $isDuplicate) {
                $merged[] = $item;
            }
            if (count($merged) >= 6) {
                break;
            }
        }

        return $merged;
    }

    /**
     * @return list<array{display_name: string, short_name: string, area: string, lat: float, lng: float, source: string}>
     */
    private function searchLocalLandmarks(string $query): array
    {
        $needle = mb_strtolower($query);

        return collect(self::LOCAL_LANDMARKS)
            ->filter(fn (array $lm): bool => str_contains(mb_strtolower($lm['display_name'].' '.$lm['short_name'].' '.$lm['area']), $needle))
            ->take(6)
            ->map(fn (array $lm): array => [...$lm, 'source' => 'local'])
            ->values()
            ->all();
    }

    /**
     * @return ?array{short_name: string, area: string, display_name: string, lat: float, lng: float}
     */
    private function nearestLandmark(float $lat, float $lng): ?array
    {
        $best = null;
        $bestDist = 99999.0;

        foreach (self::LOCAL_LANDMARKS as $lm) {
            $d = $this->haversineKm($lat, $lng, $lm['lat'], $lm['lng']);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best = $lm;
            }
        }

        return $best;
    }
}
