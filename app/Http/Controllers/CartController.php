<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\MlServiceClient;
use App\Services\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private StoreContext $storeContext,
        private MlServiceClient $mlClient,
    ) {}

    public function index(Request $request): View
    {
        $store = $this->storeContext->current();
        $cart = $this->cartService->summary($store, 'delivery');
        $cartProductIds = collect($cart['items'])->map(fn ($item) => (int) $item['product']->id)->unique()->values()->all();
        $upsellRecommendations = $this->mlClient->recommendProducts(
            $store,
            $request->user(),
            $cartProductIds,
            null,
            'cart',
            4
        );

        return view('cart', compact('store', 'cart', 'upsellRecommendations'));
    }

    public function state(): JsonResponse
    {
        $store = $this->storeContext->current();

        return response()
            ->json([
                'ok' => true,
                'cart' => $this->cartService->toClientPayload($store),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $store = $this->storeContext->current();
        $product = Product::query()->with('variants')->where('is_active', true)->findOrFail($validated['product_id']);
        $variant = $this->resolveVariant($product, $validated['variant_id'] ?? null);
        $variantId = $variant?->id ?? 0;

        $addQty = (int) ($validated['quantity'] ?? 1);
        $availableStock = $store ? $product->stockForStore($store->id) : 0;
        $targetTotalQty = $this->cartService->totalQuantityForProduct($product->id) + $addQty;

        if ($availableStock <= 0 || $targetTotalQty > $availableStock) {
            $message = $availableStock <= 0
                ? "Stok {$product->name} di cabang ini sedang habis."
                : "Stok {$product->name} hanya tersisa {$availableStock}.";

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                    'cart_count' => $this->cartService->count(),
                    'cart' => $this->cartService->toClientPayload($store),
                ], 422);
            }

            return back()->with('error', $message);
        }

        $this->cartService->add($product->id, $addQty, $variantId);
        $unitSuffix = $variant ? " ({$variant->label})" : '';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "{$product->name}{$unitSuffix} masuk keranjang",
                'cart_count' => $this->cartService->count(),
                'cart' => $this->cartService->toClientPayload($store),
            ]);
        }

        return back()->with('success', "{$product->name}{$unitSuffix} ditambahkan ke keranjang.");
    }

    public function update(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
            'variant_id' => ['nullable', 'integer'],
        ]);

        $store = $this->storeContext->current();
        $qty = (int) $validated['quantity'];
        $product->loadMissing('variants');

        $variantId = array_key_exists('variant_id', $validated) && $validated['variant_id'] !== null
            ? ($this->resolveVariant($product, (int) $validated['variant_id'])?->id ?? 0)
            : null;

        if ($qty > 0) {
            $availableStock = $store ? $product->stockForStore($store->id) : 0;
            $currentForVariant = $variantId !== null
                ? $this->cartService->quantityOf($product->id, $variantId)
                : $this->cartService->totalQuantityForProduct($product->id);
            $otherVariantsQty = max(0, $this->cartService->totalQuantityForProduct($product->id) - $currentForVariant);

            if (! $product->is_active || ($otherVariantsQty + $qty) > $availableStock) {
                $message = $availableStock <= 0
                    ? "Stok {$product->name} di cabang ini sedang habis."
                    : "Stok {$product->name} hanya tersisa {$availableStock}.";

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => $message,
                        'cart_count' => $this->cartService->count(),
                        'cart' => $this->cartService->toClientPayload($store),
                    ], 422);
                }

                return back()->with('error', $message);
            }
        }

        $this->cartService->update($product->id, $qty, $variantId);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $qty > 0 ? 'Jumlah diperbarui' : "{$product->name} dihapus",
                'cart_count' => $this->cartService->count(),
                'cart' => $this->cartService->toClientPayload($store),
            ]);
        }

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function remove(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $variantId = $request->input('variant_id');
        $this->cartService->remove($product->id, $variantId !== null ? (int) $variantId : null);

        if ($request->expectsJson()) {
            $store = $this->storeContext->current();

            return response()->json([
                'ok' => true,
                'message' => "{$product->name} dihapus dari keranjang",
                'cart_count' => $this->cartService->count(),
                'cart' => $this->cartService->toClientPayload($store),
            ]);
        }

        return back()->with('success', "{$product->name} dihapus dari keranjang.");
    }

    private function resolveVariant(Product $product, ?int $variantId): ?ProductVariant
    {
        if ($variantId && $variantId > 0) {
            return $product->variants->firstWhere('id', $variantId) ?? $product->defaultVariant();
        }

        return $product->defaultVariant();
    }
}
