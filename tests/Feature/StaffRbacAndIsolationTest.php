<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\StaffInvitation;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRbacAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_and_admin_cannot_shop_or_checkout_on_storefront(): void
    {
        $superAdmin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $warehouse = User::query()->where('email', 'gudang@tanikita.id')->firstOrFail();
        $product = Product::query()->firstOrFail();

        foreach ([$superAdmin, $warehouse] as $staff) {
            // Can preview homepage, sees staff preview banner
            $this->actingAs($staff)->get(route('home'))->assertOk()->assertSee('Mode Pratinjau Katalog');

            // Blocked from cart, buy now, checkout, TaniBox, and B2B ordering
            $this->actingAs($staff)->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])->assertForbidden();

            $this->actingAs($staff)->postJson(route('checkout.buy_now'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])->assertForbidden();

            $this->actingAs($staff)->get(route('checkout.index'))->assertRedirect(route('admin.dashboard'));
            $this->actingAs($staff)->get(route('b2b.portal'))->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_super_admin_invites_new_staff_and_cannot_promote_customer(): void
    {
        $superAdmin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $store = Store::query()->firstOrFail();

        // Attempting to invite an existing customer email is rejected
        $this->actingAs($superAdmin)->post(route('admin.team.invite'), [
            'name' => 'Try Promote Customer',
            'email' => $customer->email,
            'role' => UserRole::StoreManager->value,
            'store_id' => $store->id,
        ])->assertSessionHas('error');

        // Attempting to update a customer via staff endpoint is rejected
        $this->actingAs($superAdmin)->patch(route('admin.team.staff.update', $customer), [
            'role' => UserRole::StoreManager->value,
            'is_active' => 1,
        ])->assertSessionHas('error');
        $this->assertEquals(UserRole::Customer->value, $customer->fresh()->role);

        // Valid invite for a brand-new staff email succeeds
        $this->actingAs($superAdmin)->post(route('admin.team.invite'), [
            'name' => 'Andi Operasional',
            'email' => 'andi.ops@tanikita.id',
            'role' => UserRole::WarehouseStaff->value,
            'store_id' => $store->id,
        ])->assertSessionHas('latest_invite_url');

        $invitation = StaffInvitation::query()->where('email', 'andi.ops@tanikita.id')->firstOrFail();
        $this->assertTrue($invitation->isPending());

        // Invitee activates account via invitation link
        auth()->logout();
        $this->get(route('staff.invitation.show', $invitation->token))
            ->assertOk()
            ->assertSee('andi.ops@tanikita.id');

        $this->post(route('staff.invitation.accept', $invitation->token), [
            'name' => 'Andi Operasional',
            'phone' => '081277778888',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $newStaff = User::query()->where('email', 'andi.ops@tanikita.id')->firstOrFail();
        $this->assertEquals(UserRole::WarehouseStaff->value, $newStaff->role);
        $this->assertEquals($store->id, $newStaff->assigned_store_id);
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_role_permissions_restrict_warehouse_and_b2b_managers_properly(): void
    {
        $warehouse = User::query()->where('email', 'gudang@tanikita.id')->firstOrFail();
        $b2bManager = User::query()->where('email', 'b2b@tanikita.id')->firstOrFail();

        // Warehouse staff can access orders & inventory, but NOT team or B2B
        $this->actingAs($warehouse)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($warehouse)->get(route('admin.inventory.index'))->assertOk();
        $this->actingAs($warehouse)->get(route('admin.team.index'))->assertForbidden();
        $this->actingAs($warehouse)->get(route('admin.b2b.index'))->assertForbidden();

        // B2B manager can access B2B & customers, but NOT team or inventory
        $this->actingAs($b2bManager)->get(route('admin.b2b.index'))->assertOk();
        $this->actingAs($b2bManager)->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($b2bManager)->get(route('admin.team.index'))->assertForbidden();
        $this->actingAs($b2bManager)->get(route('admin.inventory.index'))->assertForbidden();
    }

    public function test_branch_staff_cannot_mutate_other_branch_or_delete_master_products_and_inactive_staff_blocked(): void
    {
        $stores = Store::query()->orderBy('id')->limit(2)->get();
        $this->assertCount(2, $stores);
        [$storeA, $storeB] = [$stores[0], $stores[1]];

        $warehouse = User::query()->where('email', 'gudang@tanikita.id')->firstOrFail();
        $warehouse->update(['assigned_store_id' => $storeA->id]);

        $product = Product::query()->firstOrFail();

        // Warehouse staff assigned to Store A cannot update Store B stock or delete master product
        $this->actingAs($warehouse)->patch(route('admin.inventory.stock', $product), [
            'store_id' => $storeB->id,
            'stock' => 99,
        ])->assertForbidden();

        $this->actingAs($warehouse)->delete(route('admin.inventory.products.destroy', $product))
            ->assertForbidden();
        $this->actingAs($warehouse)->patch(route('admin.inventory.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => 'Tampered Name',
            'unit' => $product->unit,
            'price' => 99999,
        ])->assertForbidden();

        // Branch-scoped StoreManager assigned to Store A cannot delete global product or view Store B order/invoice
        $manager = User::query()->where('email', 'manager@tanikita.id')->firstOrFail();
        $manager->update(['assigned_store_id' => $storeA->id]);

        $this->actingAs($manager)->delete(route('admin.inventory.products.destroy', $product))
            ->assertForbidden();

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $orderInStoreB = Order::query()->create([
            'order_number' => 'TK-RBAC-STOREB',
            'invoice_number' => 'INV-RBAC-STOREB',
            'user_id' => $customer->id,
            'store_id' => $storeB->id,
            'order_channel' => 'retail',
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'fulfillment_type' => 'pickup',
            'delivery_service' => 'pickup',
            'delivery_slot' => 'Ambil Sekarang',
            'shipping_address' => $storeB->address,
            'subtotal' => 25000,
            'delivery_fee' => 0,
            'total_amount' => 25000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($manager)->get(route('orders.show', $orderInStoreB->order_number))->assertForbidden();
        $this->actingAs($manager)->get(route('orders.invoice', $orderInStoreB->order_number))->assertForbidden();

        // Deactivated staff cannot view customer order/invoice
        $order = Order::query()->firstOrFail();
        $warehouse->update(['is_active' => false]);
        $this->actingAs($warehouse)->get(route('orders.invoice', $order->order_number))
            ->assertForbidden();
    }
}
