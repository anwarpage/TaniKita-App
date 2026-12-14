<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminInventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_create_product_with_multiple_variants_and_selective_branch_stocks(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();
        $stores = Store::query()->orderBy('id')->take(3)->get();
        [$storeA, $storeB, $storeC] = [$stores[0], $stores[1], $stores[2]];

        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Beras Banjar Premium Uji',
            'branch_selection_mode' => 'explicit',
            'default_variant_index' => 1,
            'variants' => [
                ['unit_value' => 1, 'unit_type' => 'kg', 'price' => 16000, 'label' => ''],
                ['unit_value' => 5, 'unit_type' => 'kg', 'price' => 75000, 'label' => 'Karung 5 kg'],
                ['unit_value' => 10, 'unit_type' => 'kg', 'price' => 145000, 'label' => ''],
            ],
            'branch_stocks' => [
                $storeA->id => ['enabled' => '1', 'stock' => 12],
                $storeB->id => ['enabled' => '1', 'stock' => 35],
            ],
        ])->assertRedirect();

        $product = Product::query()->with(['variants', 'storeStocks'])->where('name', 'Beras Banjar Premium Uji')->firstOrFail();

        $this->assertCount(3, $product->variants);
        $this->assertSame('Karung 5 kg', $product->unit);
        $this->assertSame(75000, $product->price);
        $this->assertSame('1 kg', $product->variants[0]->label);
        $this->assertTrue($product->variants[1]->is_default);
        $this->assertSame('10 kg', $product->variants[2]->label);

        $this->assertTrue($product->isSoldInStore($storeA->id));
        $this->assertSame(12, $product->stockForStore($storeA->id));

        $this->assertTrue($product->isSoldInStore($storeB->id));
        $this->assertSame(35, $product->stockForStore($storeB->id));

        $this->assertFalse($product->isSoldInStore($storeC->id));
        $this->assertSame(0, $product->stockForStore($storeC->id));
    }

    public function test_branch_pricing_is_isolated_per_store_and_reflected_in_cart(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $stores = Store::query()->where('is_active', true)->orderBy('id')->take(2)->get();
        [$storeA, $storeB] = [$stores[0], $stores[1]];

        $product = Product::query()->with('variants')->where('sku', 'TK-SYR-001')->firstOrFail();
        $originalMasterPrice = $product->price;

        $this->actingAs($admin)->patchJson(route('admin.inventory.stock', $product), [
            'store_id' => $storeA->id,
            'stock' => 30,
            'price' => 24000,
            'is_flash_sale' => true,
            'flash_sale_price' => 19000,
        ])->assertOk();

        $product->refresh()->load(['variants', 'storeStocks']);

        // Store A has custom price & promo
        $this->assertSame(24000, $product->priceForStore($storeA->id));
        $this->assertSame(19000, $product->flashSaleForStore($storeA->id)['flash_sale_price']);

        // Store B keeps master price & is unaffected
        $this->assertSame($originalMasterPrice, $product->priceForStore($storeB->id));

        // Customer on Store A gets Store A price in cart
        $this->actingAs($customer)->post(route('store.switch'), ['store_id' => $storeA->id])->assertRedirect();
        $this->actingAs($customer)->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('cart.items.0.original_price', 24000)
            ->assertJsonPath('cart.items.0.unit_price', 19000);
    }

    public function test_unlisted_product_is_hidden_in_branch_catalog_and_shows_nearest_branch_suggestions_on_pdp(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();
        $stores = Store::query()->where('is_active', true)->orderBy('id')->take(3)->get();
        [$storeA, $storeB, $storeC] = [$stores[0], $stores[1], $stores[2]];

        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Durian Lokal Eksklusif',
            'branch_selection_mode' => 'explicit',
            'variants' => [
                ['unit_value' => 1, 'unit_type' => 'buah', 'price' => 45000, 'label' => '1 buah'],
            ],
            'branch_stocks' => [
                $storeB->id => ['enabled' => '1', 'stock' => 8],
                $storeC->id => ['enabled' => '1', 'stock' => 5],
            ],
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Durian Lokal Eksklusif')->firstOrFail();

        // Switch storefront to Store A (where product is NOT sold)
        $this->post(route('store.switch'), ['store_id' => $storeA->id])->assertRedirect();

        // Hidden from Store A catalog & search suggest
        $this->get(route('catalog', ['q' => 'Durian Lokal']))
            ->assertOk()
            ->assertDontSee($product->slug);

        $this->getJson(route('search.suggest', ['q' => 'Durian Lokal']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        // Direct PDP visit shows unavailable notice + nearest branch suggestions with switch button
        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee("Produk ini belum dijual di {$storeA->name}", false)
            ->assertSee($storeB->name)
            ->assertSee('Pindah ke Cabang Ini');

        // Switch storefront to Store B -> now visible in catalog
        $this->post(route('store.switch'), ['store_id' => $storeB->id])->assertRedirect();
        $this->get(route('catalog', ['q' => 'Durian Lokal Eksklusif']))
            ->assertOk()
            ->assertSee('Durian Lokal Eksklusif');
    }

    public function test_creating_new_branch_does_not_auto_populate_all_products(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.stores.store'), [
            'name' => 'TaniKita Cabang Baru Uji',
            'city' => 'Banjarmasin',
            'region' => 'Kota Banjarmasin',
            'address' => 'Jl. Ahmad Yani KM 9',
            'phone' => '081234567890',
            'opening_hours' => '06:00 - 21:00',
            'delivery_fee' => 10000,
            'free_delivery_min' => 100000,
        ])->assertRedirect();

        $newStore = Store::query()->where('name', 'TaniKita Cabang Baru Uji')->firstOrFail();
        $this->assertSame(0, StoreProductStock::query()->where('store_id', $newStore->id)->count());
    }

    public function test_admin_can_bulk_assign_remove_branches_and_bulk_destroy_products(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();
        $stores = Store::query()->orderBy('id')->take(2)->get();
        [$storeA, $storeB] = [$stores[0], $stores[1]];

        $createdIds = [];
        $storedImages = [];
        foreach (['Produk Massal Satu', 'Produk Massal Dua'] as $idx => $name) {
            $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
                'category_id' => $category->id,
                'name' => $name,
                'branch_selection_mode' => 'explicit',
                'variants' => [
                    ['unit_value' => 1, 'unit_type' => 'pack', 'price' => 10000 + ($idx * 2000)],
                ],
                'branch_stocks' => [
                    $storeA->id => ['enabled' => '1', 'stock' => 10],
                ],
                'image' => UploadedFile::fake()->image("massal-{$idx}.jpg", 400, 400),
            ])->assertRedirect();

            $p = Product::query()->where('name', $name)->firstOrFail();
            $createdIds[] = $p->id;
            $storedImages[] = $p->image;
        }

        // Bulk assign to Store B with initial stock 15
        $this->actingAs($admin)->post(route('admin.inventory.products.bulk_branches'), [
            'product_ids' => $createdIds,
            'store_ids' => [$storeB->id],
            'action' => 'assign',
            'initial_stock' => 15,
        ])->assertRedirect();

        foreach ($createdIds as $pid) {
            $p = Product::query()->findOrFail($pid);
            $this->assertTrue($p->isSoldInStore($storeB->id));
            $this->assertSame(15, $p->stockForStore($storeB->id));
        }

        // Bulk remove from Store A
        $this->actingAs($admin)->post(route('admin.inventory.products.bulk_branches'), [
            'product_ids' => $createdIds,
            'store_ids' => [$storeA->id],
            'action' => 'remove',
        ])->assertRedirect();

        foreach ($createdIds as $pid) {
            $p = Product::query()->findOrFail($pid);
            $this->assertFalse($p->isSoldInStore($storeA->id));
        }

        // Bulk destroy removes both products and their stored images
        $this->actingAs($admin)->delete(route('admin.inventory.products.bulk_destroy'), [
            'product_ids' => $createdIds,
        ])->assertRedirect();

        $this->assertSame(0, Product::query()->whereIn('id', $createdIds)->count());
        foreach ($storedImages as $path) {
            Storage::disk('public')->assertMissing(substr($path, 8));
        }
    }
}
