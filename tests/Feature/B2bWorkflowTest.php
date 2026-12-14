<?php

namespace Tests\Feature;

use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B2bWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_applies_b2b_gets_approved_and_submits_wholesale_po_with_net_terms(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $b2bManager = User::query()->where('email', 'b2b@tanikita.id')->firstOrFail();
        $store = Store::query()->firstOrFail();

        // 1. Customer submits B2B partner application
        $this->actingAs($customer)->post(route('b2b.apply'), [
            'company_name' => 'Warung Soto Banjar Asli',
            'business_type' => 'restaurant',
            'preferred_store_id' => $store->id,
            'pic_name' => 'Nadia Owner',
            'pic_phone' => '081344445555',
            'tax_id' => '01.234.567.8-731.000',
            'business_address' => 'Jl. Veteran No. 55, Banjarmasin',
            'estimated_monthly_spend' => 8000000,
        ])->assertRedirect(route('b2b.portal'));

        $profile = B2bProfile::query()->where('user_id', $customer->id)->firstOrFail();
        $this->assertEquals('pending', $profile->status);

        // 2. B2B Manager approves with 10% discount, NET 7, credit limit Rp 5.000.000
        $this->actingAs($b2bManager)->patch(route('admin.b2b.profiles.update', $profile), [
            'status' => 'approved',
            'discount_percent' => 10,
            'payment_term_days' => 7,
            'credit_limit' => 5000000,
        ])->assertRedirect();

        $profile->refresh();
        $this->assertTrue($profile->isApproved());
        $this->assertEquals(10, $profile->discount_percent);

        // 3. Prepare product with enough stock
        $product = Product::query()->where('sku', 'TK-SSU-001')->firstOrFail();
        $stockRow = StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $stockRow->update(['stock' => 50, 'is_available' => true]);

        // Below MOQ is rejected
        $this->actingAs($customer)->post(route('b2b.po.store'), [
            'items' => [$product->id => 2],
            'delivery_slot' => 'Subuh B2B · 05:30 - 07:30 WITA',
            'delivery_date' => now()->addDay()->toDateString(),
            'payment_method' => 'b2b_invoice',
        ])->assertSessionHasErrors('items');

        // Valid MOQ (10 units) succeeds, deducts stock, logs StockMovement, sets NET 7 due date
        $this->actingAs($customer)->post(route('b2b.po.store'), [
            'items' => [$product->id => 10],
            'delivery_slot' => 'Subuh B2B · 05:30 - 07:30 WITA',
            'delivery_date' => now()->addDay()->toDateString(),
            'payment_method' => 'b2b_invoice',
            'po_reference' => 'PO-SOTO-001',
        ])->assertRedirect();

        $order = Order::query()->where('po_number', 'PO-SOTO-001')->firstOrFail();
        $this->assertEquals('b2b', $order->order_channel);
        $this->assertEquals('confirmed', $order->order_status);
        $this->assertEquals(7, $order->payment_term_days);
        $this->assertNotNull($order->payment_due_at);
        $this->assertEquals($product->b2bUnitPrice($profile) * 10, $order->subtotal);
        $this->assertEquals(40, $stockRow->fresh()->stock);

        $this->assertTrue(StockMovement::query()
            ->where('reference', $order->order_number)
            ->where('type', 'sale')
            ->where('quantity_change', -10)
            ->exists());
    }

    public function test_rfq_submission_and_b2b_credit_limit_guard(): void
    {
        $b2bUser = User::query()->where('email', 'kafe@tanikita.id')->firstOrFail();
        $profile = $b2bUser->b2bProfile()->firstOrFail();
        $store = $profile->preferredStore;

        // Guest cannot submit anonymous untracked RFQ (redirected to login)
        $this->post(route('b2b.rfq'), [
            'company_name' => 'Anonim Tanpa Akun',
            'contact_name' => 'Anonim',
            'contact_phone' => '081200000000',
            'items_summary' => 'Beras 100 kg',
        ])->assertRedirect(route('login'));
        $this->assertFalse(B2bQuote::query()->where('company_name', 'Anonim Tanpa Akun')->exists());

        // Logged-in customer RFQ submission records user_id, email, and quote_number
        $this->actingAs($b2bUser)->post(route('b2b.rfq'), [
            'company_name' => 'Hotel Rattan Inn',
            'contact_name' => 'Chef Riko',
            'contact_phone' => '081299001122',
            'items_summary' => 'Salmon Steak 50 pack, Ultra Milk 60 karton',
            'requested_delivery_date' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();

        $quote = B2bQuote::query()->where('company_name', 'Hotel Rattan Inn')->firstOrFail();
        $this->assertEquals($b2bUser->id, $quote->user_id);
        $this->assertEquals($b2bUser->email, $quote->contact_email);
        $this->assertStringStartsWith('RFQ-', (string) $quote->quote_number);

        // B2B Manager can respond with quoted_total & admin_notes
        $b2bManager = User::query()->where('email', 'b2b@tanikita.id')->firstOrFail();
        $this->actingAs($b2bManager)->patch(route('admin.b2b.quotes.update', $quote), [
            'status' => 'quoted',
            'quoted_total' => 4250000,
            'admin_notes' => 'Siap kirim subuh dari Hub Kayutangi.',
        ])->assertRedirect();

        $quote->refresh();
        $this->assertEquals('quoted', $quote->status);
        $this->assertEquals(4250000, $quote->quoted_total);
        $this->assertEquals($b2bManager->id, $quote->responded_by);
        $this->assertNotNull($quote->responded_at);

        // Customer sees tracked RFQ & quote price on /b2b
        $this->actingAs($b2bUser)->get(route('b2b.index'))
            ->assertOk()
            ->assertSee($quote->quote_number)
            ->assertSee('4.250.000');

        // Set tiny credit limit so NET PO exceeds limit and gets blocked
        $profile->update(['credit_limit' => 50000]);
        $product = Product::query()->where('sku', 'TK-SSU-001')->firstOrFail();
        StoreProductStock::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->update(['stock' => 50, 'is_available' => true]);

        $this->actingAs($b2bUser)->post(route('b2b.po.store'), [
            'items' => [$product->id => 10],
            'delivery_slot' => 'Subuh B2B · 05:30 - 07:30 WITA',
            'delivery_date' => now()->addDay()->toDateString(),
            'payment_method' => 'b2b_invoice',
        ])->assertSessionHasErrors('payment_method');
    }
}
