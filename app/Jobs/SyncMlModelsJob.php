<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Product;
use App\Services\MlServiceClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncMlModelsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 30;

    public function handle(MlServiceClient $mlClient): void
    {
        $report = $mlClient->dispatchTrainingWithReport(self::buildDataset());

        if (! $report['ok']) {
            logger()->warning('SyncMlModelsJob tidak dapat melatih ml-service', [
                'status' => $report['status'],
                'message' => $report['message'],
            ]);
        }
    }

    /**
     * Builds compact training dataset from active catalog & verified completed orders.
     * Delivery records strictly require observed `actual_delivery_minutes` to avoid
     * training the ETA regressor on its own historical predictions.
     *
     * @return array{products: list<array<string, mixed>>, baskets: list<list<int>>, delivery_records: list<array<string, mixed>>}
     */
    public static function buildDataset(): array
    {
        $products = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'category_slug' => $p->category?->slug ?? '',
                'layer' => $p->category?->layer ?? 'fresh',
                'price' => $p->effective_price,
                'origin' => $p->origin ?? '',
            ])
            ->values()
            ->all();

        // Fetch up to 500 most recent non-cancelled orders, then reverse to chronological order
        // (oldest -> newest) so offline holdout evaluation trains on past baskets and tests on future baskets.
        $orders = Order::query()
            ->with(['items:id,order_id,product_id', 'deliveryZone:id,min_distance_km,max_distance_km,delivery_fee,estimated_minutes'])
            ->where('order_status', '!=', 'cancelled')
            ->latest()
            ->limit(500)
            ->get()
            ->reverse()
            ->values();

        $baskets = [];
        $deliveryRecords = [];

        foreach ($orders as $order) {
            $itemIds = $order->items
                ->pluck('product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (count($itemIds) >= 2) {
                $baskets[] = $itemIds;
            }

            // Strictly ingest completed INSTANT delivery orders with verified ground-truth duration
            if (
                $order->fulfillment_type === 'delivery'
                && $order->delivery_service === 'instant'
                && $order->order_status === 'completed'
                && $order->actual_delivery_minutes !== null
                && $order->actual_delivery_minutes >= 10
                && $order->actual_delivery_minutes <= 180
            ) {
                $zone = $order->deliveryZone;
                $distance = $order->delivery_distance_km
                    ? (float) $order->delivery_distance_km
                    : ($zone ? (($zone->min_distance_km + $zone->max_distance_km) / 2.0) : 4.0);
                $snapshot = $order->ml_pricing_snapshot ?? [];

                $deliveryRecords[] = [
                    'distance_km' => (float) ($order->delivery_distance_km ?? $snapshot['distance_km'] ?? $distance),
                    'rain_intensity' => (float) ($snapshot['rain_intensity'] ?? 0.0),
                    'traffic_index' => (float) ($snapshot['traffic_index'] ?? 0.35),
                    'store_load_index' => (float) ($snapshot['store_load_index'] ?? 0.25),
                    'actual_delivery_minutes' => (int) $order->actual_delivery_minutes,
                ];
            }
        }

        return [
            'products' => $products,
            'baskets' => $baskets,
            'delivery_records' => $deliveryRecords,
        ];
    }
}
