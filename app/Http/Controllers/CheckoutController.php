<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreProductStock;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private StoreContext $storeContext,
        private MidtransService $midtransService,
    ) {}

    public function buyNow(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $store = $this->storeContext->current();
        $product = Product::query()->with('variants')->where('is_active', true)->findOrFail($validated['product_id']);
        $variantId = isset($validated['variant_id']) && (int) $validated['variant_id'] > 0
            ? ($product->variants->firstWhere('id', (int) $validated['variant_id'])?->id ?? $product->defaultVariant()?->id ?? 0)
            : ($product->defaultVariant()?->id ?? 0);

        $qty = (int) ($validated['quantity'] ?? 1);
        $availableStock = $store ? $product->stockForStore($store->id) : 0;

        if ($availableStock <= 0 || $qty > $availableStock) {
            $message = $availableStock <= 0
                ? "Stok {$product->name} di cabang ini sedang habis."
                : "Stok {$product->name} hanya tersisa {$availableStock}.";

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $this->cartService->setBuyNow($product->id, $qty, $variantId);
        $redirectUrl = route('checkout.index', ['mode' => 'buy_now']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $store = $this->storeContext->current();
        $checkoutMode = $request->query('mode') === 'buy_now' ? 'buy_now' : 'cart';
        $cart = $checkoutMode === 'buy_now'
            ? $this->cartService->buyNowSummary($store, 'delivery')
            : $this->cartService->summary($store, 'delivery');

        if (empty($cart['items'])) {
            return redirect()->route('catalog')->with(
                'error',
                $checkoutMode === 'buy_now'
                    ? 'Produk beli langsung tidak ditemukan. Silakan pilih produk terlebih dahulu.'
                    : 'Keranjang belanja masih kosong. Yuk pilih bahan segar dulu!'
            );
        }

        $slots = [
            'Instan (Estimasi 60–90 menit)',
            'Pagi (08:00 - 11:00 WITA)',
            'Siang (13:00 - 16:00 WITA)',
            'Sore (17:00 - 20:00 WITA)',
        ];

        return view('checkout', compact('store', 'cart', 'slots', 'checkoutMode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $store = $this->storeContext->current();
        if (! $store) {
            return redirect()->route('catalog')->with('error', 'Cabang TaniKita sedang tidak tersedia.');
        }

        $validated = $request->validate([
            'checkout_mode' => ['nullable', 'in:cart,buy_now'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'delivery_slot' => ['required', 'string', 'max:60'],
            'shipping_address' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $checkoutMode = $validated['checkout_mode'] ?? 'cart';
        $cart = $checkoutMode === 'buy_now'
            ? $this->cartService->buyNowSummary($store, $validated['fulfillment_type'])
            : $this->cartService->summary($store, $validated['fulfillment_type']);

        if (empty($cart['items'])) {
            return redirect()->route('catalog')->with('error', 'Keranjang belanja Anda kosong.');
        }

        $order = DB::transaction(function () use ($request, $store, $validated, $cart) {
            // Aggregate required stock per product_id (supports multiple variants of same product)
            $requiredByProduct = [];
            $productNames = [];
            foreach ($cart['items'] as $item) {
                $pId = $item['product']->id;
                $requiredByProduct[$pId] = ($requiredByProduct[$pId] ?? 0) + $item['quantity'];
                $productNames[$pId] = $item['product']->name;
            }

            $lockedStocks = [];
            foreach ($requiredByProduct as $productId => $requiredQty) {
                $stockRow = StoreProductStock::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                $available = ($stockRow && $stockRow->is_available) ? $stockRow->stock : 0;
                if ($available < $requiredQty) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$productNames[$productId]} di {$store->name} tidak mencukupi (tersisa {$available}).",
                    ]);
                }

                $lockedStocks[$productId] = $stockRow;
            }

            $orderNumber = 'TK-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $request->user()->id,
                'store_id' => $store->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'fulfillment_type' => $validated['fulfillment_type'],
                'delivery_slot' => $validated['delivery_slot'],
                'shipping_address' => $validated['fulfillment_type'] === 'delivery'
                    ? $validated['shipping_address']
                    : "Ambil di {$store->name} ({$store->address})",
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $cart['subtotal'],
                'discount_amount' => $cart['savings'],
                'delivery_fee' => $cart['delivery_fee'],
                'total_amount' => $cart['total'],
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
            ]);

            foreach ($cart['items'] as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_variant_id' => $item['variant']?->id,
                    'product_name' => $item['product']->name,
                    'unit' => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            foreach ($requiredByProduct as $productId => $requiredQty) {
                $stockRow = $lockedStocks[$productId];
                $remaining = $stockRow->stock - $requiredQty;
                $stockRow->update([
                    'stock' => $remaining,
                    'is_available' => $remaining > 0,
                ]);
            }

            return $order;
        });

        // Clear only the relevant session bucket (Buy Now preserves main cart!)
        if ($checkoutMode === 'buy_now') {
            $this->cartService->clearBuyNow();
        } else {
            $this->cartService->clear();
        }

        $snapToken = $this->midtransService->createSnapToken($order);
        if ($snapToken) {
            $order->update(['snap_token' => $snapToken]);
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran.');
    }

    public function show(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'store'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        abort_unless($order->isOwnedBy($request->user()), 403);

        if ($order->payment_status === 'unpaid' && ! $order->snap_token && $this->midtransService->isConfigured()) {
            $snapToken = $this->midtransService->createSnapToken($order);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }
        }

        $midtransConfigured = $this->midtransService->isConfigured();

        return view('order-show', compact('order', 'midtransConfigured'));
    }

    public function simulatePayment(Request $request, string $orderNumber): RedirectResponse
    {
        if (app()->isProduction() || config('midtrans.is_production') || $this->midtransService->isConfigured()) {
            abort(403, 'Simulasi pembayaran tidak tersedia saat Midtrans aktif atau di mode produksi.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:qris,gopay,bca_va,bni_va,bri_va'],
        ]);

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->isOwnedBy($request->user()), 403);

        if ($order->payment_status !== 'unpaid' || $order->order_status === 'cancelled') {
            return redirect()
                ->route('orders.show', $order->order_number)
                ->with('error', 'Pesanan ini sudah diproses atau tidak lagi dapat dibayar.');
        }

        $this->midtransService->applyTransactionStatus($order, [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => $validated['payment_method'],
            'transaction_id' => 'SIM-'.strtoupper(Str::random(10)),
            'simulated' => true,
        ]);

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', 'Pembayaran berhasil dikonfirmasi! Pesanan Anda segera disiapkan oleh cabang.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->midtransService->verifySignature($payload)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = Order::query()->where('order_number', $payload['order_id'] ?? '')->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));
        if ($grossAmount !== (int) $order->total_amount) {
            return response()->json(['message' => 'Invalid gross amount'], 422);
        }

        $this->midtransService->applyTransactionStatus($order, $payload);

        return response()->json(['message' => 'OK']);
    }
}
