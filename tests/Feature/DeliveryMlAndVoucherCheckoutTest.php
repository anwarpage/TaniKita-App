<?php

namespace Tests\Feature;

use App\Jobs\SyncMlModelsJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use App\Models\StoreProductStock;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\MidtransService;
use App\Services\VoucherService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DeliveryMlAndVoucherCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.ml.enabled' => false]);
    }

    public function test_checkout_defaults_to_taniexpress_and_supports_third_party_couriers(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $zone = StoreDeliveryZone::query()->where('store_id', $store->id)->firstOrFail();
        $product = Product::query()->where('sku', 'TK-VYFKFT')->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($customer);

        // 1. Default checkout omits courier_provider -> uses TaniExpress
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Default TaniExpress',
            'customer_email' => 'te@example.com',
            'customer_phone' => '081312345678',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. Hasan Basri No. 12',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $teOrder = Order::query()->where('customer_email', 'te@example.com')->firstOrFail();
        $this->assertEquals('taniexpress', $teOrder->courier_provider);
        $this->assertStringContainsString('TaniExpress', (string) $teOrder->courier_service_name);
        $this->assertNotNull($teOrder->ml_pricing_snapshot);

        // 2. Selecting GoSend charges 3PL rate > TaniExpress rate
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Partner GoSend',
            'customer_email' => 'gosend@example.com',
            'customer_phone' => '081312345679',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'gosend',
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. Hasan Basri No. 12',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $gsOrder = Order::query()->where('customer_email', 'gosend@example.com')->firstOrFail();
        $this->assertEquals('gosend', $gsOrder->courier_provider);
        $this->assertEquals('GoSend Instant', $gsOrder->courier_service_name);
        $this->assertGreaterThan($teOrder->delivery_fee, $gsOrder->delivery_fee);
    }

    public function test_ml_delivery_optimize_endpoint_integrates_with_microservice_and_falls_back_gracefully(): void
    {
        config(['services.ml.enabled' => true, 'services.ml.url' => 'http://ml.test:8001']);

        Http::fake([
            'http://ml.test:8001/v1/eta/predict' => Http::sequence()
                ->push([
                    'source' => 'ml-service',
                    'model_version' => '2.1.0',
                    'algorithm' => 'Monotonic HistGradientBoostingRegressor',
                    'prediction' => [
                        'eta_minutes' => 56,
                        'eta_p10_minutes' => 48,
                        'eta_p50_minutes' => 56,
                        'eta_p90_minutes' => 66,
                        'baseline_eta_minutes' => 38,
                        'delay_multiplier' => 1.38,
                        'eta_source' => 'ml_regression',
                    ],
                    'context' => [
                        'distance_km' => 6.0,
                        'weather' => 'heavy_rain',
                        'weather_label' => 'Hujan Deras',
                        'rain_mm' => 9.8,
                        'rain_intensity' => 0.95,
                        'temperature_c' => 24.5,
                        'weather_source' => 'simulation',
                        'traffic_index' => 0.88,
                        'traffic_label' => 'Padat / Macet',
                        'hour_wita' => 17,
                        'basket_weight_kg' => 2.0,
                        'store_load_index' => 0.2,
                    ],
                ], 200)
                ->push([], 500),
        ]);

        $response = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 6,
            'weather_override' => 'heavy_rain',
            'hour_override' => 17,
            'subtotal' => 80000,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'ml-service')
            ->assertJsonPath('context.weather_label', 'Hujan Deras')
            ->assertJsonPath('context.delay_multiplier', 1.38)
            ->assertJsonPath('couriers.0.provider', 'taniexpress');

        $te = collect($response->json('couriers'))->firstWhere('provider', 'taniexpress');
        $this->assertGreaterThan($te['baseline_fee'], $te['optimized_fee']);

        // Second request receives 500 from ML microservice -> graceful fallback
        $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 10,
            'weather_override' => 'light_rain',
            'hour_override' => 18,
            'subtotal' => 70000,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'fallback')
            ->assertJsonPath('couriers.0.provider', 'taniexpress');
    }

    public function test_ml_retraining_dataset_ingests_only_verified_actual_delivery_minutes(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $zone = StoreDeliveryZone::query()->where('store_id', $store->id)->firstOrFail();

        $baselineRecords = count(SyncMlModelsJob::buildDataset()['delivery_records']);

        // 1. Pending/in-progress order with only estimated_eta_minutes must NOT enter training records
        Order::query()->create([
            'order_number' => 'TK-TEST-NOACTUAL',
            'invoice_number' => 'INV-TEST-NOACTUAL',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_channel' => 'retail',
            'customer_name' => 'No Actual',
            'customer_email' => 'noactual@example.com',
            'customer_phone' => '081300000001',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'estimated_eta_minutes' => 42,
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Instan Hari Ini',
            'shipping_address' => 'Jl. Sultan Adam',
            'delivery_distance_km' => 5.2,
            'subtotal' => 60000,
            'delivery_fee' => 12000,
            'total_amount' => 72000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);

        $this->assertCount($baselineRecords, SyncMlModelsJob::buildDataset()['delivery_records']);

        // 2. Completing a dispatched order after 36 minutes records actual_delivery_minutes and enters training set
        $dispatchedOrder = Order::query()->create([
            'order_number' => 'TK-TEST-ACTUAL36',
            'invoice_number' => 'INV-TEST-ACTUAL36',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_channel' => 'retail',
            'customer_name' => 'Actual Ground Truth',
            'customer_email' => 'actual@example.com',
            'customer_phone' => '081300000002',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'estimated_eta_minutes' => 45,
            'dispatched_at' => now()->subMinutes(36),
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Instan Hari Ini',
            'shipping_address' => 'Jl. Sultan Adam',
            'delivery_distance_km' => 5.2,
            'subtotal' => 60000,
            'delivery_fee' => 12000,
            'total_amount' => 72000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'order_status' => 'out_for_delivery',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.confirm_received', $dispatchedOrder->order_number))
            ->assertRedirect();

        $dispatchedOrder->refresh();
        $this->assertEquals('completed', $dispatchedOrder->order_status);
        $this->assertNotNull($dispatchedOrder->delivered_at);
        $this->assertEquals(36, $dispatchedOrder->actual_delivery_minutes);

        $records = SyncMlModelsJob::buildDataset()['delivery_records'];
        $this->assertCount($baselineRecords + 1, $records);
        $this->assertContains(36, array_column($records, 'actual_delivery_minutes'));

        // 3. Completing a SCHEDULED delivery order must NOT record actual_delivery_minutes (avoids slot-wait skew)
        $scheduledOrder = Order::query()->create([
            'order_number' => 'TK-TEST-SCHED-SKIP',
            'invoice_number' => 'INV-TEST-SCHED-SKIP',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_channel' => 'retail',
            'customer_name' => 'Scheduled Skip',
            'customer_email' => 'sched-skip@example.com',
            'customer_phone' => '081300000003',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'estimated_eta_minutes' => 60,
            'dispatched_at' => now()->subMinutes(45),
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Hari Ini · Sore (17:00 - 20:00 WITA)',
            'shipping_address' => 'Jl. Sultan Adam',
            'delivery_distance_km' => 5.2,
            'subtotal' => 60000,
            'delivery_fee' => 12000,
            'total_amount' => 72000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'order_status' => 'out_for_delivery',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.confirm_received', $scheduledOrder->order_number))
            ->assertRedirect();

        $scheduledOrder->refresh();
        $this->assertEquals('completed', $scheduledOrder->order_status);
        $this->assertNull($scheduledOrder->actual_delivery_minutes);
        $this->assertCount($baselineRecords + 1, SyncMlModelsJob::buildDataset()['delivery_records']);
    }

    public function test_voucher_validation_redemption_courier_restriction_and_release_on_cancel(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $zone = StoreDeliveryZone::query()->where('store_id', $store->id)->firstOrFail();
        $product = Product::query()->where('sku', 'TK-QECVRT')->firstOrFail(); // Rp 87.500

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 30, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        // TANIEXPRESS rejected for GoSend courier
        $this->postJson(route('voucher.validate'), [
            'code' => 'TANIEXPRESS',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'gosend',
            'delivery_zone_id' => $zone->id,
        ])->assertUnprocessable();

        // TANI55 valid for Rp 87.500 (>= Rp 75.000): 15% = Rp 13.125
        $this->postJson(route('voucher.validate'), [
            'code' => 'tani55',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'delivery_zone_id' => $zone->id,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('code', 'TANI55')
            ->assertJsonPath('discount', 13125);

        $voucher = Voucher::query()->where('code', 'TANI55')->firstOrFail();
        $usedBefore = $voucher->used_count;

        // Redeem on checkout
        $this->post(route('checkout.store'), [
            'customer_name' => 'Voucher User',
            'customer_email' => 'voucher@example.com',
            'customer_phone' => '081355551111',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. Lambung Mangkurat No. 5',
            'payment_method' => 'qris',
            'voucher_code' => 'TANI55',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'voucher@example.com')->firstOrFail();
        $this->assertEquals('TANI55', $order->voucher_code);
        $this->assertEquals(13125, $order->voucher_discount);
        $this->assertEquals($order->subtotal + $order->delivery_fee - 13125, $order->total_amount);
        $this->assertEquals($usedBefore + 1, $voucher->fresh()->used_count);

        // Cancelling order releases voucher quota back
        $this->post(route('orders.cancel', $order->order_number))->assertRedirect();
        $this->assertEquals($usedBefore, $voucher->fresh()->used_count);
    }

    public function test_shopping_summary_vertical_arithmetic_is_exact_across_cart_checkout_order_and_invoice(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $zone = StoreDeliveryZone::query()->where('store_id', $store->id)->firstOrFail();

        // Pick an active flash sale product with real discount
        $promoProduct = Product::query()
            ->where('is_active', true)
            ->where('is_flash_sale', true)
            ->whereNotNull('flash_sale_price')
            ->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $promoProduct->id)
            ->update(['stock' => 40, 'is_available' => true]);

        $this->actingAs($customer);
        $cartResponse = $this->postJson(route('cart.add'), ['product_id' => $promoProduct->id, 'quantity' => 2])
            ->assertOk()
            ->json('cart');

        $this->assertGreaterThan(0, $cartResponse['savings']);
        $this->assertSame(
            $cartResponse['subtotal'],
            $cartResponse['original_subtotal'] - $cartResponse['savings']
        );
        $this->assertSame(
            $cartResponse['total'],
            $cartResponse['original_subtotal'] - $cartResponse['savings'] + $cartResponse['delivery_fee']
        );

        // Optimize delivery also returns updated voucher eligibility list
        $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'cart',
            'delivery_zone_id' => $zone->id,
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'fulfillment_type' => 'delivery',
        ])
            ->assertOk()
            ->assertJsonStructure(['ok', 'source', 'context', 'couriers', 'available_vouchers']);

        // Complete order and verify Order Detail & Invoice vertical totals
        $this->post(route('checkout.store'), [
            'customer_name' => 'Math Check',
            'customer_email' => 'math@example.com',
            'customer_phone' => '081344445555',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. A. Yani KM 5',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'math@example.com')->firstOrFail();
        $this->assertGreaterThan(0, $order->discount_amount);
        $this->assertSame(
            $order->total_amount,
            $order->grossSubtotal() - $order->discount_amount + $order->delivery_fee - $order->voucher_discount
        );

        $grossFormatted = 'Rp '.number_format($order->grossSubtotal(), 0, ',', '.');
        $discountFormatted = number_format($order->discount_amount, 0, ',', '.');

        $this->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Total Harga Produk')
            ->assertSee($grossFormatted)
            ->assertSee($discountFormatted);

        $this->get(route('orders.invoice', $order->order_number))
            ->assertOk()
            ->assertSee('Total Harga Produk')
            ->assertSee($grossFormatted)
            ->assertSee($discountFormatted);
    }

    public function test_geo_search_reverse_route_and_pinpoint_checkout_persist_real_distance(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '', 'services.google_maps.api_key' => '']);

        Http::fake([
            'https://photon.komoot.io/api/*' => Http::response([
                'features' => [
                    [
                        'geometry' => ['coordinates' => [114.6027, -3.3025]],
                        'properties' => [
                            'name' => 'Jl. Sultan Adam',
                            'district' => 'Sungai Miai',
                            'city' => 'Banjarmasin',
                        ],
                    ],
                ],
            ], 200),
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'display_name' => 'Jl. Sultan Adam, Sungai Miai, Banjarmasin Utara, Kalimantan Selatan',
                    'name' => 'Jl. Sultan Adam',
                    'lat' => '-3.3025000',
                    'lon' => '114.6027000',
                    'address' => [
                        'road' => 'Jl. Sultan Adam',
                        'suburb' => 'Sungai Miai',
                        'city' => 'Banjarmasin',
                    ],
                ],
            ], 200),
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Jl. Sultan Adam No. 45, Sungai Miai, Banjarmasin',
                'address' => [
                    'road' => 'Jl. Sultan Adam',
                    'house_number' => '45',
                    'suburb' => 'Sungai Miai',
                    'city' => 'Banjarmasin',
                ],
            ], 200),
            'https://router.project-osrm.org/route/v1/driving/*' => Http::response([
                'routes' => [
                    [
                        'distance' => 4850.0,
                        'duration' => 720.0,
                        'geometry' => [
                            'coordinates' => [
                                [114.5908, -3.3194],
                                [114.5965, -3.3112],
                                [114.6027, -3.3025],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // 1. Address autocomplete
        $this->getJson(route('geo.search', ['q' => 'Sultan Adam']))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('items.0.short_name', 'Jl. Sultan Adam');

        // 2. Reverse geocode manual pin
        $this->getJson(route('geo.reverse', ['lat' => -3.3025, 'lng' => 114.6027]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'nominatim');

        // 3. Road distance estimation + zone matching
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $this->postJson(route('geo.route'), [
            'lat' => -3.3025,
            'lng' => 114.6027,
            'store_id' => $store->id,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('route_source', 'osrm')
            ->assertJsonPath('distance_km', 4.85)
            ->assertJsonPath('within_coverage', true);

        // 4. Checkout with pinpoint persists delivery coordinates & authoritative distance_km
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $product = Product::query()->where('sku', 'TK-VYFKFT')->firstOrFail();
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Pinpoint User',
            'customer_email' => 'pinpoint@example.com',
            'customer_phone' => '081377778888',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. Sultan Adam No. 45, Banjarmasin',
            'delivery_latitude' => -3.3025,
            'delivery_longitude' => 114.6027,
            'delivery_distance_km' => 4.85,
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'pinpoint@example.com')->firstOrFail();
        $this->assertEqualsWithDelta(-3.3025, $order->delivery_latitude, 0.0001);
        $this->assertEqualsWithDelta(114.6027, $order->delivery_longitude, 0.0001);
        $this->assertEqualsWithDelta(4.85, $order->delivery_distance_km, 0.05);
    }

    public function test_google_maps_mode_uses_places_geocoding_and_directions_polyline_and_recovers_after_fallback(): void
    {
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();

        // 1. Open-road fallback is NOT cached: transient failure recovers on next request
        config(['services.google_maps.api_key' => '']);
        Http::fake([
            'https://router.project-osrm.org/route/v1/driving/*' => Http::sequence()
                ->push([], 503)
                ->push([
                    'routes' => [[
                        'distance' => 3600.0,
                        'duration' => 540.0,
                        'geometry' => [
                            'coordinates' => [
                                [114.5908, -3.3194],
                                [114.5980, -3.3120],
                                [114.6050, -3.3040],
                            ],
                        ],
                    ]],
                ], 200),
        ]);

        $this->postJson(route('geo.route'), [
            'lat' => -3.3040,
            'lng' => 114.6050,
            'store_id' => $store->id,
        ])
            ->assertOk()
            ->assertJsonPath('route_source', 'haversine');

        $this->postJson(route('geo.route'), [
            'lat' => -3.3040,
            'lng' => 114.6050,
            'store_id' => $store->id,
        ])
            ->assertOk()
            ->assertJsonPath('route_source', 'osrm')
            ->assertJsonPath('distance_km', 3.6)
            ->assertJsonCount(3, 'geometry');

        // 2. Official Google Maps API mode when GOOGLE_MAPS_API_KEY is configured
        config(['services.google_maps.api_key' => 'test-gmaps-key']);
        Http::fake([
            'https://maps.googleapis.com/maps/api/place/textsearch/json*' => Http::response([
                'status' => 'OK',
                'results' => [[
                    'name' => 'Duta Mall Banjarmasin',
                    'formatted_address' => 'Jl. A. Yani KM 2, Banjarmasin, Kalimantan Selatan',
                    'geometry' => ['location' => ['lat' => -3.3245, 'lng' => 114.6033]],
                ]],
            ], 200),
            'https://maps.googleapis.com/maps/api/geocode/json*' => Http::response([
                'status' => 'OK',
                'results' => [[
                    'formatted_address' => 'Jl. A. Yani KM 2, Melayu, Banjarmasin Tengah, Kalimantan Selatan',
                ]],
            ], 200),
            'https://maps.googleapis.com/maps/api/directions/json*' => Http::response([
                'status' => 'OK',
                'routes' => [[
                    'overview_polyline' => ['points' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@'],
                    'legs' => [[
                        'distance' => ['value' => 4250],
                        'duration' => ['value' => 600],
                        'duration_in_traffic' => ['value' => 780],
                        'steps' => [
                            ['polyline' => ['points' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@']],
                        ],
                    ]],
                ]],
            ], 200),
        ]);

        $this->getJson(route('geo.search', ['q' => 'Duta Mall']))
            ->assertOk()
            ->assertJsonPath('items.0.source', 'google')
            ->assertJsonPath('items.0.short_name', 'Duta Mall Banjarmasin');

        $this->getJson(route('geo.reverse', ['lat' => -3.3245, 'lng' => 114.6033]))
            ->assertOk()
            ->assertJsonPath('source', 'google');

        $this->postJson(route('geo.route'), [
            'lat' => -3.3245,
            'lng' => 114.6033,
            'store_id' => $store->id,
        ])
            ->assertOk()
            ->assertJsonPath('route_source', 'google')
            ->assertJsonPath('distance_km', 4.25)
            ->assertJsonPath('duration_minutes', 13)
            ->assertJsonCount(3, 'geometry');
    }

    public function test_progressive_pricing_monotonicity_hyperlocal_shield_subsidy_cap_and_radius_guardrails(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '', 'services.google_maps.api_key' => '']);

        $distances = [0.64, 1.5, 2.5, 5.0, 10.0, 15.0, 20.0, 25.0, 40.0];
        $prevInstantFee = 0;
        $prevScheduledFee = 0;

        foreach ($distances as $dist) {
            $instRes = $this->postJson(route('delivery.optimize'), [
                'checkout_mode' => 'simulator',
                'delivery_service' => 'instant',
                'distance_km' => $dist,
                'weather_override' => 'clear',
                'hour_override' => 10,
                'subtotal' => 50000,
            ])->assertOk()->json();

            $schedRes = $this->postJson(route('delivery.optimize'), [
                'checkout_mode' => 'simulator',
                'delivery_service' => 'scheduled',
                'distance_km' => $dist,
                'weather_override' => 'clear',
                'hour_override' => 10,
                'subtotal' => 50000,
            ])->assertOk()->json();

            $teInst = collect($instRes['couriers'])->firstWhere('provider', 'taniexpress');
            $teSched = collect($schedRes['couriers'])->firstWhere('provider', 'taniexpress');

            $this->assertNotNull($teInst);
            $this->assertNotNull($teSched);
            $this->assertGreaterThanOrEqual($prevInstantFee, $teInst['raw_ml_fee'], "Instant fee must be monotonic at {$dist} km");
            $this->assertGreaterThanOrEqual($prevScheduledFee, $teSched['raw_ml_fee'], "Scheduled fee must be monotonic at {$dist} km");

            $prevInstantFee = $teInst['raw_ml_fee'];
            $prevScheduledFee = $teSched['raw_ml_fee'];
        }

        // 1. Hyperlocal 0.64 km affordability & storm surge shield (never Rp 13.500!)
        $shortClear = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 0.64,
            'weather_override' => 'clear',
            'hour_override' => 10,
            'subtotal' => 50000,
        ])->assertOk()->json();
        $teShortClear = collect($shortClear['couriers'])->firstWhere('provider', 'taniexpress');
        $this->assertSame(6500, $teShortClear['optimized_fee']);

        $shortStorm = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 0.64,
            'weather_override' => 'heavy_rain',
            'hour_override' => 17,
            'subtotal' => 50000,
        ])->assertOk()->json();
        $teShortStorm = collect($shortStorm['couriers'])->firstWhere('provider', 'taniexpress');
        $this->assertLessThanOrEqual(7000, $teShortStorm['optimized_fee']);
        $this->assertTrue((bool) ($teShortStorm['fee_breakdown']['surge_shield_applied'] ?? false));

        // 2. Long-haul 40 km realistic economic tariff (never Rp 45k) & marked unserviceable for retail
        $long40 = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'scheduled',
            'distance_km' => 40.0,
            'weather_override' => 'clear',
            'hour_override' => 10,
            'subtotal' => 50000,
        ])->assertOk()->json();
        $te40 = collect($long40['couriers'])->firstWhere('provider', 'taniexpress');
        $this->assertGreaterThanOrEqual(90000, $te40['raw_ml_fee']);
        $this->assertFalse((bool) $te40['serviceable']);
        $this->assertFalse((bool) ($long40['serviceability']['scheduled_available'] ?? true));

        // 3. Free-delivery subsidy cap (Rp 15.000): 3 km becomes Rp 0, 12 km gets capped Rp 15.000 subsidy
        $nearSub = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 3.0,
            'weather_override' => 'clear',
            'hour_override' => 10,
            'subtotal' => 200000,
        ])->assertOk()->json();
        $teNearSub = collect($nearSub['couriers'])->firstWhere('provider', 'taniexpress');
        $this->assertTrue((bool) $teNearSub['is_free']);
        $this->assertSame(0, $teNearSub['optimized_fee']);

        $farSub = $this->postJson(route('delivery.optimize'), [
            'checkout_mode' => 'simulator',
            'delivery_service' => 'instant',
            'distance_km' => 12.0,
            'weather_override' => 'clear',
            'hour_override' => 10,
            'subtotal' => 200000,
        ])->assertOk()->json();
        $teFarSub = collect($farSub['couriers'])->firstWhere('provider', 'taniexpress');
        $this->assertFalse((bool) $teFarSub['is_free']);
        $this->assertSame(15000, $teFarSub['free_delivery_subsidy']);
        $this->assertSame($teFarSub['raw_ml_fee'] - 15000, $teFarSub['optimized_fee']);

        // 4. Server-side checkout radius enforcement: 24 km blocked for Instant (> 20 km), allowed for Scheduled (<= 30 km), 40 km blocked for both
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->where('sku', 'TK-VYFKFT')->firstOrFail();
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        Http::fake([
            'https://router.project-osrm.org/route/v1/driving/*' => Http::sequence()
                ->push([
                    'routes' => [[
                        'distance' => 24000.0,
                        'duration' => 2400.0,
                        'geometry' => ['coordinates' => [[114.5888, -3.2912], [114.7495, -3.4436]]],
                    ]],
                ], 200)
                ->push([
                    'routes' => [[
                        'distance' => 40000.0,
                        'duration' => 3900.0,
                        'geometry' => ['coordinates' => [[114.5888, -3.2912], [114.8492, -3.4148]]],
                    ]],
                ], 200),
        ]);

        // 24 km Instant -> rejected (422)
        $this->postJson(route('checkout.store'), [
            'customer_name' => 'Radius Instant Guard',
            'customer_email' => 'rad-inst@example.com',
            'customer_phone' => '081366661111',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'courier_provider' => 'taniexpress',
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. A. Yani KM 24',
            'delivery_latitude' => -3.4436,
            'delivery_longitude' => 114.7495,
            'payment_method' => 'qris',
        ])->assertUnprocessable();

        // 24 km Scheduled -> allowed (<= 30 km)
        $this->postJson(route('checkout.store'), [
            'customer_name' => 'Radius Scheduled Ok',
            'customer_email' => 'rad-sched@example.com',
            'customer_phone' => '081366662222',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'delivery_slot' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. A. Yani KM 24',
            'delivery_latitude' => -3.4436,
            'delivery_longitude' => 114.7495,
            'payment_method' => 'qris',
        ])->assertOk()->assertJsonPath('ok', true);

        // 40 km Scheduled -> rejected (> 30 km)
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->postJson(route('checkout.store'), [
            'customer_name' => 'Radius 40km Guard',
            'customer_email' => 'rad-40@example.com',
            'customer_phone' => '081366663333',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'delivery_slot' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. Sekumpul Martapura 40km',
            'delivery_latitude' => -3.4148,
            'delivery_longitude' => 114.8492,
            'payment_method' => 'qris',
        ])->assertUnprocessable();
    }

    public function test_midtrans_snap_payload_balances_voucher_discount_and_webhook_expiry_releases_voucher(): void
    {
        config([
            'midtrans.server_key' => 'SB-Mid-server-test-key',
            'midtrans.client_key' => '',
        ]);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $zone = StoreDeliveryZone::query()->where('store_id', $store->id)->firstOrFail();
        $product = Product::query()->where('sku', 'TK-QECVRT')->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 20, 'is_available' => true]);

        $voucher = Voucher::query()->where('code', 'TANI55')->firstOrFail();
        $usedBefore = $voucher->used_count;

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Midtrans Voucher Check',
            'customer_email' => 'midtrans-voucher@example.com',
            'customer_phone' => '081355552222',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'scheduled',
            'courier_provider' => 'taniexpress',
            'delivery_zone_id' => $zone->id,
            'delivery_slot' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. Sultan Adam No. 10',
            'payment_method' => 'qris',
            'voucher_code' => 'TANI55',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'midtrans-voucher@example.com')->firstOrFail();
        $this->assertGreaterThan(0, $order->voucher_discount);

        // 1. Midtrans Snap payload must include voucher discount line so sum(item_details) === gross_amount
        $payload = app(MidtransService::class)->buildSnapPayload($order, 'qris');
        $itemsSum = array_reduce(
            $payload['item_details'],
            static fn (int $carry, array $item): int => $carry + ($item['price'] * $item['quantity']),
            0
        );
        $this->assertSame($order->total_amount, $payload['transaction_details']['gross_amount']);
        $this->assertSame($payload['transaction_details']['gross_amount'], $itemsSum);
        $this->assertTrue(
            collect($payload['item_details'])->contains(fn (array $item): bool => $item['price'] === -$order->voucher_discount)
        );

        // 2. Signed Midtrans expire webhook restores stock AND releases voucher usage
        $statusCode = '202';
        $grossAmount = number_format($order->total_amount, 2, '.', '');
        $signature = hash('sha512', $order->order_number.$statusCode.$grossAmount.'SB-Mid-server-test-key');

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'expire',
            'payment_type' => 'qris',
            'transaction_id' => 'TX-EXP-001',
        ])->assertOk();

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame($usedBefore, $voucher->fresh()->used_count);
        $this->assertDatabaseMissing('voucher_usages', ['order_id' => $order->id]);
    }

    public function test_voucher_per_user_limit_locked_and_admin_cancel_releases_voucher_while_completed_is_immutable(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->where('sku', 'TK-QECVRT')->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 25, 'is_available' => true]);

        $voucher = Voucher::query()->where('code', 'PANENBARU')->firstOrFail(); // per_user_limit = 1
        $usedBefore = $voucher->used_count;

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Single Use Guard',
            'customer_email' => 'single-use@example.com',
            'customer_phone' => '081355553333',
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Ambil Besok · Pagi (08:00 - 11:00 WITA)',
            'payment_method' => 'qris',
            'voucher_code' => 'PANENBARU',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'single-use@example.com')->firstOrFail();
        $this->assertSame($usedBefore + 1, $voucher->fresh()->used_count);

        // Concurrent second redemption by same user must fail inside redeemLocked()
        $threw = false;
        try {
            app(VoucherService::class)->redeemLocked($voucher, $customer, $order, 10000);
        } catch (ValidationException) {
            $threw = true;
        }
        $this->assertTrue($threw, 'Expected redeemLocked() to enforce per_user_limit under concurrency');

        // Admin cancellation releases voucher usage & restores stock
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['order_status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame($usedBefore, $voucher->fresh()->used_count);
        $this->assertSame(0, VoucherUsage::query()->where('order_id', $order->id)->count());

        // Completed order cannot be rolled back to cancelled by admin
        $completedOrder = Order::query()->where('order_status', 'completed')->firstOrFail();
        $this->actingAs($admin)
            ->patchJson(route('admin.orders.status', $completedOrder), ['order_status' => 'cancelled'])
            ->assertUnprocessable();
        $this->assertSame('completed', $completedOrder->fresh()->order_status);
    }
}
