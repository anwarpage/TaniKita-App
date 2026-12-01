<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Support\Collection;

class StoreContext
{
    public const SESSION_KEY = 'tanikita_active_store_id';

    private ?Collection $allCache = null;

    public function all(): Collection
    {
        return $this->allCache ??= Store::query()->where('is_active', true)->orderBy('id')->get();
    }

    public function current(): ?Store
    {
        $storeId = session(self::SESSION_KEY);
        $stores = $this->all();

        if ($storeId) {
            $store = $stores->firstWhere('id', (int) $storeId);
            if ($store) {
                return $store;
            }
        }

        $fallback = $stores->first();
        if ($fallback) {
            session([self::SESSION_KEY => $fallback->id]);
        }

        return $fallback;
    }

    public function setCurrent(int $storeId): ?Store
    {
        $store = Store::query()->where('is_active', true)->find($storeId);
        if ($store) {
            session([self::SESSION_KEY => $store->id]);
            $this->allCache = null;
        }

        return $store;
    }
}
