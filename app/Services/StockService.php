<?php

namespace App\Services;

use App\Models\StockMovement;
use App\Models\StoreProductStock;

class StockService
{
    public function setStock(
        int $storeId,
        int $productId,
        int $newStock,
        string $type = 'adjustment',
        ?int $userId = null,
        ?string $reference = null,
        ?string $notes = null,
        ?bool $isAvailable = null
    ): StoreProductStock {
        $stockRow = StoreProductStock::query()
            ->where('store_id', $storeId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        $before = $stockRow?->stock ?? 0;
        $cleanNew = max(0, $newStock);

        if ($stockRow) {
            $updatePayload = ['stock' => $cleanNew];
            if ($isAvailable !== null) {
                $updatePayload['is_available'] = $isAvailable;
            }
            $stockRow->update($updatePayload);
        } else {
            $stockRow = StoreProductStock::query()->create([
                'store_id' => $storeId,
                'product_id' => $productId,
                'stock' => $cleanNew,
                'is_available' => $isAvailable ?? true,
            ]);
        }

        $delta = $cleanNew - $before;
        if ($delta !== 0) {
            StockMovement::query()->create([
                'store_id' => $storeId,
                'product_id' => $productId,
                'user_id' => $userId,
                'type' => $type,
                'quantity_change' => $delta,
                'stock_before' => $before,
                'stock_after' => $cleanNew,
                'reference' => $reference,
                'notes' => $notes,
            ]);
        }

        return $stockRow;
    }

    public function recordDelta(
        StoreProductStock $lockedStockRow,
        int $delta,
        string $type,
        ?int $userId = null,
        ?string $reference = null,
        ?string $notes = null
    ): StoreProductStock {
        $before = $lockedStockRow->stock;
        $after = max(0, $before + $delta);

        $lockedStockRow->update([
            'stock' => $after,
        ]);

        if ($after !== $before) {
            StockMovement::query()->create([
                'store_id' => $lockedStockRow->store_id,
                'product_id' => $lockedStockRow->product_id,
                'user_id' => $userId,
                'type' => $type,
                'quantity_change' => $after - $before,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference' => $reference,
                'notes' => $notes,
            ]);
        }

        return $lockedStockRow;
    }
}
