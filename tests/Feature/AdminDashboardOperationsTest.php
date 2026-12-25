<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_executive_dashboard_renders_across_period_ranges_and_branch_filters(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $store = Store::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['range' => 30, 'store_id' => $store->id]))
            ->assertOk()
            ->assertSee('Ringkasan Bisnis & Operasional')
            ->assertSee('Omzet Lunas (30 Hari)')
            ->assertSee('Rata-Rata Order (AOV · 30 Hari)')
            ->assertSee('Tingkat Penyelesaian (30 Hari)');
    }

    public function test_orders_queue_tabs_and_filtered_csv_export_respect_active_filters(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->firstOrFail();

        $overdueOrder = Order::query()->create([
            'order_number' => 'TK-B2B-OVERDUE-01',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_channel' => 'b2b',
            'customer_name' => 'Hotel Banjar Raya',
            'customer_email' => 'hotel@example.com',
            'customer_phone' => '081200001111',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'b2b_morning',
            'delivery_slot' => '06:00 - 08:00',
            'shipping_address' => 'Jl. Lambung Mangkurat No. 1',
            'subtotal' => 500000,
            'delivery_fee' => 0,
            'total_amount' => 500000,
            'payment_method' => 'b2b_invoice',
            'payment_term_days' => 14,
            'payment_due_at' => now()->subDays(3),
            'payment_status' => 'unpaid',
            'order_status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['queue' => 'overdue']))
            ->assertOk()
            ->assertSee($overdueOrder->order_number);

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.orders.export', ['queue' => 'overdue', 'q' => 'TK-B2B-OVERDUE-01']))
            ->assertOk();

        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('TK-B2B-OVERDUE-01', $csvContent);
        $this->assertSame(2, count(array_filter(explode("\n", trim($csvContent)))));
    }

    public function test_bulk_status_advances_eligible_orders_and_enforces_store_scoping(): void
    {
        $stores = Store::query()->orderBy('id')->limit(2)->get();
        [$storeA, $storeB] = [$stores[0], $stores[1]];

        $warehouse = User::query()->where('email', 'gudang@tanikita.id')->firstOrFail();
        $warehouse->update(['assigned_store_id' => $storeA->id]);
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();

        $orderStoreA = Order::query()->create([
            'order_number' => 'TK-BULK-A1',
            'user_id' => $customer->id,
            'store_id' => $storeA->id,
            'order_channel' => 'retail',
            'customer_name' => 'Nadia',
            'customer_email' => $customer->email,
            'customer_phone' => '081233334444',
            'fulfillment_type' => 'delivery',
            'delivery_service' => 'instant',
            'delivery_slot' => '10:00 - 12:00',
            'shipping_address' => 'Banjarmasin',
            'subtotal' => 75000,
            'delivery_fee' => 10000,
            'total_amount' => 85000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'order_status' => 'confirmed',
        ]);

        $orderStoreB = Order::query()->create([
            'order_number' => 'TK-BULK-B1',
            'user_id' => $customer->id,
            'store_id' => $storeB->id,
            'order_channel' => 'retail',
            'customer_name' => 'Budi',
            'customer_email' => $customer->email,
            'customer_phone' => '081255556666',
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => '10:00 - 12:00',
            'shipping_address' => 'Banjarbaru',
            'subtotal' => 50000,
            'delivery_fee' => 0,
            'total_amount' => 50000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($warehouse)
            ->post(route('admin.orders.bulk_status'), [
                'action' => 'advance',
                'order_ids' => [$orderStoreA->id, $orderStoreB->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Store A order advanced from confirmed -> preparing; Store B order untouched due to scoping
        $this->assertSame('preparing', $orderStoreA->fresh()->order_status);
        $this->assertSame('confirmed', $orderStoreB->fresh()->order_status);
    }

    public function test_all_redesigned_admin_pages_render_for_super_admin(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();

        $routes = [
            'admin.dashboard',
            'admin.orders.index',
            'admin.inventory.index',
            'admin.promos.index',
            'admin.tanibox.index',
            'admin.b2b.index',
            'admin.customers.index',
            'admin.categories.index',
            'admin.stores.index',
            'admin.team.index',
            'admin.settings.payments',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }
}
