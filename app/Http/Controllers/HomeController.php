<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subscription;
use App\Services\StoreContext;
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

        $categories = Category::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $flashSaleProducts = Product::query()
            ->with(['category', 'storeStocks', 'variants'])
            ->where('is_active', true)
            ->where('is_flash_sale', true)
            ->whereNotNull('flash_sale_price')
            ->limit(4)
            ->get();

        $shownIds = $flashSaleProducts->pluck('id')->all();

        $dailyNeedsProducts = Product::query()
            ->with(['category', 'storeStocks', 'variants'])
            ->where('is_active', true)
            ->whereNotIn('id', $shownIds)
            ->whereHas('category', fn ($q) => $q->where('layer', 'daily_needs'))
            ->orderByDesc('is_featured')
            ->limit(8)
            ->get();

        $shownIds = array_merge($shownIds, $dailyNeedsProducts->pluck('id')->all());

        $freshProducts = Product::query()
            ->with(['category', 'storeStocks', 'variants'])
            ->where('is_active', true)
            ->whereNotIn('id', $shownIds)
            ->whereHas('category', fn ($q) => $q->whereIn('layer', ['fresh', 'value_added']))
            ->orderByDesc('is_featured')
            ->limit(8)
            ->get();

        return view('home', compact(
            'store',
            'categories',
            'flashSaleProducts',
            'dailyNeedsProducts',
            'freshProducts'
        ));
    }

    public function searchSuggest(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $store = $this->storeContext->current();
        $products = Product::query()
            ->with('storeStocks')
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('origin', 'like', "%{$q}%")
                    ->orWhere('short_description', 'like', "%{$q}%");
            })
            ->limit(6)
            ->get();

        return response()->json([
            'items' => $products->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'unit' => $p->unit,
                'price' => $p->effective_price,
                'original_price' => $p->price,
                'image' => asset($p->image ?? 'images/products/tomat.webp'),
                'stock' => $store ? $p->stockForStore($store->id) : 0,
            ])->values(),
        ]);
    }

    public function catalog(Request $request): View
    {
        $store = $this->storeContext->current();
        $categories = Category::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $query = Product::query()
            ->with(['category', 'storeStocks', 'variants'])
            ->where('is_active', true);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('origin', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($categorySlug = $request->query('kategori')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($layer = $request->query('lapis')) {
            $query->whereHas('category', fn ($q) => $q->where('layer', $layer));
        }

        if ($request->boolean('flash_sale')) {
            $query->where('is_flash_sale', true)->whereNotNull('flash_sale_price');
        }

        match ($request->query('urut')) {
            'termurah' => $query->orderByRaw('COALESCE(CASE WHEN is_flash_sale = 1 THEN flash_sale_price END, price) ASC'),
            'termahal' => $query->orderByRaw('COALESCE(CASE WHEN is_flash_sale = 1 THEN flash_sale_price END, price) DESC'),
            'terbaru' => $query->latest(),
            default => $query->orderByDesc('is_flash_sale')->orderByDesc('is_featured')->orderBy('name'),
        };

        $products = $query->paginate(12)->withQueryString();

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

        $relatedProducts = Product::query()
            ->with(['category', 'storeStocks', 'variants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        return view('product-detail', compact('store', 'product', 'relatedProducts'));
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

    public function subscriptions(): View
    {
        $plans = [
            [
                'slug' => 'hemat',
                'name' => 'Kotak Panen Hemat',
                'subtitle' => 'Cocok untuk anak kos & pasangan muda (1–2 orang)',
                'price' => 89000,
                'items' => ['4 jenis sayur segar harian', '2 buah pilihan lokal', '1 paket bumbu dapur lengkap', 'Gratis ongkir dari cabang terdekat'],
                'badge' => 'Paling Praktis',
            ],
            [
                'slug' => 'keluarga',
                'name' => 'Kotak Panen Keluarga',
                'subtitle' => 'Paling laris untuk keluarga 3–5 orang',
                'price' => 149000,
                'items' => ['6 jenis sayur segar + 1 paket Siap Masak', '3 jenis buah segar Grade A', 'Bumbu dapur & rempah lengkap', 'Prioritas pengiriman pagi hari + Gratis Ongkir'],
                'badge' => 'Terlaris',
            ],
            [
                'slug' => 'komplit',
                'name' => 'Kotak Panen Komplit + Beras',
                'subtitle' => 'Stok dapur & bahan segar mingguan sekali beres',
                'price' => 239000,
                'items' => ['Semua isi Kotak Panen Keluarga', 'Beras TaniKita Anjir Muara 5 kg', '1 box buah potong segar siap santap', 'Gratis Ongkir + Jaminan Ganti Baru'],
                'badge' => 'Paling Hemat',
            ],
        ];

        return view('subscriptions', compact('plans'));
    }

    public function storeSubscription(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan_slug' => ['required', 'in:hemat,keluarga,komplit'],
            'delivery_day' => ['required', 'string', 'max:30'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:500'],
        ]);

        $planMap = [
            'hemat' => ['name' => 'Kotak Panen Hemat', 'price' => 89000],
            'keluarga' => ['name' => 'Kotak Panen Keluarga', 'price' => 149000],
            'komplit' => ['name' => 'Kotak Panen Komplit + Beras', 'price' => 239000],
        ];

        $store = $this->storeContext->current();
        if (! $store) {
            return back()->with('error', 'Cabang TaniKita sedang tidak tersedia.');
        }
        $plan = $planMap[$validated['plan_slug']];

        Subscription::query()->create([
            'user_id' => $request->user()?->id,
            'store_id' => $store->id,
            'plan_name' => $plan['name'],
            'plan_slug' => $validated['plan_slug'],
            'price_per_week' => $plan['price'],
            'delivery_day' => $validated['delivery_day'],
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'shipping_address' => $validated['shipping_address'],
            'status' => 'pending',
        ]);

        return back()->with('success', "Langganan {$plan['name']} berhasil didaftarkan! Tim {$store->name} akan menghubungi Anda via WhatsApp.");
    }
}
