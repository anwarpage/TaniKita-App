<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;

class CartService
{
    public const SESSION_KEY = 'tanikita_cart';

    public const BUY_NOW_SESSION_KEY = 'tanikita_buy_now';

    public static function makeKey(int $productId, ?int $variantId = null): string
    {
        return $productId.':'.($variantId ? (int) $variantId : 0);
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function parseKey(string|int $key): array
    {
        $str = (string) $key;
        if (str_contains($str, ':')) {
            [$p, $v] = explode(':', $str, 2);

            return [(int) $p, (int) $v];
        }

        return [(int) $str, 0];
    }

    public function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    public function count(): int
    {
        return (int) array_sum($this->raw());
    }

    public function totalQuantityForProduct(int $productId): int
    {
        $total = 0;
        foreach ($this->raw() as $key => $qty) {
            [$pId] = self::parseKey($key);
            if ($pId === $productId) {
                $total += (int) $qty;
            }
        }

        return $total;
    }

    public function quantityOf(int $productId, ?int $variantId = null): int
    {
        if ($variantId === null) {
            return $this->totalQuantityForProduct($productId);
        }

        $key = self::makeKey($productId, $variantId);

        return (int) ($this->raw()[$key] ?? 0);
    }

    public function add(int $productId, int $quantity = 1, ?int $variantId = null): void
    {
        $cart = $this->raw();
        $key = self::makeKey($productId, $variantId);
        $cart[$key] = min(99, max(1, ((int) ($cart[$key] ?? 0)) + $quantity));
        session([self::SESSION_KEY => $cart]);
    }

    public function update(int $productId, int $quantity, ?int $variantId = null): void
    {
        $cart = $this->raw();
        $key = $this->findMatchingKey($cart, $productId, $variantId);

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key] = $quantity;
        }
        session([self::SESSION_KEY => $cart]);
    }

    public function remove(int $productId, ?int $variantId = null): void
    {
        $cart = $this->raw();
        if ($variantId === null) {
            foreach (array_keys($cart) as $k) {
                [$pId] = self::parseKey($k);
                if ($pId === $productId) {
                    unset($cart[$k]);
                }
            }
        } else {
            unset($cart[self::makeKey($productId, $variantId)]);
        }
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function setBuyNow(int $productId, int $quantity = 1, ?int $variantId = null): void
    {
        session([
            self::BUY_NOW_SESSION_KEY => [
                'product_id' => $productId,
                'variant_id' => $variantId ? (int) $variantId : 0,
                'quantity' => min(99, max(1, $quantity)),
            ],
        ]);
    }

    public function getBuyNow(): ?array
    {
        $data = session(self::BUY_NOW_SESSION_KEY);

        return is_array($data) && ! empty($data['product_id']) ? $data : null;
    }

    public function clearBuyNow(): void
    {
        session()->forget(self::BUY_NOW_SESSION_KEY);
    }

    public function summary(?Store $store, string $fulfillmentType = 'delivery'): array
    {
        return $this->buildSummaryFromEntries($this->raw(), $store, $fulfillmentType);
    }

    public function buyNowSummary(?Store $store, string $fulfillmentType = 'delivery'): array
    {
        $buyNow = $this->getBuyNow();
        if (! $buyNow) {
            return $this->emptySummary($store);
        }

        $key = self::makeKey((int) $buyNow['product_id'], (int) ($buyNow['variant_id'] ?? 0));

        return $this->buildSummaryFromEntries([$key => (int) $buyNow['quantity']], $store, $fulfillmentType);
    }

    public function toClientPayload(?Store $store): array
    {
        $summary = $this->summary($store, 'delivery');

        return [
            'count' => $summary['count'],
            'original_subtotal' => $summary['original_subtotal'],
            'subtotal' => $summary['subtotal'],
            'savings' => $summary['savings'],
            'delivery_fee' => $summary['delivery_fee'],
            'free_delivery_min' => $summary['free_delivery_min'],
            'free_delivery_remaining' => $summary['free_delivery_remaining'],
            'total' => $summary['total'],
            'quantities' => collect($summary['items'])->mapWithKeys(
                fn ($item) => [$item['key'] => (int) $item['quantity']]
            )->all(),
            'items' => collect($summary['items'])->map(fn ($item) => [
                'key' => $item['key'],
                'id' => $item['product']->id,
                'variant_id' => $item['variant']?->id ?? 0,
                'name' => $item['product']->name,
                'slug' => $item['product']->slug,
                'unit' => $item['unit'],
                'unit_type' => $item['variant']?->unit_type ?? 'pack',
                'unit_value' => $item['variant']?->unit_value ?? 1,
                'total_measurement' => $item['total_measurement'],
                'image' => asset($item['product']->image ?? 'images/products/tomat.webp'),
                'unit_price' => $item['unit_price'],
                'original_price' => $item['original_price'],
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal'],
                'original_subtotal' => $item['original_subtotal'],
                'line_savings' => $item['line_savings'],
                'available_stock' => $item['available_stock'],
            ])->values()->all(),
        ];
    }

    private function findMatchingKey(array $cart, int $productId, ?int $variantId): string
    {
        if ($variantId !== null) {
            return self::makeKey($productId, $variantId);
        }

        foreach (array_keys($cart) as $k) {
            [$pId] = self::parseKey($k);
            if ($pId === $productId) {
                return (string) $k;
            }
        }

        return self::makeKey($productId, 0);
    }

    private function emptySummary(?Store $store): array
    {
        $freeMin = $store?->free_delivery_min ?? 100000;

        return [
            'items' => [],
            'original_subtotal' => 0,
            'subtotal' => 0,
            'savings' => 0,
            'delivery_fee' => 0,
            'free_delivery_min' => $freeMin,
            'free_delivery_remaining' => $freeMin,
            'total' => 0,
            'count' => 0,
        ];
    }

    private function buildSummaryFromEntries(array $entries, ?Store $store, string $fulfillmentType): array
    {
        $freeMin = $store?->free_delivery_min ?? 100000;
        $baseDeliveryFee = $store?->delivery_fee ?? 10000;

        if (empty($entries)) {
            return $this->emptySummary($store);
        }

        $productIds = [];
        foreach (array_keys($entries) as $key) {
            [$pId] = self::parseKey($key);
            $productIds[] = $pId;
        }

        $products = Product::query()
            ->with([
                'category',
                'variants',
                'promoCampaigns' => fn ($q) => $q->live(),
                'storeStocks' => fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0'),
            ])
            ->whereIn('id', array_unique($productIds))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = [];
        $originalSubtotal = 0;
        $subtotal = 0;
        $savings = 0;
        $count = 0;

        foreach ($entries as $rawKey => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }

            [$productId, $variantId] = self::parseKey($rawKey);
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }

            /** @var ?ProductVariant $variant */
            $variant = $variantId > 0
                ? $product->variants->firstWhere('id', $variantId)
                : $product->defaultVariant();

            $resolvedVariantId = $variant?->id ?? 0;
            $key = self::makeKey($product->id, $resolvedVariantId);

            $availableStock = $store ? $product->stockForStore($store->id) : 0;
            $clientVariants = $product->variantsForClient($store?->id);
            $matchedVariant = $variant
                ? collect($clientVariants)->firstWhere('id', $variant->id)
                : ($clientVariants[0] ?? null);

            if ($variant) {
                $originalPrice = (int) ($matchedVariant['price'] ?? $variant->price);
                $effectivePrice = (int) ($matchedVariant['effective_price'] ?? $originalPrice);
                $unitLabel = $variant->label;
                $totalMeasurement = $variant->formatTotalMeasurement($qty);
            } else {
                $originalPrice = (int) ($matchedVariant['price'] ?? $product->priceForStore($store?->id));
                $effectivePrice = (int) ($matchedVariant['effective_price'] ?? $originalPrice);
                $unitLabel = $product->unit;
                $totalMeasurement = "{$qty} × {$product->unit}";
            }

            $lineOriginalTotal = $originalPrice * $qty;
            $lineTotal = $effectivePrice * $qty;
            $lineSavings = max(0, $originalPrice - $effectivePrice) * $qty;

            $items[] = [
                'key' => $key,
                'product' => $product,
                'variant' => $variant,
                'unit' => $unitLabel,
                'total_measurement' => $totalMeasurement,
                'quantity' => $qty,
                'unit_price' => $effectivePrice,
                'original_price' => $originalPrice,
                'subtotal' => $lineTotal,
                'original_subtotal' => $lineOriginalTotal,
                'line_savings' => $lineSavings,
                'available_stock' => $availableStock,
            ];

            $originalSubtotal += $lineOriginalTotal;
            $subtotal += $lineTotal;
            $savings += $lineSavings;
            $count += $qty;
        }

        $deliveryFee = ($fulfillmentType === 'pickup' || $subtotal >= $freeMin) ? 0 : $baseDeliveryFee;

        return [
            'items' => $items,
            'original_subtotal' => $originalSubtotal,
            'subtotal' => $subtotal,
            'savings' => $savings,
            'delivery_fee' => $deliveryFee,
            'free_delivery_min' => $freeMin,
            'free_delivery_remaining' => max(0, $freeMin - $subtotal),
            'total' => $subtotal + $deliveryFee,
            'count' => $count,
        ];
    }
}
