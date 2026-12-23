<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private StoreContext $storeContext,
    ) {}

    public function index(): View
    {
        $store = $this->storeContext->current();

        $categories = Category::attachLatestProductThumbnails(
            Category::query()
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)->when($store, fn ($pq) => $pq->soldInStore($store->id))])
                ->orderBy('sort_order')
                ->get(),
            $store?->id
        );

        $stockScope = fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0');

        $flashSaleProducts = Product::query()
            ->with(['category', 'variants', 'storeStocks' => $stockScope])
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id))
            ->flashSaleForStore($store?->id)
            ->limit(5)
            ->get();

        $shownIds = $flashSaleProducts->pluck('id')->all();

        $dailyNeedsProducts = Product::query()
            ->with(['category', 'variants', 'storeStocks' => $stockScope])
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id))
            ->whereNotIn('id', $shownIds)
            ->whereHas('category', fn ($q) => $q->where('layer', 'daily_needs'))
            ->orderByDesc('is_featured')
            ->limit(10)
            ->get();

        $shownIds = array_merge($shownIds, $dailyNeedsProducts->pluck('id')->all());

        $freshProducts = Product::query()
            ->with(['category', 'variants', 'storeStocks' => $stockScope])
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id))
            ->whereNotIn('id', $shownIds)
            ->whereHas('category', fn ($q) => $q->whereIn('layer', ['fresh', 'value_added']))
            ->orderByDesc('is_featured')
            ->limit(10)
            ->get();

        return view('home', compact(
            'store',
            'categories',
            'flashSaleProducts',
            'dailyNeedsProducts',
            'freshProducts'
        ));
    }

    public function searchSuggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $store = $this->storeContext->current();
        $products = Product::query()
            ->with(['variants', 'storeStocks' => fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0')])
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id))
            ->where(function ($query) use ($q): void {
                $query->whereLike('name', "%{$q}%")
                    ->orWhereLike('origin', "%{$q}%")
                    ->orWhereLike('short_description', "%{$q}%");
            })
            ->limit(6)
            ->get();

        return response()->json([
            'items' => $products->map(function (Product $p) use ($store): array {
                $variants = $p->variantsForClient($store?->id);
                $defaultVariant = collect($variants)->firstWhere('is_default', true) ?? $variants[0];

                return [
                    'id' => $p->id,
                    'variant_id' => (int) ($defaultVariant['id'] ?? 0),
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'unit' => (string) ($defaultVariant['label'] ?? $p->unit),
                    'price' => (int) ($defaultVariant['effective_price'] ?? $p->effective_price),
                    'original_price' => (int) ($defaultVariant['price'] ?? $p->price),
                    'image' => asset($p->image ?? 'images/products/tomat.webp'),
                    'stock' => $store ? $p->stockForStore($store->id) : 0,
                ];
            })->values(),
        ]);
    }

    public function catalog(Request $request): View
    {
        $store = $this->storeContext->current();
        $categories = Category::attachLatestProductThumbnails(
            Category::query()
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)->when($store, fn ($pq) => $pq->soldInStore($store->id))])
                ->orderBy('sort_order')
                ->get(),
            $store?->id
        );

        $query = Product::query()
            ->with(['category', 'variants', 'storeStocks' => fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0')])
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id));

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search): void {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('origin', "%{$search}%")
                    ->orWhereLike('short_description', "%{$search}%");
            });
        }

        if ($categorySlug = $request->query('kategori')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($layer = $request->query('lapis')) {
            $query->whereHas('category', fn ($q) => $q->where('layer', $layer));
        }

        if ($request->boolean('flash_sale')) {
            $query->flashSaleForStore($store?->id);
        }

        match ($request->query('urut')) {
            'termurah' => $query->orderByRaw('COALESCE(CASE WHEN is_flash_sale = TRUE THEN flash_sale_price END, price) ASC'),
            'termahal' => $query->orderByRaw('COALESCE(CASE WHEN is_flash_sale = TRUE THEN flash_sale_price END, price) DESC'),
            'terbaru' => $query->latest(),
            default => $query->orderByDesc('is_flash_sale')->orderByDesc('is_featured')->orderBy('name'),
        };

        $products = $query->paginate(15)->withQueryString();

        return view('catalog', compact('store', 'categories', 'products'));
    }

    public function product(string $slug): View
    {
        $store = $this->storeContext->current();

        $product = Product::query()
            ->with(['category', 'storeStocks.store', 'variants'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $isSoldInCurrentStore = $store ? $product->isSoldInStore($store->id) : false;
        $currentStock = $store ? $product->stockForStore($store->id) : 0;

        $alternativeStores = collect();
        if (! $isSoldInCurrentStore || $currentStock <= 0) {
            $alternativeStores = $product->storeStocks
                ->filter(function ($stockRow) use ($store): bool {
                    return $stockRow->is_available
                        && $stockRow->stock > 0
                        && $stockRow->store
                        && $stockRow->store->is_active
                        && (! $store || $stockRow->store_id !== $store->id);
                })
                ->map(function ($stockRow) use ($store, $product): array {
                    $altStore = $stockRow->store;
                    $distanceKm = ($store && $store->latitude !== null && $store->longitude !== null && $altStore->latitude !== null && $altStore->longitude !== null)
                        ? $this->haversineKm($store->latitude, $store->longitude, $altStore->latitude, $altStore->longitude)
                        : null;

                    $altVariants = $product->variantsForClient($altStore->id);
                    $altDefault = collect($altVariants)->firstWhere('is_default', true) ?? $altVariants[0];

                    return [
                        'store' => $altStore,
                        'stock' => $stockRow->stock,
                        'price' => (int) ($altDefault['effective_price'] ?? $product->priceForStore($altStore->id)),
                        'distance_km' => $distanceKm,
                    ];
                })
                ->sortBy(fn (array $entry): float => $entry['distance_km'] ?? 999999.0)
                ->take(3)
                ->values();
        }

        $relatedProducts = Product::query()
            ->with(['category', 'variants', 'storeStocks' => fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0')])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->when($store, fn ($q) => $q->soldInStore($store->id))
            ->limit(5)
            ->get();

        return view('product-detail', compact('store', 'product', 'relatedProducts', 'isSoldInCurrentStore', 'alternativeStores'));
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return round(2 * $earthRadiusKm * asin(min(1.0, sqrt($a))), 1);
    }

    public function stores(): View
    {
        $activeStore = $this->storeContext->current();
        $stores = Store::query()
            ->with('activeDeliveryZones')
            ->where('is_active', true)
            ->orderByDesc('is_hub')
            ->orderBy('id')
            ->get();

        $regions = $stores->pluck('region')->filter()->unique()->values();

        return view('stores', compact('activeStore', 'stores', 'regions'));
    }

    public function switchStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'integer', Rule::exists('stores', 'id')->where('is_active', true)],
        ]);

        $store = $this->storeContext->setCurrent((int) $validated['store_id']);
        if (! $store) {
            return back()->with('error', 'Cabang tidak ditemukan atau sedang non-aktif.');
        }

        return back()->with('success', "Cabang aktif diganti ke {$store->name}.");
    }
}
