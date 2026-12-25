<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MlServiceClient
{
    public function isEnabled(): bool
    {
        return (bool) config('services.ml.enabled', true) && config('services.ml.url') !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function health(): array
    {
        if (! $this->isEnabled()) {
            return ['status' => 'disabled'];
        }

        try {
            $res = $this->http()->get($this->url('/health'));
            if ($res->successful()) {
                return (array) $res->json();
            }
        } catch (Throwable) {
            // Fall through to offline status
        }

        return ['status' => 'offline'];
    }

    public function cacheVersion(): int
    {
        return (int) Cache::get('tk_ml_cache_version', 1);
    }

    public function bumpCacheVersion(): void
    {
        Cache::forever('tk_ml_cache_version', $this->cacheVersion() + 1);
    }

    /**
     * Requests pure ML delivery ETA percentiles & congestion delay multiplier from FastAPI
     * (`POST /v1/eta/predict`), falling back to deterministic local signals when offline.
     *
     * Pricing tariffs, courier catalog, subsidy caps, and UI copy stay exclusively in FulfillmentService.
     *
     * @param  array<string, mixed>  $payload
     * @return array{source: string, model_version: string, algorithm: string, prediction: array<string, mixed>, context: array<string, mixed>}
     */
    public function predictDeliverySignals(array $payload, bool $bypassCache = false): array
    {
        $cacheKey = 'tk_ml_eta_v'.$this->cacheVersion().'_'.md5(json_encode($payload));

        if (! $bypassCache && ($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        if ($this->isEnabled()) {
            try {
                $response = $this->http()->post($this->url('/v1/eta/predict'), $payload);
                if ($response->successful()) {
                    $data = (array) $response->json();
                    if (! empty($data['prediction']) && is_array($data['prediction']) && ! empty($data['context'])) {
                        $normalized = [
                            'source' => (string) ($data['source'] ?? 'ml-service'),
                            'model_version' => (string) ($data['model_version'] ?? '2.4.0'),
                            'algorithm' => (string) ($data['algorithm'] ?? 'Monotonic HistGradientBoostingRegressor'),
                            'prediction' => $data['prediction'],
                            'context' => $data['context'],
                        ];
                        Cache::put($cacheKey, $normalized, now()->addSeconds(120));

                        return $normalized;
                    }
                }
            } catch (Throwable $e) {
                Log::warning('ML ETA service unavailable, using deterministic fallback signals', ['error' => $e->getMessage()]);
            }
        }

        return $this->fallbackDeliverySignals($payload);
    }

    /**
     * Gets personalized or contextual product recommendations for an active store.
     *
     * @param  list<int>  $cartProductIds
     * @return Collection<int, array{product: Product, reason: string, score: float, signal: string}>
     */
    public function recommendProducts(
        ?Store $store,
        ?User $user,
        array $cartProductIds = [],
        ?int $currentProductId = null,
        string $mode = 'home',
        int $limit = 5
    ): Collection {
        $stockScope = fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0');
        $cleanCartIds = array_values(array_unique(array_map('intval', $cartProductIds)));

        $cacheKey = 'tk_ml_rec_v'.$this->cacheVersion().'_'.md5(json_encode([
            'store' => $store?->id,
            'user' => $user?->id,
            'cart' => $cleanCartIds,
            'current' => $currentProductId,
            'mode' => $mode,
            'limit' => $limit,
        ]));

        $ranked = Cache::get($cacheKey);
        $candidates = null;

        if (! is_array($ranked) || empty($ranked)) {
            $candidates = Product::query()
                ->with(['category', 'variants', 'storeStocks' => $stockScope])
                ->where('is_active', true)
                ->when($store, fn ($q) => $q->whereHas('storeStocks', fn ($sq) => $sq->where('store_id', $store->id)->where('is_available', true)->where('stock', '>', 0)))
                ->get()
                ->keyBy('id');

            if ($candidates->isEmpty()) {
                return collect();
            }

            $userHistoryIds = $user
                ? OrderItem::query()
                    ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('order_status', '!=', 'cancelled'))
                    ->whereNotNull('product_id')
                    ->latest()
                    ->limit(30)
                    ->pluck('product_id')
                    ->unique()
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all()
                : [];

            $payload = [
                'candidate_product_ids' => $candidates->keys()->map(fn ($id) => (int) $id)->values()->all(),
                'cart_product_ids' => $cleanCartIds,
                'user_history_ids' => $userHistoryIds,
                'current_product_id' => $currentProductId,
                'mode' => $mode,
                'limit' => $limit,
            ];

            $ranked = null;
            if ($this->isEnabled()) {
                try {
                    $response = $this->http()->post($this->url('/v1/recommendations'), $payload);
                    if ($response->successful()) {
                        $items = $response->json('items');
                        if (is_array($items) && ! empty($items)) {
                            $ranked = $items;
                        }
                    }
                } catch (Throwable $e) {
                    Log::warning('ML recommendation service unavailable, using local fallback', ['error' => $e->getMessage()]);
                }
            }

            if (! is_array($ranked) || empty($ranked)) {
                $ranked = $this->fallbackRecommendations($candidates, $cleanCartIds, $userHistoryIds, $currentProductId, $mode, $limit);
            }

            if (! empty($ranked)) {
                Cache::put($cacheKey, $ranked, now()->addMinutes(5));
            }
        } else {
            // Cache hit: hydrate ONLY the ranked product IDs instead of scanning the full catalog
            $rankedIds = collect($ranked)
                ->map(fn (array $entry): int => (int) ($entry['product_id'] ?? 0))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $candidates = Product::query()
                ->with(['category', 'variants', 'storeStocks' => $stockScope])
                ->whereIn('id', $rankedIds)
                ->where('is_active', true)
                ->when($store, fn ($q) => $q->whereHas('storeStocks', fn ($sq) => $sq->where('store_id', $store->id)->where('is_available', true)->where('stock', '>', 0)))
                ->get()
                ->keyBy('id');
        }

        return collect($ranked)
            ->map(function (array $entry) use ($candidates): ?array {
                $product = $candidates->get((int) ($entry['product_id'] ?? 0));
                if (! $product) {
                    return null;
                }

                $signal = (string) ($entry['signal'] ?? 'popular_store');

                return [
                    'product' => $product,
                    'signal' => $signal,
                    'reason' => (string) ($entry['reason'] ?? $this->reasonLabelForSignal($signal)),
                    'score' => (float) ($entry['score'] ?? 0.5),
                ];
            })
            ->filter()
            ->take($limit)
            ->values();
    }

    /**
     * Dispatches asynchronous background model training to FastAPI microservice (202 Accepted).
     *
     * @param  array<string, mixed>  $dataset
     */
    public function dispatchTraining(array $dataset): bool
    {
        return $this->dispatchTrainingWithReport($dataset)['ok'];
    }

    /**
     * Dispatches training and returns structured status for CLI & Admin diagnostics.
     *
     * @param  array<string, mixed>  $dataset
     * @return array{ok: bool, status: ?int, message: string, data: ?array<string, mixed>}
     */
    public function dispatchTrainingWithReport(array $dataset): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'status' => null,
                'message' => 'ML microservice dinonaktifkan (ML_SERVICE_ENABLED=false).',
                'data' => null,
            ];
        }

        $endpoint = $this->url('/v1/train');

        try {
            $response = $this->http(max(3.0, $this->timeout()))->post($endpoint, $dataset);
            $status = $response->status();

            if ($status === 202 || $response->successful()) {
                // Only bust cache immediately on synchronous 200; for async 202 let short 2–5 min TTL roll over
                // cleanly once background training finishes rather than repopulating cache with the old model.
                if ($status !== 202) {
                    $this->bumpCacheVersion();
                }

                return [
                    'ok' => true,
                    'status' => $status,
                    'message' => 'Payload pelatihan diterima oleh ml-service (202 Accepted) dan diproses secara asinkron.',
                    'data' => (array) $response->json(),
                ];
            }

            if ($status === 401) {
                return [
                    'ok' => false,
                    'status' => 401,
                    'message' => 'Autentikasi ditolak (HTTP 401). Pastikan ML_SERVICE_TOKEN di Laravel dan ml-service sama.',
                    'data' => null,
                ];
            }

            return [
                'ok' => false,
                'status' => $status,
                'message' => "ml-service merespons error HTTP {$status} di {$endpoint}.",
                'data' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('ML training dispatch failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => null,
                'message' => "Tidak dapat terhubung ke ml-service ({$endpoint}). Jalankan `php artisan ml:serve` di terminal terpisah lalu ulangi.",
                'data' => null,
            ];
        }
    }

    /**
     * Deterministic fallback signals when FastAPI ML service is offline.
     * Produces the exact same pure-signal contract as `POST /v1/eta/predict`.
     *
     * @param  array<string, mixed>  $payload
     * @return array{source: string, model_version: string, algorithm: string, prediction: array<string, mixed>, context: array<string, mixed>}
     */
    public function fallbackDeliverySignals(array $payload): array
    {
        $distanceKm = max(0.2, (float) ($payload['distance_km'] ?? 3.0));
        $routeDurationMin = isset($payload['route_duration_minutes']) && (float) $payload['route_duration_minutes'] > 0
            ? (float) $payload['route_duration_minutes']
            : null;
        $basketWeight = (float) ($payload['basket_weight_kg'] ?? 2.0);
        $storeLoad = (float) ($payload['store_load_index'] ?? 0.2);
        $weatherOverride = $payload['weather_override'] ?? null;

        $weatherMap = [
            'clear' => ['condition' => 'clear', 'label' => 'Cerah', 'rain_mm' => 0.0, 'rain_intensity' => 0.0, 'temperature_c' => 30.0],
            'cloudy' => ['condition' => 'cloudy', 'label' => 'Berawan', 'rain_mm' => 0.0, 'rain_intensity' => 0.1, 'temperature_c' => 28.5],
            'light_rain' => ['condition' => 'light_rain', 'label' => 'Hujan Ringan', 'rain_mm' => 2.4, 'rain_intensity' => 0.5, 'temperature_c' => 26.0],
            'heavy_rain' => ['condition' => 'heavy_rain', 'label' => 'Hujan Deras', 'rain_mm' => 9.8, 'rain_intensity' => 0.95, 'temperature_c' => 24.5],
        ];
        $weather = $weatherMap[$weatherOverride] ?? $weatherMap['clear'];

        $hourWita = isset($payload['hour_override'])
            ? (int) $payload['hour_override']
            : (app()->runningUnitTests() ? 10 : Carbon::now(FulfillmentService::TIMEZONE)->hour);

        $isPeak = ($hourWita >= 7 && $hourWita <= 9) || ($hourWita >= 16 && $hourWita <= 19);
        $trafficIdx = round(min(0.95, ($isPeak ? 0.78 : 0.35) + ($weather['rain_intensity'] * 0.15)), 2);
        $trafficLabel = $trafficIdx >= 0.75 ? 'Padat / Macet' : ($trafficIdx >= 0.48 ? 'Ramai Lancar' : 'Lancar');

        $delayMultiplier = round(
            min(
                1.65,
                1.0
                + ($weather['rain_intensity'] * 0.22)
                + max(0.0, ($trafficIdx - 0.65) * 0.45)
                + max(0.0, ($storeLoad - 0.55) * 0.15)
            ),
            4
        );

        $pickingMin = 10.0 + min(12.0, $basketWeight * 0.55) + ($storeLoad * 10.0);
        if ($routeDurationMin !== null) {
            $etaP50 = $pickingMin + ($routeDurationMin * $delayMultiplier);
            $etaSource = 'hybrid_osrm_fallback';
        } else {
            $etaP50 = $pickingMin + ($distanceKm * (2.2 + ($weather['rain_intensity'] * 0.7) + ($trafficIdx * 1.1)));
            $etaSource = 'deterministic_fallback';
        }

        $etaP50Int = (int) max(14, min(180, round($etaP50)));
        $etaP10Int = max(12, $etaP50Int - 6);
        $etaP90Int = min(195, $etaP50Int + 8);
        $baselineEta = (int) max(14, round($pickingMin + ($distanceKm * 2.5)));

        return [
            'source' => 'fallback',
            'model_version' => 'deterministic-fallback',
            'algorithm' => 'Deterministic Heuristic Fallback',
            'prediction' => [
                'eta_minutes' => $etaP50Int,
                'eta_p10_minutes' => $etaP10Int,
                'eta_p50_minutes' => $etaP50Int,
                'eta_p90_minutes' => $etaP90Int,
                'baseline_eta_minutes' => $baselineEta,
                'delay_multiplier' => $delayMultiplier,
                'eta_source' => $etaSource,
            ],
            'context' => [
                'distance_km' => round($distanceKm, 2),
                'route_duration_minutes' => $routeDurationMin,
                'weather' => $weather['condition'],
                'weather_label' => $weather['label'],
                'rain_mm' => $weather['rain_mm'],
                'rain_intensity' => $weather['rain_intensity'],
                'temperature_c' => $weather['temperature_c'],
                'weather_source' => $weatherOverride ? 'simulation' : 'fallback',
                'traffic_index' => $trafficIdx,
                'traffic_label' => $trafficLabel,
                'hour_wita' => $hourWita,
                'basket_weight_kg' => round($basketWeight, 2),
                'store_load_index' => round($storeLoad, 2),
            ],
        ];
    }

    /**
     * Lightweight SQL co-occurrence + category fallback when Python ML microservice is offline.
     *
     * @param  Collection<int, Product>  $candidates
     * @param  list<int>  $cartProductIds
     * @param  list<int>  $userHistoryIds
     * @return list<array{product_id: int, score: float, signal: string, reason: string}>
     */
    private function fallbackRecommendations(
        Collection $candidates,
        array $cartProductIds,
        array $userHistoryIds,
        ?int $currentProductId,
        string $mode,
        int $limit
    ): array {
        $excluded = array_unique(array_filter([...$cartProductIds, $currentProductId]));
        $anchors = array_values(array_unique(array_filter([$currentProductId, ...$cartProductIds])));

        $coocCounts = [];
        if (! empty($anchors)) {
            $orderIds = OrderItem::query()
                ->whereIn('product_id', $anchors)
                ->pluck('order_id')
                ->unique()
                ->take(100);

            if ($orderIds->isNotEmpty()) {
                $coocCounts = OrderItem::query()
                    ->whereIn('order_id', $orderIds)
                    ->whereNotNull('product_id')
                    ->whereNotIn('product_id', $excluded)
                    ->selectRaw('product_id, COUNT(*) as freq')
                    ->groupBy('product_id')
                    ->pluck('freq', 'product_id')
                    ->all();
            }
        }

        $currentProduct = $currentProductId ? $candidates->get($currentProductId) : null;
        $scored = [];

        foreach ($candidates as $product) {
            if (in_array($product->id, $excluded, true)) {
                continue;
            }

            $cooc = min(1.0, ((int) ($coocCounts[$product->id] ?? 0)) / 3.0);
            $sameCat = ($currentProduct && $currentProduct->category_id === $product->category_id) ? 0.6 : 0.0;
            $inHistory = in_array($product->id, $userHistoryIds, true) ? 0.5 : 0.0;
            $featured = $product->is_featured ? 0.2 : 0.05;

            $score = match ($mode) {
                'pdp_bundle', 'cart' => ($cooc * 0.65) + ($featured * 0.25) + ($inHistory * 0.10),
                'pdp_similar' => ($sameCat * 0.65) + ($cooc * 0.20) + ($featured * 0.15),
                default => ($inHistory * 0.40) + ($cooc * 0.30) + ($featured * 0.30),
            };

            $signal = match (true) {
                $cooc >= 0.33 => 'co_purchase',
                $inHistory > 0 => 'repeat_purchase',
                $sameCat > 0 => 'similar_content',
                default => 'popular_store',
            };

            $scored[] = [
                'product_id' => $product->id,
                'score' => round($score, 4),
                'signal' => $signal,
                'reason' => $this->reasonLabelForSignal($signal),
            ];
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    private function reasonLabelForSignal(string $signal): string
    {
        return match ($signal) {
            'co_purchase' => 'Sering dibeli bersama',
            'basket_complement' => 'Cocok melengkapi keranjangmu',
            'repeat_purchase' => 'Beli lagi kebutuhan rutinmu',
            'personalized_match' => 'Cocok dengan belanjamu',
            'similar_content' => 'Serupa di kategori ini',
            'new_arrival' => 'Produk segar terbaru di gerai ini',
            default => 'Populer di gerai ini',
        };
    }

    private function http(?float $timeout = null): PendingRequest
    {
        return Http::withHeaders($this->authHeaders())
            ->timeout($timeout ?? $this->timeout())
            ->acceptJson();
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        $token = (string) config('services.ml.token', '');

        return $token !== '' ? ['X-ML-Token' => $token] : [];
    }

    private function timeout(): float
    {
        return max(0.3, (float) config('services.ml.timeout', 1.5));
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.ml.url', 'http://127.0.0.1:8001'), '/').$path;
    }
}
