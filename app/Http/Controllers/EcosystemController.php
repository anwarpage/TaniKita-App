<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Services\FulfillmentService;
use App\Services\MlServiceClient;
use App\Services\StoreContext;
use Illuminate\View\View;

class EcosystemController extends Controller
{
    public function __construct(
        private StoreContext $storeContext,
        private FulfillmentService $fulfillmentService,
        private MlServiceClient $mlClient,
    ) {}

    public function taniExpress(): View
    {
        $activeStore = $this->storeContext->current();
        $stores = Store::query()
            ->with('activeDeliveryZones')
            ->where('is_active', true)
            ->orderByDesc('is_hub')
            ->orderBy('id')
            ->get();

        $initialStore = $activeStore ?? $stores->first();
        $initialZone = $initialStore?->activeDeliveryZones()->first();

        $initialQuote = $initialStore
            ? $this->fulfillmentService->quoteCouriersWithMl(
                $initialStore,
                $initialZone,
                ['subtotal' => 85000, 'items' => []],
                'instant'
            )
            : ['source' => 'fallback', 'context' => [], 'couriers' => []];

        $mlHealth = $this->mlClient->health();

        return view('ecosystem.taniexpress', compact('stores', 'initialStore', 'initialQuote', 'mlHealth'));
    }

    public function taniWarehouse(): View
    {
        $stores = Store::query()
            ->withCount('activeDeliveryZones')
            ->where('is_active', true)
            ->orderByDesc('is_hub')
            ->orderBy('region')
            ->orderBy('name')
            ->get();

        $hubs = $stores->where('is_hub', true)->values();
        $regions = $stores->groupBy(fn (Store $s) => $s->region ?: $s->city);
        $totalSkus = Product::query()->where('is_active', true)->count();
        $totalUnitsInStock = (int) StoreProductStock::query()->where('is_available', true)->sum('stock');

        return view('ecosystem.taniwarehouse', compact('stores', 'hubs', 'regions', 'totalSkus', 'totalUnitsInStock'));
    }

    public function about(): View
    {
        $stores = Store::query()->where('is_active', true)->get();
        $storeCount = $stores->count();
        $hubCount = $stores->where('is_hub', true)->count();
        $regionCount = $stores->map(fn (Store $s) => $s->region ?: $s->city)->filter()->unique()->count();
        $skuCount = Product::query()->where('is_active', true)->count();
        $categoryCount = Category::query()->count();

        return view('about', compact('storeCount', 'hubCount', 'regionCount', 'skuCount', 'categoryCount'));
    }
}
