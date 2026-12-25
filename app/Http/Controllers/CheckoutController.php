<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use App\Services\CartService;
use App\Services\FulfillmentService;
use App\Services\GeoRoutingService;
use App\Services\MidtransService;
use App\Services\StockService;
use App\Services\StoreContext;
use App\Services\TaniBoxService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private StoreContext $storeContext,
        private MidtransService $midtransService,
        private FulfillmentService $fulfillmentService,
        private StockService $stockService,
        private TaniBoxService $taniBoxService,
        private VoucherService $voucherService,
        private GeoRoutingService $geoRoutingService,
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
        if (! $store) {
            return redirect()->route('catalog')->with('error', 'Cabang TaniKita sedang tidak tersedia.');
        }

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

        $zones = $this->fulfillmentService->zonesForStore($store);
        $slotsByService = $this->fulfillmentService->availableSlotsByService();
        $isInstantAvailable = $this->fulfillmentService->isInstantAvailable();
        $defaultService = $isInstantAvailable ? 'instant' : 'scheduled';
        $defaultZone = $zones->first();

        $mlQuote = $this->fulfillmentService->quoteCouriersWithMl(
            $store,
            $defaultZone,
            $cart,
            $defaultService
        );

        $defaultCourier = collect($mlQuote['couriers'])->firstWhere('provider', FulfillmentService::DEFAULT_COURIER)
            ?? ($mlQuote['couriers'][0] ?? null);

        $availableVouchers = $this->voucherService->availableForCheckout(
            $request->user(),
            (int) $cart['subtotal'],
            (int) ($defaultCourier['optimized_fee'] ?? 0),
            'delivery',
            FulfillmentService::DEFAULT_COURIER
        );

        $codMaxAmount = FulfillmentService::COD_MAX_AMOUNT;
        $instantFreeSurcharge = FulfillmentService::INSTANT_FREE_SURCHARGE;
        $paymentMethods = MidtransService::paymentMethods();
        $midtransConfigured = $this->midtransService->isConfigured();

        return view('checkout', compact(
            'store',
            'cart',
            'zones',
            'slotsByService',
            'isInstantAvailable',
            'mlQuote',
            'availableVouchers',
            'codMaxAmount',
            'instantFreeSurcharge',
            'checkoutMode',
            'paymentMethods',
            'midtransConfigured'
        ));
    }

    public function optimizeDelivery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'delivery_zone_id' => ['nullable', 'integer', 'exists:store_delivery_zones,id'],
            'delivery_service' => ['nullable', 'in:instant,scheduled'],
            'courier_provider' => ['nullable', 'string', Rule::in(FulfillmentService::courierProviders())],
            'fulfillment_type' => ['nullable', 'in:delivery,pickup'],
            'checkout_mode' => ['nullable', 'in:cart,buy_now,simulator'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
            'distance_km' => ['nullable', 'numeric', 'min:0.2', 'max:50'],
            'route_duration_minutes' => ['nullable', 'numeric', 'min:1', 'max:240'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'weather_override' => ['nullable', 'in:clear,cloudy,light_rain,heavy_rain'],
            'hour_override' => ['nullable', 'integer', 'min:0', 'max:23'],
            'basket_weight_kg' => ['nullable', 'numeric', 'min:0.5', 'max:150'],
            'perishable_ratio' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $store = ! empty($validated['store_id'])
            ? Store::query()->where('is_active', true)->find($validated['store_id'])
            : $this->storeContext->current();

        if (! $store) {
            return response()->json(['ok' => false, 'message' => 'Cabang tidak ditemukan.'], 404);
        }

        $resolvedDistanceKm = isset($validated['distance_km']) ? (float) $validated['distance_km'] : null;
        $resolvedDurationMin = isset($validated['route_duration_minutes']) ? (float) $validated['route_duration_minutes'] : null;
        $routeInfo = null;
        if (isset($validated['delivery_latitude'], $validated['delivery_longitude'])) {
            $routeInfo = $this->geoRoutingService->estimateRoute(
                $store,
                (float) $validated['delivery_latitude'],
                (float) $validated['delivery_longitude']
            );
            $resolvedDistanceKm = (float) $routeInfo['distance_km'];
            $resolvedDurationMin = (float) $routeInfo['duration_minutes'];
        }

        $zone = null;
        if ($routeInfo && ! empty($routeInfo['matched_zone_id'])) {
            $zone = StoreDeliveryZone::query()
                ->where('id', (int) $routeInfo['matched_zone_id'])
                ->where('store_id', $store->id)
                ->where('is_active', true)
                ->first();
        }
        if (! $zone && ! empty($validated['delivery_zone_id'])) {
            $zone = StoreDeliveryZone::query()
                ->where('id', (int) $validated['delivery_zone_id'])
                ->where('store_id', $store->id)
                ->where('is_active', true)
                ->first();
        }
        $zone ??= $this->fulfillmentService->zonesForStore($store)->first();

        $mode = $validated['checkout_mode'] ?? 'cart';
        if ($mode === 'simulator') {
            $cart = [
                'subtotal' => (int) ($validated['subtotal'] ?? 85000),
                'items' => [],
            ];
        } else {
            $cart = $mode === 'buy_now'
                ? $this->cartService->buyNowSummary($store, 'delivery')
                : $this->cartService->summary($store, 'delivery');
            if (isset($validated['subtotal']) && empty($cart['items'])) {
                $cart['subtotal'] = (int) $validated['subtotal'];
            }
        }

        $service = $validated['delivery_service'] ?? 'instant';
        $quote = $this->fulfillmentService->quoteCouriersWithMl(
            $store,
            $zone,
            $cart,
            $service,
            $validated['weather_override'] ?? null,
            isset($validated['hour_override']) ? (int) $validated['hour_override'] : null,
            $resolvedDistanceKm,
            $resolvedDurationMin
        );

        $availableVouchers = null;
        if ($mode !== 'simulator') {
            $fulfillmentType = $validated['fulfillment_type'] ?? 'delivery';
            $courierProvider = $validated['courier_provider'] ?? FulfillmentService::DEFAULT_COURIER;
            $matchedCourier = collect($quote['couriers'])->firstWhere('provider', $courierProvider)
                ?? ($quote['couriers'][0] ?? null);
            $effectiveFee = $fulfillmentType === 'pickup' ? 0 : (int) ($matchedCourier['optimized_fee'] ?? 0);

            $availableVouchers = $this->voucherService->availableForCheckout(
                $request->user(),
                (int) ($cart['subtotal'] ?? 0),
                $effectiveFee,
                $fulfillmentType,
                $courierProvider
            )->values()->all();
        }

        return response()->json([
            'ok' => true,
            'source' => $quote['source'],
            'context' => $quote['context'],
            'serviceability' => $quote['serviceability'] ?? null,
            'nearest_store' => $routeInfo['nearest_store'] ?? null,
            'couriers' => $quote['couriers'],
            'available_vouchers' => $availableVouchers,
        ]);
    }

    public function validateVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'checkout_mode' => ['nullable', 'in:cart,buy_now'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'delivery_service' => ['nullable', 'in:instant,scheduled,pickup'],
            'courier_provider' => ['nullable', 'string', Rule::in(FulfillmentService::courierProviders())],
            'delivery_zone_id' => ['nullable', 'integer', 'exists:store_delivery_zones,id'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_distance_km' => ['nullable', 'numeric', 'min:0.2', 'max:50'],
            'delivery_fee' => ['nullable', 'integer', 'min:0'],
        ]);

        $store = $this->storeContext->current();
        if (! $store) {
            return response()->json(['ok' => false, 'message' => 'Cabang tidak tersedia.'], 422);
        }

        $checkoutMode = $validated['checkout_mode'] ?? 'cart';
        $fulfillmentType = $validated['fulfillment_type'];
        $cart = $checkoutMode === 'buy_now'
            ? $this->cartService->buyNowSummary($store, $fulfillmentType)
            : $this->cartService->summary($store, $fulfillmentType);

        $courier = $validated['courier_provider'] ?? FulfillmentService::DEFAULT_COURIER;
        $service = $fulfillmentType === 'pickup' ? 'pickup' : ($validated['delivery_service'] ?? 'scheduled');
        $resolvedDistanceKm = isset($validated['delivery_distance_km']) ? (float) $validated['delivery_distance_km'] : null;
        $resolvedDurationMin = null;
        if ($fulfillmentType === 'delivery' && isset($validated['delivery_latitude'], $validated['delivery_longitude'])) {
            $routeInfo = $this->geoRoutingService->estimateRoute(
                $store,
                (float) $validated['delivery_latitude'],
                (float) $validated['delivery_longitude']
            );
            $resolvedDistanceKm = (float) $routeInfo['distance_km'];
            $resolvedDurationMin = (float) $routeInfo['duration_minutes'];
        }
        $zone = ! empty($validated['delivery_zone_id'])
            ? StoreDeliveryZone::query()->where('id', (int) $validated['delivery_zone_id'])->where('store_id', $store->id)->first()
            : $this->fulfillmentService->zonesForStore($store)->first();

        $mlQuote = $fulfillmentType === 'delivery'
            ? $this->fulfillmentService->quoteCouriersWithMl($store, $zone, $cart, $service, null, null, $resolvedDistanceKm, $resolvedDurationMin)
            : null;
        $feeCalc = $this->fulfillmentService->calculateFee($store, $fulfillmentType, $service, $zone, (int) $cart['subtotal'], $courier, $mlQuote);

        $result = $this->voucherService->evaluate(
            $validated['code'],
            $request->user(),
            (int) $cart['subtotal'],
            $feeCalc['delivery_fee'],
            $fulfillmentType,
            $courier
        );

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'],
                'discount' => 0,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'],
            'code' => $result['voucher']->code,
            'name' => $result['voucher']->name,
            'type' => $result['voucher']->type,
            'discount' => $result['discount'],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $store = $this->storeContext->current();
        if (! $store) {
            return redirect()->route('catalog')->with('error', 'Cabang TaniKita sedang tidak tersedia.');
        }

        $validPaymentCodes = array_keys(MidtransService::paymentMethods());

        $validated = $request->validate([
            'checkout_mode' => ['nullable', 'in:cart,buy_now'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'fulfillment_type' => ['required', 'in:delivery,pickup'],
            'delivery_service' => ['nullable', 'in:instant,scheduled,pickup'],
            'courier_provider' => ['nullable', 'string', Rule::in(FulfillmentService::courierProviders())],
            'delivery_zone_id' => ['nullable', 'integer', 'exists:store_delivery_zones,id'],
            'delivery_slot' => ['required', 'string', 'max:60'],
            'shipping_address' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:500'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_distance_km' => ['nullable', 'numeric', 'min:0.2', 'max:50'],
            'payment_method' => ['required', 'in:'.implode(',', $validPaymentCodes)],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $fulfillmentType = $validated['fulfillment_type'];
        $requestedService = $validated['delivery_service'] ?? null;
        $deliveryService = $fulfillmentType === 'pickup'
            ? 'pickup'
            : (in_array($requestedService, ['instant', 'scheduled'], true) ? $requestedService : 'scheduled');
        $courierProvider = $fulfillmentType === 'pickup'
            ? 'pickup'
            : ($validated['courier_provider'] ?? FulfillmentService::DEFAULT_COURIER);

        $zone = null;
        $deliveryLat = null;
        $deliveryLng = null;
        $deliveryDistanceKm = null;
        $deliveryDurationMin = null;
        if ($fulfillmentType === 'delivery') {
            if (isset($validated['delivery_latitude'], $validated['delivery_longitude'])) {
                $deliveryLat = round((float) $validated['delivery_latitude'], 7);
                $deliveryLng = round((float) $validated['delivery_longitude'], 7);
                $route = $this->geoRoutingService->estimateRoute($store, $deliveryLat, $deliveryLng);
                $deliveryDistanceKm = (float) $route['distance_km'];
                $deliveryDurationMin = (float) $route['duration_minutes'];
                if (! empty($route['matched_zone_id'])) {
                    $zone = StoreDeliveryZone::query()
                        ->where('id', (int) $route['matched_zone_id'])
                        ->where('store_id', $store->id)
                        ->where('is_active', true)
                        ->first();
                }
            }

            if (! $zone && ! empty($validated['delivery_zone_id'])) {
                $zone = StoreDeliveryZone::query()
                    ->where('id', (int) $validated['delivery_zone_id'])
                    ->where('store_id', $store->id)
                    ->where('is_active', true)
                    ->first();
            }
            $zone ??= $this->fulfillmentService->zonesForStore($store)->first();
        }

        $checkoutMode = $validated['checkout_mode'] ?? 'cart';
        $cart = $checkoutMode === 'buy_now'
            ? $this->cartService->buyNowSummary($store, $fulfillmentType)
            : $this->cartService->summary($store, $fulfillmentType);

        if (empty($cart['items'])) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Keranjang belanja Anda kosong.'], 422);
            }

            return redirect()->route('catalog')->with('error', 'Keranjang belanja Anda kosong.');
        }

        $mlQuote = $fulfillmentType === 'delivery'
            ? $this->fulfillmentService->quoteCouriersWithMl($store, $zone, $cart, $deliveryService, null, null, $deliveryDistanceKm, $deliveryDurationMin)
            : null;

        $feeCalc = $this->fulfillmentService->calculateFee(
            $store,
            $fulfillmentType,
            $deliveryService,
            $zone,
            (int) $cart['subtotal'],
            $courierProvider,
            $mlQuote
        );

        if ($fulfillmentType === 'delivery' && ! $feeCalc['serviceable']) {
            $msg = $feeCalc['unserviceable_reason'] ?? 'Alamat tujuan berada di luar radius layanan kurir yang dipilih. Silakan pindah ke gerai terdekat atau pilih Ambil di Gerai.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->withErrors(['shipping_address' => $msg]);
        }

        $deliveryFee = $feeCalc['delivery_fee'];
        $voucherModel = null;
        $voucherDiscount = 0;

        if (! empty($validated['voucher_code'])) {
            $eval = $this->voucherService->evaluate(
                $validated['voucher_code'],
                $request->user(),
                (int) $cart['subtotal'],
                $deliveryFee,
                $fulfillmentType,
                $courierProvider
            );

            if (! $eval['ok']) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => $eval['message']], 422);
                }

                return back()->withInput()->withErrors(['voucher_code' => $eval['message']]);
            }

            $voucherModel = $eval['voucher'];
            $voucherDiscount = $eval['discount'];
        }

        $grandTotal = max(0, (int) $cart['subtotal'] + $deliveryFee - $voucherDiscount);

        if ($validated['payment_method'] === 'cod' && ! $this->fulfillmentService->isCodAllowed($grandTotal, 'retail')) {
            $msg = 'Pembayaran COD hanya tersedia untuk total pesanan maksimal Rp '.number_format(FulfillmentService::COD_MAX_AMOUNT, 0, ',', '.').'. Silakan pilih QRIS, E-Wallet, atau Virtual Account.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->withErrors(['payment_method' => $msg]);
        }

        $order = DB::transaction(function () use (
            $request,
            $store,
            $validated,
            $cart,
            $fulfillmentType,
            $deliveryService,
            $zone,
            $deliveryLat,
            $deliveryLng,
            $deliveryDistanceKm,
            $feeCalc,
            $deliveryFee,
            $voucherModel,
            $voucherDiscount,
            $grandTotal
        ): Order {
            $requiredByProduct = [];
            $productNames = [];
            foreach ($cart['items'] as $item) {
                $pId = $item['product']->id;
                $requiredByProduct[$pId] = ($requiredByProduct[$pId] ?? 0) + $item['quantity'];
                $productNames[$pId] = $item['product']->name;
            }

            ksort($requiredByProduct);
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
            $invoiceNumber = 'INV-'.preg_replace('/^TK-/', '', $orderNumber);
            $isCod = $validated['payment_method'] === 'cod';
            $isPickup = $fulfillmentType === 'pickup';

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'invoice_number' => $invoiceNumber,
                'user_id' => $request->user()->id,
                'store_id' => $store->id,
                'order_channel' => 'retail',
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'fulfillment_type' => $fulfillmentType,
                'delivery_service' => $deliveryService,
                'courier_provider' => $feeCalc['courier_provider'],
                'courier_service_name' => $feeCalc['courier_service_name'],
                'estimated_eta_minutes' => $feeCalc['eta_minutes'],
                'ml_pricing_snapshot' => $feeCalc['ml_context'],
                'delivery_zone_id' => $zone?->id,
                'delivery_slot' => $validated['delivery_slot'],
                'delivery_date' => $this->fulfillmentService->resolveDeliveryDateFromSlot($validated['delivery_slot']),
                'pickup_code' => $isPickup ? $this->fulfillmentService->generatePickupCode() : null,
                'shipping_address' => $isPickup
                    ? "Ambil di {$store->name} ({$store->address})"
                    : $validated['shipping_address'],
                'delivery_latitude' => $isPickup ? null : $deliveryLat,
                'delivery_longitude' => $isPickup ? null : $deliveryLng,
                'delivery_distance_km' => $isPickup ? null : $deliveryDistanceKm,
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $cart['subtotal'],
                'discount_amount' => $cart['savings'],
                'voucher_id' => $voucherModel?->id,
                'voucher_code' => $voucherModel?->code,
                'voucher_discount' => $voucherDiscount,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $grandTotal,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'unpaid',
                'order_status' => $isCod ? 'confirmed' : 'pending',
                'invoice_issued_at' => now(),
            ]);

            if ($voucherModel && $voucherDiscount > 0) {
                $this->voucherService->redeemLocked($voucherModel, $request->user(), $order, $voucherDiscount);
            }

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
                $this->stockService->recordDelta(
                    $lockedStocks[$productId],
                    -$requiredQty,
                    'sale',
                    $request->user()->id,
                    $order->order_number,
                    'Penjualan retail storefront'
                );
            }

            return $order;
        });

        if ($checkoutMode === 'buy_now') {
            $this->cartService->clearBuyNow();
        } else {
            $this->cartService->clear();
        }

        $snapToken = null;
        if ($order->payment_method !== 'cod' && $order->total_amount > 0) {
            $snapToken = $this->midtransService->createSnapToken($order, $order->payment_method);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }

            $this->midtransService->createMidtransInvoice($order);
        }

        $redirectUrl = route('orders.show', $order->order_number);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'order_number' => $order->order_number,
                'snap_token' => $snapToken,
                'sync_url' => route('orders.sync_payment', $order->order_number),
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()
            ->to($redirectUrl)
            ->with(
                'success',
                $order->payment_method === 'cod'
                    ? 'Pesanan COD berhasil dibuat! Pembayaran dilakukan tunai saat pesanan diterima.'
                    : 'Pesanan berhasil dibuat! Selesaikan pembayaran Anda di bawah ini.'
            );
    }

    public function show(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'store', 'deliveryZone', 'b2bProfile', 'voucher'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        abort_unless($order->isOwnedBy($request->user()), 403);

        if (! in_array($order->payment_method, ['cod', 'b2b_invoice'], true) && $order->payment_status === 'unpaid' && ! $order->snap_token && $this->midtransService->isConfigured()) {
            $snapToken = $this->midtransService->createSnapToken($order, $order->payment_method);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }
        }

        $midtransConfigured = $this->midtransService->isConfigured();

        return view('order-show', compact('order', 'midtransConfigured'));
    }

    public function invoice(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'store', 'b2bProfile', 'voucher'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        abort_unless($order->isOwnedBy($request->user()), 403);

        if (! $order->invoice_number) {
            $order->update([
                'invoice_number' => $order->displayInvoiceNumber(),
                'invoice_issued_at' => $order->invoice_issued_at ?? $order->created_at ?? now(),
            ]);
        }

        return view('order-invoice', compact('order'));
    }

    public function syncPayment(Request $request, string $orderNumber): RedirectResponse|JsonResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->isOwnedBy($request->user()), 403);

        $result = $this->midtransService->syncTransactionStatus($order);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
                'payment_status' => $result['order']->payment_status,
                'payment_status_label' => $result['order']->paymentStatusLabel(),
                'order_status' => $result['order']->order_status,
                'order_status_label' => $result['order']->orderStatusLabel(),
            ]);
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function cancelOrder(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->isOwnedBy($request->user()), 403);

        $actorId = $request->user()?->id;

        $cancelResult = DB::transaction(function () use ($order, $actorId): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->order_status === 'cancelled') {
                return ['ok' => false, 'message' => 'Pesanan ini sudah dibatalkan sebelumnya.'];
            }

            if ($locked->payment_status === 'paid' || ! in_array($locked->order_status, ['pending', 'confirmed'], true)) {
                return ['ok' => false, 'message' => 'Pesanan ini tidak dapat dibatalkan.'];
            }

            if ($locked->order_status === 'confirmed' && ! in_array($locked->payment_method, ['cod', 'b2b_invoice'], true)) {
                return ['ok' => false, 'message' => 'Pesanan yang sudah dikonfirmasi tidak dapat dibatalkan.'];
            }

            $locked->update([
                'order_status' => 'cancelled',
                'payment_status' => $locked->payment_status === 'unpaid' ? 'failed' : $locked->payment_status,
            ]);
            $locked->restoreStock($actorId);
            $this->voucherService->releaseForOrder($locked);

            return ['ok' => true, 'payment_method' => $locked->payment_method];
        });

        if (! $cancelResult['ok']) {
            return back()->with('error', $cancelResult['message']);
        }

        if (! in_array($cancelResult['payment_method'], ['cod', 'b2b_invoice'], true)) {
            $this->midtransService->cancelTransaction($order);
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.');
    }

    public function confirmReceived(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->isOwnedBy($request->user()), 403);

        $error = DB::transaction(function () use ($order): ?string {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->order_status, ['out_for_delivery', 'ready_for_pickup'], true)) {
                return 'Pesanan belum dalam tahap pengantaran atau siap diambil.';
            }

            if ($locked->payment_status !== 'paid' && ! $locked->isNetTerm()) {
                return 'Pembayaran pesanan belum dikonfirmasi lunas oleh kasir/kurir.';
            }

            $locked->update(array_merge(
                ['order_status' => 'completed'],
                $locked->deliveryMilestoneAttributes('completed')
            ));

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', 'Terima kasih! Pesanan telah ditandai selesai.');
    }

    public function simulatePayment(Request $request, string $orderNumber): RedirectResponse
    {
        $demoAllowed = ! app()->isProduction() || (bool) config('app.demo_mode');
        if (! $demoAllowed || config('midtrans.is_production') || $this->midtransService->isConfigured()) {
            abort(403, 'Simulasi pembayaran tidak tersedia saat Midtrans aktif atau di mode produksi.');
        }

        $onlineMethods = implode(',', array_keys(MidtransService::onlinePaymentMethods()));

        $validated = $request->validate([
            'payment_method' => ['required', 'in:'.$onlineMethods],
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
        $orderId = (string) ($payload['order_id'] ?? '');

        Log::info('Midtrans webhook diterima', [
            'order_id' => $orderId,
            'transaction_status' => $payload['transaction_status'] ?? null,
            'payment_type' => $payload['payment_type'] ?? null,
        ]);

        if (! $this->midtransService->verifySignature($payload)) {
            Log::warning('Midtrans webhook signature tidak valid', ['order_id' => $orderId]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if (str_starts_with($orderId, 'TBX-')) {
            $subscription = Subscription::query()->where('subscription_code', $orderId)->first();
            if (! $subscription) {
                return response()->json(['message' => 'Subscription not found'], 404);
            }

            $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));
            if ($grossAmount !== $subscription->monthlyPrice()) {
                return response()->json(['message' => 'Invalid gross amount'], 422);
            }

            $updatedSub = $this->taniBoxService->applyPaymentPayload($subscription, $payload);

            return response()->json([
                'message' => 'OK',
                'subscription_code' => $updatedSub->subscription_code,
                'status' => $updatedSub->status,
                'payment_status' => $updatedSub->payment_status,
            ]);
        }

        $order = Order::query()
            ->where('order_number', $orderId)
            ->orWhere('invoice_number', $orderId)
            ->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));
        if ($grossAmount !== (int) $order->total_amount) {
            return response()->json(['message' => 'Invalid gross amount'], 422);
        }

        $updated = $this->midtransService->applyTransactionStatus($order, $payload);

        return response()->json([
            'message' => 'OK',
            'order_number' => $updated->order_number,
            'payment_status' => $updated->payment_status,
            'order_status' => $updated->order_status,
        ]);
    }
}
