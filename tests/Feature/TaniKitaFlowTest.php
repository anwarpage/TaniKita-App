<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaniKitaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_pages_load_successfully(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('TaniKita')->assertSee('Tebus Segar Sore');
        $this->get(route('catalog'))->assertOk()->assertSee('Katalog TaniKita Store');
        $this->get(route('catalog', ['flash_sale' => 1]))->assertOk();
        $this->get(route('subscriptions.index'))->assertOk()->assertSee('Kotak Panen TaniKita');

        $product = Product::query()->firstOrFail();
        $this->get(route('product.show', $product->slug))->assertOk()->assertSee($product->name);
    }

    public function test_user_can_switch_store_branch(): void
    {
        $secondStore = Store::query()->skip(1)->firstOrFail();

        $this->post(route('store.switch'), ['store_id' => $secondStore->id])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($secondStore->name);
    }

    public function test_guest_cannot_add_to_cart_or_checkout_before_login(): void
    {
        $product = Product::query()->firstOrFail();

        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertUnauthorized();

        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
    }

    public function test_full_cart_checkout_click_and_collect_and_simulated_qris_payment(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'pelanggan@tanikita.id')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->firstOrFail();
        $stockRow = StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $initialStock = $stockRow->stock;

        $this->actingAs($customer);

        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk()->assertJson(['ok' => true, 'cart_count' => 2]);

        $this->patchJson(route('cart.update', $product), [
            'quantity' => 3,
        ])->assertOk()->assertJson(['ok' => true, 'cart_count' => 3]);

        $this->getJson(route('cart.state'))
            ->assertOk()
            ->assertJsonPath('cart.count', 3);

        $this->get(route('cart.index'))->assertOk()->assertSee($product->name);
        $this->get(route('checkout.index'))->assertOk();

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '081234567890',
            'fulfillment_type' => 'pickup',
            'delivery_slot' => 'Sore (17:00 - 20:00 WITA)',
            'notes' => 'Ambil jam 5 sore',
        ]);

        $order = Order::query()->where('customer_email', 'budi@example.com')->firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_number));

        $this->assertEquals($customer->id, $order->user_id);
        $this->assertEquals(0, $order->delivery_fee);
        $this->assertEquals('unpaid', $order->payment_status);
        $this->assertEquals($initialStock - 3, $stockRow->fresh()->stock);

        $this->post(route('orders.simulate', $order->order_number), [
            'payment_method' => 'qris',
        ])->assertRedirect(route('orders.show', $order->order_number));

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('confirmed', $order->order_status);
        $this->assertEquals('qris', $order->payment_method);
    }

    public function test_stock_is_validated_on_cart_and_checkout_and_restored_on_expire(): void
    {
        config(['midtrans.server_key' => 'SB-Mid-server-test-secret']);

        $customer = User::query()->where('email', 'pelanggan@tanikita.id')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $product = Product::query()->firstOrFail();

        $stockRow = StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $stockRow->update(['stock' => 2, 'is_available' => true]);

        $this->actingAs($customer);

        // Adding more than available stock is rejected
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertUnprocessable()->assertJson(['ok' => false]);

        // Add valid quantity 2, then reduce stock before checkout to simulate race
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        $stockRow->update(['stock' => 1]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Budi',
            'customer_email' => 'budi2@example.com',
            'customer_phone' => '081234567890',
            'fulfillment_type' => 'pickup',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
        ])->assertSessionHasErrors('cart');

        // Restore stock to 2, complete checkout, then expire via webhook
        $stockRow->update(['stock' => 2, 'is_available' => true]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Budi',
            'customer_email' => 'budi2@example.com',
            'customer_phone' => '081234567890',
            'fulfillment_type' => 'pickup',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
        ])->assertRedirect();

        $order = Order::query()->where('customer_email', 'budi2@example.com')->firstOrFail();
        $this->assertEquals(0, $stockRow->fresh()->stock);
        $this->assertFalse($stockRow->fresh()->is_available);

        $grossAmount = number_format($order->total_amount, 2, '.', '');
        $sig = hash('sha512', $order->order_number.'202'.$grossAmount.'SB-Mid-server-test-secret');

        $payload = [
            'order_id' => $order->order_number,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'signature_key' => $sig,
            'transaction_status' => 'expire',
        ];

        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();
        $this->assertEquals(2, $stockRow->fresh()->stock);
        $this->assertTrue($stockRow->fresh()->is_available);

        // Duplicate expire webhook must not double-restore stock
        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();
        $this->assertEquals(2, $stockRow->fresh()->stock);
    }

    public function test_user_cannot_view_or_simulate_another_users_order(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $owner = User::query()->where('email', 'pelanggan@tanikita.id')->firstOrFail();
        $otherUser = User::factory()->create(['role' => 'customer']);
        $store = Store::query()->firstOrFail();

        $order = Order::query()->create([
            'order_number' => 'TK-TEST-IDOR01',
            'user_id' => $owner->id,
            'store_id' => $store->id,
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '081234567890',
            'fulfillment_type' => 'pickup',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
            'subtotal' => 20000,
            'discount_amount' => 0,
            'delivery_fee' => 0,
            'total_amount' => 20000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->actingAs($otherUser)
            ->get(route('orders.show', $order->order_number))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post(route('orders.simulate', $order->order_number), ['payment_method' => 'qris'])
            ->assertForbidden();
    }

    public function test_midtrans_webhook_verifies_signature_amount_and_prevents_downgrade(): void
    {
        config(['midtrans.server_key' => 'SB-Mid-server-test-secret']);

        $store = Store::query()->firstOrFail();
        $order = Order::query()->create([
            'order_number' => 'TK-TEST-9999',
            'store_id' => $store->id,
            'customer_name' => 'Rina',
            'customer_email' => 'rina@example.com',
            'customer_phone' => '081299998888',
            'fulfillment_type' => 'delivery',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. Ahmad Yani KM 5',
            'subtotal' => 50000,
            'discount_amount' => 0,
            'delivery_fee' => 10000,
            'total_amount' => 60000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        // Invalid signature rejected
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '60000.00',
            'signature_key' => 'invalid',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // Wrong gross_amount with valid signature rejected
        $wrongAmtSig = hash('sha512', $order->order_number.'2001000.00SB-Mid-server-test-secret');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '1000.00',
            'signature_key' => $wrongAmtSig,
            'transaction_status' => 'settlement',
        ])->assertUnprocessable();

        // Valid signature & amount settles order
        $validSignature = hash('sha512', $order->order_number.'20060000.00SB-Mid-server-test-secret');

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '60000.00',
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'mid-tx-12345',
        ])->assertOk();

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('confirmed', $order->order_status);
        $this->assertEquals('qris', $order->payment_method);

        // Late expire webhook cannot downgrade a paid order
        $expireSig = hash('sha512', $order->order_number.'20260000.00SB-Mid-server-test-secret');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $order->order_number,
            'status_code' => '202',
            'gross_amount' => '60000.00',
            'signature_key' => $expireSig,
            'transaction_status' => 'expire',
        ])->assertOk();

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('confirmed', $order->order_status);
    }

    public function test_admin_dashboard_protected_and_enforces_order_status_rules(): void
    {
        $customer = User::query()->where('email', 'pelanggan@tanikita.id')->firstOrFail();
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin Store');

        $paidOrder = Order::query()->where('payment_status', 'paid')->firstOrFail();
        $this->actingAs($admin)->patchJson(route('admin.orders.status', $paidOrder), [
            'order_status' => 'completed',
        ])->assertOk()->assertJson(['ok' => true, 'order_status' => 'completed']);

        // Unpaid order cannot be marked completed
        $store = Store::query()->firstOrFail();
        $product = Product::query()->firstOrFail();
        $stockRow = StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $beforeStock = $stockRow->stock;

        $unpaidOrder = Order::query()->create([
            'order_number' => 'TK-TEST-UNPAID1',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'fulfillment_type' => 'delivery',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
            'shipping_address' => 'Jl. Test',
            'subtotal' => 15000,
            'discount_amount' => 0,
            'delivery_fee' => 10000,
            'total_amount' => 25000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);
        OrderItem::query()->create([
            'order_id' => $unpaidOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => $product->unit,
            'unit_price' => 15000,
            'quantity' => 2,
            'subtotal' => 30000,
        ]);

        $this->actingAs($admin)->patchJson(route('admin.orders.status', $unpaidOrder), [
            'order_status' => 'completed',
        ])->assertUnprocessable();

        // Cancelling unpaid order via admin restores stock
        $this->actingAs($admin)->patchJson(route('admin.orders.status', $unpaidOrder), [
            'order_status' => 'cancelled',
        ])->assertOk();
        $this->assertEquals($beforeStock + 2, $stockRow->fresh()->stock);
    }

    public function test_multi_variant_cart_and_isolated_buy_now_checkout(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = User::query()->where('email', 'pelanggan@tanikita.id')->firstOrFail();
        $store = Store::query()->where('is_active', true)->orderBy('id')->firstOrFail();

        // Verify new e-grocery categories exist
        $this->assertDatabaseHas('categories', ['slug' => 'daging-unggas']);
        $this->assertDatabaseHas('categories', ['slug' => 'susu-olahan']);
        $this->assertDatabaseHas('categories', ['slug' => 'sembako-minyak']);

        $tomat = Product::query()->with('variants')->where('sku', 'TK-SYR-001')->firstOrFail();
        $tomat500g = $tomat->variants->firstWhere('label', '500 gr');
        $tomat1kg = $tomat->variants->firstWhere('label', '1 kg');
        $this->assertNotNull($tomat500g);
        $this->assertNotNull($tomat1kg);

        $daging = Product::query()->with('variants')->where('sku', 'TK-DGG-001')->firstOrFail();
        $daging250g = $daging->variants->firstWhere('label', '250 gr');
        $this->assertNotNull($daging250g);

        $this->actingAs($customer);

        // 1. Add 2 × 500 gr Tomat to main cart -> total measurement should be "1 kg"
        $this->postJson(route('cart.add'), [
            'product_id' => $tomat->id,
            'variant_id' => $tomat500g->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('cart.items.0.unit', '500 gr')
            ->assertJsonPath('cart.items.0.total_measurement', '1 kg');

        // 2. Trigger Buy Now on Daging Sapi 250 gr (qty 2 = 500 gr)
        $buyNowResp = $this->postJson(route('checkout.buy_now'), [
            'product_id' => $daging->id,
            'variant_id' => $daging250g->id,
            'quantity' => 2,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->get($buyNowResp->json('redirect'))
            ->assertOk()
            ->assertSee('Checkout Beli Langsung')
            ->assertSee($daging->name)
            ->assertSee('500 gr');

        // 3. Complete Buy Now checkout
        $dagingStockBefore = $daging->stockForStore($store->id);

        $this->post(route('checkout.store'), [
            'checkout_mode' => 'buy_now',
            'customer_name' => 'Siti Aminah',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '081234500001',
            'fulfillment_type' => 'pickup',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
        ])->assertRedirect();

        $order = Order::query()->with('items')->where('customer_email', 'siti@example.com')->firstOrFail();
        $this->assertCount(1, $order->items);
        $this->assertEquals($daging->id, $order->items[0]->product_id);
        $this->assertEquals($daging250g->id, $order->items[0]->product_variant_id);
        $this->assertEquals('250 gr', $order->items[0]->unit);
        $this->assertEquals($daging250g->price * 2, $order->subtotal);
        $this->assertEquals($dagingStockBefore - 2, $daging->fresh()->stockForStore($store->id));

        // 4. Verify main cart STILL has 2 × 500 gr Tomat untouched!
        $this->getJson(route('cart.state'))
            ->assertOk()
            ->assertJsonPath('cart.count', 2)
            ->assertJsonPath('cart.items.0.id', $tomat->id);
    }
}
