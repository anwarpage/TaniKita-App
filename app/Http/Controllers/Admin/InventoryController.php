<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private StockService $stockService,
    ) {}

    public function index(Request $request): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $stores = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->orderBy('id')
            ->get();
        $selectedStoreId = $scopedStoreId ?? ($request->integer('store_id') ?: ($stores->first()?->id ?? 0));
        $categoryId = $request->integer('category_id') ?: null;
        $stockFilter = (string) $request->query('stock_filter', 'all');
        $branchStatus = (string) $request->query('branch_status', 'all');
        $search = trim((string) $request->query('q', ''));
        $viewTab = (string) $request->query('view', 'products');

        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        $products = Product::query()
            ->with(['category', 'variants', 'storeStocks' => fn ($q) => $q->where('store_id', $selectedStoreId)])
            ->withCount(['storeStocks as active_stores_count' => fn ($q) => $q->where('is_available', true)])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->whereLike('name', "%{$search}%")
                        ->orWhereLike('sku', "%{$search}%")
                        ->orWhereLike('origin', "%{$search}%");
                });
            })
            ->when($branchStatus === 'listed', function ($q) use ($selectedStoreId): void {
                $q->whereHas('storeStocks', fn ($sq) => $sq->where('store_id', $selectedStoreId)->where('is_available', true));
            })
            ->when($branchStatus === 'unlisted', function ($q) use ($selectedStoreId): void {
                $q->whereDoesntHave('storeStocks', fn ($sq) => $sq->where('store_id', $selectedStoreId)->where('is_available', true));
            })
            ->when($stockFilter === 'low', function ($q) use ($selectedStoreId): void {
                $q->whereHas('storeStocks', fn ($sq) => $sq->where('store_id', $selectedStoreId)->where('is_available', true)->where('stock', '<=', 10)->where('stock', '>', 0));
            })
            ->when($stockFilter === 'out', function ($q) use ($selectedStoreId): void {
                $q->whereHas('storeStocks', fn ($sq) => $sq->where('store_id', $selectedStoreId)->where('is_available', true)->where('stock', '<=', 0));
            })
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $movements = StockMovement::query()
            ->with(['store', 'product', 'actor'])
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->latest()
            ->paginate(25, ['*'], 'mov_page')
            ->withQueryString();

        $stockBase = StoreProductStock::query()
            ->where('store_id', $selectedStoreId)
            ->where('is_available', true);

        $stockSummary = [
            'listed' => (clone $stockBase)->count(),
            'low' => (clone $stockBase)->where('stock', '>', 0)->where('stock', '<=', 10)->count(),
            'out' => (clone $stockBase)->where('stock', '<=', 0)->count(),
            'flash_sale' => (clone $stockBase)->where('is_flash_sale', true)->count(),
        ];

        return view('admin.inventory.index', compact(
            'stores',
            'selectedStoreId',
            'categories',
            'categoryId',
            'stockFilter',
            'branchStatus',
            'search',
            'viewTab',
            'products',
            'movements',
            'stockSummary'
        ));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $hasExplicitVariants = is_array($request->input('variants')) && count($request->input('variants')) > 0;
        $hasExplicitBranches = $request->input('branch_selection_mode') === 'explicit' || is_array($request->input('branch_stocks'));

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => [$hasExplicitVariants ? 'nullable' : 'required_without_all:unit_type,unit_value', 'nullable', 'string', 'max:40'],
            'unit_type' => ['nullable', Rule::in(ProductVariant::UNIT_TYPES)],
            'unit_value' => ['nullable', 'numeric', 'min:0.01', 'max:10000'],
            'price' => [$hasExplicitVariants ? 'nullable' : 'required', 'integer', 'min:500'],
            'variants' => ['nullable', 'array', 'min:1', 'max:20'],
            'variants.*.unit_value' => ['required_with:variants', 'numeric', 'min:0.01', 'max:10000'],
            'variants.*.unit_type' => ['required_with:variants', Rule::in(ProductVariant::UNIT_TYPES)],
            'variants.*.price' => ['required_with:variants', 'integer', 'min:500'],
            'variants.*.label' => ['nullable', 'string', 'max:60'],
            'default_variant_index' => ['nullable', 'integer', 'min:0'],
            'b2b_min_qty' => ['nullable', 'integer', 'min:1', 'max:500'],
            'b2b_price' => ['nullable', 'integer', 'min:500'],
            'origin' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'initial_stock' => [$hasExplicitBranches ? 'nullable' : 'required', 'integer', 'min:0', 'max:99999'],
            'branch_selection_mode' => ['nullable', 'in:explicit,all'],
            'branch_stocks' => ['nullable', 'array'],
            'branch_stocks.*.enabled' => ['nullable', 'boolean'],
            'branch_stocks.*.stock' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'branch_stocks.*.price' => ['nullable', 'integer', 'min:500'],
            'is_private_label' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:6'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photos' => ['nullable', 'array', 'max:7'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_order' => ['nullable', 'string'],
        ]);

        $variantPayloads = [];
        if ($hasExplicitVariants) {
            $rawVariants = array_values($validated['variants'] ?? []);
            $defaultIdx = (int) ($validated['default_variant_index'] ?? 0);
            if (! isset($rawVariants[$defaultIdx])) {
                $defaultIdx = 0;
            }

            foreach ($rawVariants as $idx => $v) {
                $vType = (string) $v['unit_type'];
                $vValue = (float) $v['unit_value'];
                $vLabel = trim((string) ($v['label'] ?? '')) ?: ProductVariant::formatLabel($vValue, $vType);

                $variantPayloads[] = [
                    'label' => $vLabel,
                    'unit_type' => $vType,
                    'unit_value' => $vValue,
                    'price' => (int) $v['price'],
                    'is_default' => $idx === $defaultIdx,
                    'sort_order' => $idx + 1,
                ];
            }
        } else {
            $unitType = $validated['unit_type'] ?? 'pack';
            $unitValue = isset($validated['unit_value']) ? (float) $validated['unit_value'] : 1.0;
            $unitLabel = ! empty($validated['unit_type'])
                ? ProductVariant::formatLabel($unitValue, $unitType)
                : trim((string) ($validated['unit'] ?? '1 pack'));

            $variantPayloads[] = [
                'label' => $unitLabel,
                'unit_type' => $unitType,
                'unit_value' => $unitValue,
                'price' => (int) $validated['price'],
                'is_default' => true,
                'sort_order' => 1,
            ];
        }

        $defaultVariantData = collect($variantPayloads)->firstWhere('is_default', true) ?? $variantPayloads[0];

        $selectedBranches = [];
        if ($hasExplicitBranches) {
            $validStoreIds = Store::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
            foreach (($validated['branch_stocks'] ?? []) as $storeIdKey => $branchConfig) {
                $storeId = (int) $storeIdKey;
                if (! in_array($storeId, $validStoreIds, true)) {
                    continue;
                }
                if (empty($branchConfig['enabled'])) {
                    continue;
                }
                $selectedBranches[$storeId] = [
                    'stock' => max(0, (int) ($branchConfig['stock'] ?? 0)),
                    'price' => ! empty($branchConfig['price']) ? (int) $branchConfig['price'] : null,
                ];
            }

            if ($selectedBranches === []) {
                return back()
                    ->withInput()
                    ->with('error', 'Pilih minimal 1 cabang tempat produk ini akan dijual.');
            }
        }

        $description = trim((string) ($validated['description'] ?? ''))
            ?: trim((string) ($validated['short_description'] ?? ''))
            ?: 'Produk segar pilihan harian TaniKita.';
        $shortDescription = trim((string) ($validated['short_description'] ?? ''))
            ?: Str::limit($description, 250);

        $galleryPaths = [];
        $imagePath = 'images/products/tomat.webp';

        if ($request->hasFile('photos')) {
            $uploadedPaths = [];
            foreach ($request->file('photos', []) as $photoFile) {
                $uploadedPaths[] = 'storage/'.$photoFile->store('products', 'public');
            }
            if ($uploadedPaths !== []) {
                $imagePath = $uploadedPaths[0];
                $galleryPaths = array_slice($uploadedPaths, 1, 6);
            }
        } else {
            foreach ($request->file('gallery_images', []) as $galleryFile) {
                $galleryPaths[] = 'storage/'.$galleryFile->store('products', 'public');
            }

            if ($request->hasFile('image')) {
                $stored = $request->file('image')->store('products', 'public');
                $imagePath = 'storage/'.$stored;
            } elseif ($galleryPaths !== []) {
                $imagePath = array_shift($galleryPaths);
            }
        }

        $slug = Str::slug($validated['name']).'-'.strtolower(Str::random(4));
        $sku = 'TK-'.strtoupper(Str::random(6));
        $actorId = $request->user()?->id;

        DB::transaction(function () use ($validated, $defaultVariantData, $variantPayloads, $hasExplicitBranches, $selectedBranches, $shortDescription, $description, $slug, $sku, $imagePath, $galleryPaths, $actorId): void {
            $product = Product::query()->create([
                'category_id' => $validated['category_id'],
                'sku' => $sku,
                'name' => $validated['name'],
                'slug' => $slug,
                'unit' => $defaultVariantData['label'],
                'price' => $defaultVariantData['price'],
                'b2b_min_qty' => (int) ($validated['b2b_min_qty'] ?? 5),
                'b2b_price' => $validated['b2b_price'] ?? null,
                'origin' => ($validated['origin'] ?? null) ?: 'Petani Mitra TaniKita',
                'short_description' => $shortDescription,
                'description' => $description,
                'image' => $imagePath,
                'gallery_images' => $galleryPaths !== [] ? array_values($galleryPaths) : null,
                'is_private_label' => (bool) ($validated['is_private_label'] ?? false),
                'is_featured' => true,
                'is_active' => true,
            ]);

            foreach ($variantPayloads as $variantData) {
                ProductVariant::query()->create([
                    'product_id' => $product->id,
                    'label' => $variantData['label'],
                    'unit_type' => $variantData['unit_type'],
                    'unit_value' => $variantData['unit_value'],
                    'price' => $variantData['price'],
                    'flash_sale_price' => null,
                    'is_default' => $variantData['is_default'],
                    'sort_order' => $variantData['sort_order'],
                ]);
            }

            if ($hasExplicitBranches) {
                foreach ($selectedBranches as $storeId => $branchData) {
                    $stockRow = $this->stockService->setStock(
                        $storeId,
                        $product->id,
                        $branchData['stock'],
                        'restock',
                        $actorId,
                        $sku,
                        'Stok awal produk baru',
                        true
                    );

                    if ($branchData['price'] !== null && $branchData['price'] !== $product->price) {
                        $stockRow->update(['price' => $branchData['price']]);
                    }
                }
            } else {
                foreach (Store::all() as $store) {
                    $this->stockService->setStock(
                        $store->id,
                        $product->id,
                        (int) ($validated['initial_stock'] ?? 0),
                        'restock',
                        $actorId,
                        $sku,
                        'Stok awal produk baru',
                        true
                    );
                }
            }
        });

        $branchCount = $hasExplicitBranches ? count($selectedBranches) : Store::query()->count();
        $variantCount = count($variantPayloads);

        return back()->with('success', "Produk \"{$validated['name']}\" ({$variantCount} ukuran) berhasil ditambahkan ke {$branchCount} cabang.");
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required_without:default_variant_id', 'nullable', 'string', 'max:40'],
            'default_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('product_id', $product->id),
            ],
            'price' => ['required', 'integer', 'min:500'],
            'b2b_min_qty' => ['nullable', 'integer', 'min:1', 'max:500'],
            'b2b_price' => ['nullable', 'integer', 'min:500'],
            'origin' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_private_label' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:6'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string'],
            'primary_image' => ['nullable', 'string'],
            'photos' => ['nullable', 'array', 'max:7'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_order' => ['nullable', 'string'],
        ]);

        $resolvedUnit = trim((string) ($validated['unit'] ?? $product->unit));
        if (! empty($validated['default_variant_id'])) {
            $chosenVariant = $product->variants()->where('id', (int) $validated['default_variant_id'])->first();
            if ($chosenVariant) {
                $product->variants()->update(['is_default' => false]);
                $chosenVariant->update(['is_default' => true]);
                $resolvedUnit = $chosenVariant->label;
            }
        }

        $updateData = [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'unit' => $resolvedUnit,
            'price' => $validated['price'],
            'b2b_min_qty' => (int) ($validated['b2b_min_qty'] ?? $product->b2b_min_qty ?? 5),
            'b2b_price' => $validated['b2b_price'] ?? null,
            'origin' => ($validated['origin'] ?? null) ?: $product->origin,
            'short_description' => ($validated['short_description'] ?? null) ?: $product->short_description,
            'is_private_label' => (bool) ($validated['is_private_label'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ];

        if (array_key_exists('description', $validated) && $validated['description'] !== null) {
            $trimmedDescription = trim((string) $validated['description']);
            if ($trimmedDescription !== '') {
                $updateData['description'] = $trimmedDescription;
                if (empty($validated['short_description'])) {
                    $updateData['short_description'] = Str::limit($trimmedDescription, 250);
                }
            }
        }

        if ($request->filled('photo_order')) {
            $previousPaths = array_values(array_unique(array_filter(
                [$product->image, ...(array) ($product->gallery_images ?? [])],
                fn (mixed $p): bool => is_string($p) && $p !== ''
            )));

            $uploadedPaths = [];
            foreach ($request->file('photos', []) as $photoFile) {
                $uploadedPaths[] = 'storage/'.$photoFile->store('products', 'public');
            }

            $tokens = json_decode((string) $validated['photo_order'], true);
            $orderedPaths = [];
            if (is_array($tokens)) {
                foreach ($tokens as $token) {
                    if (! is_string($token)) {
                        continue;
                    }
                    if (str_starts_with($token, 'existing:')) {
                        $path = substr($token, 9);
                        if (in_array($path, $previousPaths, true)) {
                            $orderedPaths[] = $path;
                        }
                    } elseif (str_starts_with($token, 'new:')) {
                        $idx = (int) substr($token, 4);
                        if (isset($uploadedPaths[$idx])) {
                            $orderedPaths[] = $uploadedPaths[$idx];
                        }
                    }
                }
            }

            $orderedPaths = array_slice(array_values(array_unique($orderedPaths)), 0, 7);
            if ($orderedPaths !== []) {
                $updateData['image'] = $orderedPaths[0];
                $rest = array_slice($orderedPaths, 1, 6);
                $updateData['gallery_images'] = $rest !== [] ? $rest : null;
            } else {
                $updateData['image'] = 'images/products/tomat.webp';
                $updateData['gallery_images'] = null;
            }

            $product->update($updateData);

            $finalPaths = array_values(array_filter([$updateData['image'], ...($updateData['gallery_images'] ?? [])]));
            foreach ($previousPaths as $oldPath) {
                if (! in_array($oldPath, $finalPaths, true)) {
                    $this->deleteStoredImage($oldPath);
                }
            }
        } else {
            $oldPrimaryImage = $product->image;

            $gallery = array_values(array_filter(
                (array) ($product->gallery_images ?? []),
                fn (mixed $path): bool => is_string($path) && $path !== ''
            ));

            $removePaths = $validated['remove_gallery_images'] ?? [];
            if ($removePaths !== []) {
                $gallery = array_values(array_filter($gallery, function (string $path) use ($removePaths): bool {
                    if (in_array($path, $removePaths, true)) {
                        $this->deleteStoredImage($path);

                        return false;
                    }

                    return true;
                }));
            }

            foreach ($request->file('gallery_images', []) as $galleryFile) {
                if (count($gallery) >= 6) {
                    break;
                }
                $gallery[] = 'storage/'.$galleryFile->store('products', 'public');
            }

            $replacedPrimaryViaUpload = false;
            if ($request->hasFile('image')) {
                $stored = $request->file('image')->store('products', 'public');
                $updateData['image'] = 'storage/'.$stored;
                $replacedPrimaryViaUpload = true;
            } elseif (! empty($validated['primary_image']) && in_array($validated['primary_image'], $gallery, true)) {
                $newPrimary = $validated['primary_image'];
                $gallery = array_values(array_filter($gallery, fn (string $path): bool => $path !== $newPrimary));
                if ($product->image) {
                    array_unshift($gallery, $product->image);
                }
                $updateData['image'] = $newPrimary;
            }

            $activeCover = $updateData['image'] ?? $product->image;
            $gallery = array_values(array_unique(array_filter(
                $gallery,
                fn (string $path): bool => $path !== '' && $path !== $activeCover
            )));
            $updateData['gallery_images'] = $gallery !== [] ? array_slice($gallery, 0, 6) : null;

            $product->update($updateData);

            if ($replacedPrimaryViaUpload && $oldPrimaryImage && $oldPrimaryImage !== $activeCover && ! in_array($oldPrimaryImage, $gallery, true)) {
                $this->deleteStoredImage($oldPrimaryImage);
            }
        }

        $this->syncVariantsPricing($product, (int) $validated['price'], $product->is_flash_sale, $product->flash_sale_price, $resolvedUnit);

        return back()->with('success', "Produk \"{$product->name}\" berhasil diperbarui.");
    }

    public function destroyProduct(Request $request, Product $product): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $name = $product->name;
        $oldImage = $product->image;
        $oldGallery = (array) ($product->gallery_images ?? []);

        $product->delete();

        $this->deleteStoredImage($oldImage);
        foreach ($oldGallery as $path) {
            if (is_string($path)) {
                $this->deleteStoredImage($path);
            }
        }

        return back()->with('success', "Produk \"{$name}\" telah dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $products = Product::query()->whereIn('id', $validated['product_ids'])->get();
        $imagesToDelete = [];

        DB::transaction(function () use ($products, &$imagesToDelete): void {
            foreach ($products as $product) {
                if (is_string($product->image)) {
                    $imagesToDelete[] = $product->image;
                }
                foreach ((array) ($product->gallery_images ?? []) as $path) {
                    if (is_string($path)) {
                        $imagesToDelete[] = $path;
                    }
                }
                $product->delete();
            }
        });

        foreach (array_unique($imagesToDelete) as $path) {
            $this->deleteStoredImage($path);
        }

        $count = $products->count();

        return back()->with('success', "{$count} produk terpilih berhasil dihapus permanen.");
    }

    public function bulkBranches(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'store_ids' => ['required', 'array', 'min:1'],
            'store_ids.*' => ['integer', 'exists:stores,id'],
            'action' => ['required', Rule::in(['assign', 'remove'])],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        $productIds = array_values(array_unique(array_map('intval', $validated['product_ids'])));
        $storeIds = array_values(array_unique(array_map('intval', $validated['store_ids'])));
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $storeIds !== [$scopedStoreId], 403);
        $actorId = $request->user()?->id;

        if ($validated['action'] === 'remove') {
            StoreProductStock::query()
                ->whereIn('product_id', $productIds)
                ->whereIn('store_id', $storeIds)
                ->update(['is_available' => false]);

            return back()->with('success', count($productIds).' produk ditarik dari '.count($storeIds).' cabang terpilih.');
        }

        $initialStock = max(0, (int) ($validated['initial_stock'] ?? 0));

        DB::transaction(function () use ($productIds, $storeIds, $initialStock, $actorId): void {
            foreach ($storeIds as $storeId) {
                foreach ($productIds as $productId) {
                    $existing = StoreProductStock::query()
                        ->where('store_id', $storeId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    if (! $existing) {
                        $this->stockService->setStock(
                            $storeId,
                            $productId,
                            $initialStock,
                            'restock',
                            $actorId,
                            'BULK-'.now()->format('Ymd'),
                            'Ditambahkan ke cabang secara massal',
                            true
                        );
                    } else {
                        $targetStock = (! $existing->is_available && $existing->stock === 0 && $initialStock > 0)
                            ? $initialStock
                            : $existing->stock;

                        $this->stockService->setStock(
                            $storeId,
                            $productId,
                            $targetStock,
                            'restock',
                            $actorId,
                            'BULK-'.now()->format('Ymd'),
                            'Diaktifkan kembali di cabang secara massal',
                            true
                        );
                    }
                }
            }
        });

        return back()->with('success', count($productIds).' produk berhasil dimasukkan ke '.count($storeIds).' cabang terpilih.');
    }

    public function toggleBranchAvailability(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'is_available' => ['required', 'boolean'],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);

        $storeId = (int) $validated['store_id'];
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $storeId !== $scopedStoreId, 403);
        $isAvailable = (bool) $validated['is_available'];
        $store = Store::query()->findOrFail($storeId);

        DB::transaction(function () use ($request, $product, $storeId, $isAvailable, $validated): void {
            $existing = StoreProductStock::query()
                ->where('store_id', $storeId)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($isAvailable) {
                $targetStock = $existing
                    ? $existing->stock
                    : max(0, (int) ($validated['initial_stock'] ?? 0));

                $this->stockService->setStock(
                    $storeId,
                    $product->id,
                    $targetStock,
                    'restock',
                    $request->user()?->id,
                    'BRANCH-ON',
                    'Produk mulai dijual di cabang',
                    true
                );
            } elseif ($existing) {
                $existing->update(['is_available' => false]);
            }
        });

        $statusText = $isAvailable ? "mulai dijual di {$store->name}" : "ditarik dari {$store->name}";

        return back()->with('success', "Produk \"{$product->name}\" {$statusText}.");
    }

    public function updateStock(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
            'stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'price' => ['nullable', 'integer', 'min:500'],
            'is_flash_sale' => ['nullable', 'boolean'],
            'flash_sale_price' => ['nullable', 'integer', 'min:500'],
            'movement_type' => ['nullable', 'in:restock,adjustment'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && (int) $validated['store_id'] !== $scopedStoreId, 403);

        $effectiveNormalPrice = ! empty($validated['price']) ? (int) $validated['price'] : $product->price;
        $isFlash = (bool) ($validated['is_flash_sale'] ?? false);
        $flashPrice = $isFlash ? (($validated['flash_sale_price'] ?? null) ?: (int) round($effectiveNormalPrice * 0.75)) : null;

        if ($isFlash && $flashPrice >= $effectiveNormalPrice) {
            $msg = 'Harga Promo Tebus Sore harus lebih rendah dari harga normal cabang.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $branchPriceOverride = (! empty($validated['price']) && (int) $validated['price'] !== $product->price)
            ? (int) $validated['price']
            : null;

        DB::transaction(function () use ($request, $product, $validated, $branchPriceOverride, $isFlash, $flashPrice): void {
            $stockRow = $this->stockService->setStock(
                (int) $validated['store_id'],
                $product->id,
                (int) $validated['stock'],
                $validated['movement_type'] ?? 'adjustment',
                $request->user()?->id,
                'MANUAL-'.now()->format('Ymd'),
                ($validated['notes'] ?? null) ?: 'Pembaruan stok & harga cabang oleh admin',
                true
            );

            $stockRow->update([
                'price' => $branchPriceOverride,
                'is_flash_sale' => $isFlash,
                'flash_sale_price' => $flashPrice,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Stok & harga cabang {$product->name} tersimpan.",
            ]);
        }

        return back()->with('success', "Stok & harga cabang {$product->name} berhasil diperbarui.");
    }

    public function storeVariant(Request $request, Product $product): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'unit_type' => ['required', Rule::in(ProductVariant::UNIT_TYPES)],
            'unit_value' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'price' => ['required', 'integer', 'min:500'],
            'flash_sale_price' => ['nullable', 'integer', 'min:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $resolvedLabel = trim((string) ($validated['label'] ?? ''))
            ?: ProductVariant::formatLabel((float) $validated['unit_value'], (string) $validated['unit_type']);

        $isDefault = (bool) ($validated['is_default'] ?? false);
        if ($isDefault) {
            $product->variants()->update(['is_default' => false]);
        }

        $nextOrder = ((int) $product->variants()->max('sort_order')) + 1;

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'label' => $resolvedLabel,
            'unit_type' => $validated['unit_type'],
            'unit_value' => $validated['unit_value'],
            'price' => (int) $validated['price'],
            'flash_sale_price' => ! empty($validated['flash_sale_price']) && (int) $validated['flash_sale_price'] < (int) $validated['price']
                ? (int) $validated['flash_sale_price']
                : null,
            'is_default' => $isDefault || $product->variants()->count() === 0,
            'sort_order' => $nextOrder,
        ]);

        if ($isDefault) {
            $product->update([
                'unit' => $resolvedLabel,
                'price' => (int) $validated['price'],
            ]);
        }

        return back()->with('success', "Ukuran \"{$resolvedLabel}\" ditambahkan ke {$product->name}.");
    }

    public function destroyVariant(Request $request, ProductVariant $variant): RedirectResponse
    {
        abort_if($this->cannotMutateGlobalCatalog($request), 403);
        $product = $variant->product;
        if ($product && $product->variants()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 varian aktif per produk.');
        }

        $wasDefault = $variant->is_default;
        $label = $variant->label;
        $variant->delete();

        if ($wasDefault && $product) {
            $first = $product->variants()->first();
            if ($first) {
                $first->update(['is_default' => true]);
                $product->update(['unit' => $first->label, 'price' => $first->price]);
            }
        }

        return back()->with('success', "Varian \"{$label}\" berhasil dihapus.");
    }

    private function cannotMutateGlobalCatalog(Request $request): bool
    {
        $user = $request->user();

        return $user === null
            || $user->roleEnum() === UserRole::WarehouseStaff
            || $user->scopedStoreId() !== null;
    }

    private function syncVariantsPricing(
        Product $product,
        int $newPrice,
        bool $isFlashSale,
        ?int $flashSalePrice,
        ?string $newUnit = null
    ): void {
        $variants = $product->variants()->get();
        if ($variants->isEmpty()) {
            return;
        }

        $defaultVariant = $variants->firstWhere('is_default', true) ?? $variants->first();
        $discountRatio = ($isFlashSale && $flashSalePrice && $flashSalePrice < $newPrice)
            ? ($flashSalePrice / $newPrice)
            : null;

        foreach ($variants as $variant) {
            $data = [];

            if ($variant->id === $defaultVariant->id) {
                $data['price'] = $newPrice;
                if ($newUnit !== null) {
                    $data['label'] = $newUnit;
                }
                $data['flash_sale_price'] = $isFlashSale ? $flashSalePrice : null;
            } else {
                $data['flash_sale_price'] = $discountRatio !== null
                    ? max(500, (int) round(($variant->price * $discountRatio) / 100) * 100)
                    : null;
            }

            $variant->update($data);
        }
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(substr($path, 8));
        }
    }
}
