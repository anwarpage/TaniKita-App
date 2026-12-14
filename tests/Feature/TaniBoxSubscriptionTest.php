<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaniBoxSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tanibox_requires_login_and_activates_automatically_via_midtrans_webhook(): void
    {
        config(['midtrans.server_key' => 'SB-Mid-server-tbx-secret']);

        // Guest redirected to login when subscribing
        $this->post(route('tanibox.store'), [
            'plan_slug' => 'keluarga',
        ])->assertRedirect(route('login'));

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();

        $response = $this->actingAs($customer)->post(route('tanibox.store'), [
            'plan_slug' => 'keluarga',
            'delivery_day' => 'Setiap Senin',
            'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
            'customer_name' => 'Nadia TaniBox',
            'customer_phone' => '081355556666',
            'shipping_address' => 'Jl. Pramuka No. 20, Banjarmasin',
            'payment_method' => 'bca_va',
        ]);

        $sub = Subscription::query()->where('customer_phone', '081355556666')->firstOrFail();
        $response->assertRedirect(route('tanibox.payment', $sub->subscription_code));

        $this->assertStringStartsWith('TBX-', $sub->subscription_code);
        $this->assertEquals(499000, $sub->price_per_month);
        $this->assertEquals('awaiting_payment', $sub->status);
        $this->assertEquals('unpaid', $sub->payment_status);

        // Simulate Midtrans webhook settlement for TBX-
        $gross = number_format($sub->price_per_month, 2, '.', '');
        $sig = hash('sha512', $sub->subscription_code.'200'.$gross.'SB-Mid-server-tbx-secret');

        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $sub->subscription_code,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sig,
            'transaction_status' => 'settlement',
            'payment_type' => 'bca_va',
            'transaction_id' => 'mid-tbx-999',
        ])->assertOk()->assertJson([
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('paid', $sub->payment_status);
        $this->assertEquals(4, $sub->deliveries_remaining);
        $this->assertCount(4, $sub->deliveries);

        // Admin marks delivery #1 delivered -> deliveries_remaining drops to 3
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $firstDelivery = $sub->deliveries()->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.tanibox.deliveries.update', $firstDelivery), [
            'status' => 'delivered',
            'notes' => 'Diterima oleh pemilik rumah',
        ])->assertRedirect();

        $this->assertEquals(3, $sub->fresh()->deliveries_remaining);
        $this->assertEquals('delivered', $firstDelivery->fresh()->status);
    }
}
