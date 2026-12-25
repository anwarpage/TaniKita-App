<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use App\Models\StoreProductStock;
use App\Models\User;
use App\Services\FulfillmentService;
use App\Services\MidtransService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FulfillmentAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_delivery_zone_and_instant_fee_calculation_plus_pickup_code_generation(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $farZone = StoreDeliveryZone::query()
            ->where('store_id', $store->id)
            ->orderByDesc('delivery_fee')
            ->firstOrFail();

        $product = Product::query()->where('sku', 'TK-VYFKFT')->firstOrFail();
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($customer);

        // 1. Instant delivery to Zone 3 -> charges zone fee + instant_extra_fee
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Zona Test',
            'customer_email' => 'zona@example.com',
            'customer_phone' => '081311112222',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'delivery_zone_id' => $farZone->id,
            'delivery_slot' => 'Instan Hari Ini (Estimasi 60–90 menit)',
            'shipping_address' => 'Jl. Pinggiran Kota No. 99',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $deliveryOrder = Order::query()->where('customer_email', 'zona@example.com')->firstOrFail();
        $expectedFarDistance = max(1.0, ($farZone->min_distance_km + $farZone->max_distance_km) / 2.0);
        $this->assertEquals($farZone->id, $deliveryOrder->delivery_zone_id);
        $this->assertEquals(
            FulfillmentService::calculateProgressiveBaseFee($expectedFarDistance, 'instant', 'taniexpress'),
            $deliveryOrder->delivery_fee
        );
        $this->assertNull($deliveryOrder->pickup_code);

        // 2. Pickup mode -> Rp 0 delivery fee + generates Fore-style PK-XXXX pickup code
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->post(route('checkout.store'), [
            'customer_name' => 'Pickup Test',
            'customer_email' => 'pickup@example.com',
            'customer_phone' => '081311113333',
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Ambil Sekarang (Siap dalam 15–30 menit)',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $pickupOrder = Order::query()->where('customer_email', 'pickup@example.com')->firstOrFail();
        $this->assertEquals(0, $pickupOrder->delivery_fee);
        $this->assertNotNull($pickupOrder->pickup_code);
        $this->assertMatchesRegularExpression('/^PK-\d{4}$/', $pickupOrder->pickup_code);
    }

    public function test_cod_is_rejected_when_order_total_exceeds_500k_cap(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $expensive = Product::query()->where('sku', 'TK-QECVRT')->firstOrFail(); // Rp 87.500
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $expensive->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($customer);
        // 8 × 76.000 = Rp 608.000 (> Rp 500.000 COD cap)
        $this->postJson(route('cart.add'), ['product_id' => $expensive->id, 'quantity' => 8])->assertOk();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Big Order COD',
            'customer_email' => 'bigcod@example.com',
            'customer_phone' => '081311114444',
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Ambil Sekarang (Siap dalam 15–30 menit)',
            'payment_method' => 'cod',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_payment_method_logos_exist_as_valid_svgs_and_render_on_checkout(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->where('sku', 'TK-VYFKFT')->firstOrFail();
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 20, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        $response = $this->get(route('checkout.index'))->assertOk();

        foreach (MidtransService::onlinePaymentMethods() as $method) {
            $this->assertNotEmpty($method['logo']);
            $path = public_path($method['logo']);
            $this->assertFileExists($path);

            $svg = file_get_contents($path);
            $this->assertIsString($svg);
            $this->assertStringContainsString('<svg', $svg);
            $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);

            $response->assertSee($method['logo'], false);
        }
    }

    public function test_cart_persists_when_returning_to_catalog_and_checkout_collapses_long_item_lists(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $products = Product::query()->where('is_active', true)->limit(5)->get();
        $this->assertCount(5, $products);

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->whereIn('product_id', $products->pluck('id'))
            ->update(['stock' => 20, 'is_available' => true]);

        $this->actingAs($customer);
        foreach ($products as $p) {
            $this->postJson(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1])->assertOk();
        }

        // Visit checkout (should show collapsible toggle for > 3 items)
        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Lihat semua (5 produk)', false);

        // Return to catalog -> cart session must not reset and state endpoint sends no-store
        $this->get(route('catalog'))->assertOk();
        $stateRes = $this->getJson(route('cart.state'))
            ->assertOk()
            ->assertJsonPath('cart.count', 5);

        $this->assertStringContainsString('no-store', (string) $stateRes->headers->get('Cache-Control'));
    }

    public function test_invoice_renders_promo_discount_in_red(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $promoProduct = Product::query()
            ->where('is_active', true)
            ->where('is_flash_sale', true)
            ->whereNotNull('flash_sale_price')
            ->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $promoProduct->id)
            ->update(['stock' => 20, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $promoProduct->id, 'quantity' => 1])->assertOk();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Promo Invoice Test',
            'customer_email' => 'promo-inv@example.com',
            'customer_phone' => '081311115555',
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Ambil Sekarang (Siap dalam 15–30 menit)',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'promo-inv@example.com')->firstOrFail();
        $this->assertGreaterThan(0, $order->discount_amount);

        $this->get(route('orders.invoice', $order->order_number))
            ->assertOk()
            ->assertSee('text-[#C8322B]', false)
            ->assertSee('Diskon Promo Katalog', false);
    }

    public function test_delivery_cannot_bypass_shipping_fee_via_pickup_service_and_cod_cannot_self_mark_paid(): void
    {
        config(['midtrans.server_key' => 'test-server-key', 'midtrans.client_key' => 'test-client-key']);

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->where('is_active', true)->where('price', '<', 50000)->firstOrFail();

        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 20, 'is_available' => true]);

        $this->actingAs($customer);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        // Attempt free-delivery exploit: delivery + delivery_service=pickup
        $this->post(route('checkout.store'), [
            'customer_name' => 'Exploit Guard',
            'customer_email' => 'guard@example.com',
            'customer_phone' => '081399990000',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. Lambung Mangkurat No. 1',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'guard@example.com')->firstOrFail();
        $this->assertEquals('scheduled', $order->delivery_service);
        $this->assertGreaterThan(0, $order->delivery_fee);

        // Unpaid COD cannot be self-marked as paid/completed by customer
        $order->update(['order_status' => 'out_for_delivery', 'payment_status' => 'unpaid']);
        $this->post(route('orders.confirm_received', $order->order_number))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertEquals('unpaid', $order->payment_status);
        $this->assertEquals('out_for_delivery', $order->order_status);

        // Midtrans Invoice Link webhook (using invoice_number INV-...) resolves the order
        $grossAmount = number_format($order->total_amount, 2, '.', '');
        $sig = hash('sha512', $order->invoice_number.'200'.$grossAmount.'test-server-key');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->invoice_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $sig,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-INV-TEST',
        ])->assertOk()->assertJsonPath('payment_status', 'paid');
    }
}
