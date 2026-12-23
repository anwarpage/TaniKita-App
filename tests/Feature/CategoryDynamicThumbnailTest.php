<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryDynamicThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_catalog_use_latest_active_product_image_per_category(): void
    {
        $store = $this->createStore('cabang-utama', 'TaniKita Utama');

        $category = Category::query()->create([
            'name' => 'Sayuran Segar',
            'slug' => 'sayuran',
            'layer' => 'fresh',
            'sort_order' => 1,
        ]);

        $olderProduct = $this->createProduct($category, [
            'sku' => 'TK-OLD-01',
            'name' => 'Bayam Lama',
            'slug' => 'bayam-lama',
            'image' => 'images/products/bayam.webp',
            'created_at' => now()->subDays(2),
        ], $store);

        $latestProduct = $this->createProduct($category, [
            'sku' => 'TK-NEW-01',
            'name' => 'Kangkung Hidroponik Baru',
            'slug' => 'kangkung-hidroponik-baru',
            'image' => 'storage/products/kangkung-terbaru.webp',
            'created_at' => now()->subHour(),
        ], $store);

        $this->assertNotSame($olderProduct->id, $latestProduct->id);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('storage/products/kangkung-terbaru.webp'), false);

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee(asset('storage/products/kangkung-terbaru.webp'), false);
    }

    public function test_inactive_or_imageless_latest_products_are_skipped(): void
    {
        $store = $this->createStore('cabang-utama', 'TaniKita Utama');

        $category = Category::query()->create([
            'name' => 'Buah Pilihan',
            'slug' => 'buah-buahan',
            'layer' => 'fresh',
            'sort_order' => 1,
        ]);

        $this->createProduct($category, [
            'sku' => 'TK-VAL-01',
            'name' => 'Mangga Valid',
            'slug' => 'mangga-valid',
            'image' => 'storage/products/mangga-valid.webp',
            'created_at' => now()->subHours(3),
        ], $store);

        $this->createProduct($category, [
            'sku' => 'TK-INA-01',
            'name' => 'Apel Nonaktif',
            'slug' => 'apel-nonaktif',
            'image' => 'storage/products/apel-nonaktif.webp',
            'is_active' => false,
            'created_at' => now()->subMinutes(10),
        ], $store);

        $this->createProduct($category, [
            'sku' => 'TK-NOIMG-01',
            'name' => 'Jeruk Tanpa Foto',
            'slug' => 'jeruk-tanpa-foto',
            'image' => '',
            'created_at' => now()->subMinutes(5),
        ], $store);

        $categories = Category::attachLatestProductThumbnails(
            Category::query()->whereKey($category->id)->get(),
            $store->id
        );

        $this->assertSame('storage/products/mangga-valid.webp', $categories->first()->thumbnailPath());
    }

    public function test_store_aware_selection_prioritizes_active_store_with_global_fallback(): void
    {
        $storeA = $this->createStore('cabang-a', 'TaniKita Cabang A');
        $storeB = $this->createStore('cabang-b', 'TaniKita Cabang B');

        $catShared = Category::query()->create([
            'name' => 'Minuman',
            'slug' => 'minuman-kopi-teh',
            'layer' => 'daily_needs',
            'sort_order' => 1,
        ]);

        $catStoreBOnly = Category::query()->create([
            'name' => 'Siap Masak',
            'slug' => 'siap-masak-umkm',
            'layer' => 'value_added',
            'sort_order' => 2,
        ]);

        $this->createProduct($catShared, [
            'sku' => 'TK-SA-01',
            'name' => 'Teh Cabang A',
            'slug' => 'teh-cabang-a',
            'image' => 'storage/products/teh-cabang-a.webp',
            'created_at' => now()->subHours(2),
        ], $storeA);

        $this->createProduct($catShared, [
            'sku' => 'TK-SB-01',
            'name' => 'Kopi Khusus Cabang B',
            'slug' => 'kopi-khusus-cabang-b',
            'image' => 'storage/products/kopi-cabang-b.webp',
            'created_at' => now()->subMinutes(10),
        ], $storeB);

        $this->createProduct($catStoreBOnly, [
            'sku' => 'TK-ONLYB-01',
            'name' => 'Paket Sop Cabang B',
            'slug' => 'paket-sop-cabang-b',
            'image' => 'storage/products/paket-sop-b.webp',
            'created_at' => now()->subMinutes(5),
        ], $storeB);

        $resolvedForA = Category::attachLatestProductThumbnails(
            Category::query()->orderBy('sort_order')->get(),
            $storeA->id
        )->keyBy('slug');

        $this->assertSame('storage/products/teh-cabang-a.webp', $resolvedForA['minuman-kopi-teh']->thumbnailPath());
        $this->assertSame('storage/products/paket-sop-b.webp', $resolvedForA['siap-masak-umkm']->thumbnailPath());

        $resolvedForB = Category::attachLatestProductThumbnails(
            Category::query()->orderBy('sort_order')->get(),
            $storeB->id
        )->keyBy('slug');

        $this->assertSame('storage/products/kopi-cabang-b.webp', $resolvedForB['minuman-kopi-teh']->thumbnailPath());
    }

    public function test_empty_category_renders_clean_icon_fallback_without_hardcoded_tomato(): void
    {
        $this->createStore('cabang-utama', 'TaniKita Utama');

        $emptyCategory = Category::query()->create([
            'name' => 'Frozen Food Baru',
            'slug' => 'frozen-food-baru',
            'layer' => 'value_added',
            'sort_order' => 1,
        ]);

        $resolved = Category::attachLatestProductThumbnails(
            Category::query()->whereKey($emptyCategory->id)->get(),
            null
        );

        $this->assertNull($resolved->first()->thumbnailPath());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Frozen Food Baru')
            ->assertDontSee('images/products/tomat.webp');

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee('Frozen Food Baru')
            ->assertDontSee('images/products/tomat.webp');
    }

    private function createStore(string $slug, string $name): Store
    {
        return Store::query()->create([
            'name' => $name,
            'slug' => $slug,
            'city' => 'Banjarmasin',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '081200000000',
            'opening_hours' => '07:00 - 21:00 WITA',
            'delivery_fee' => 10000,
            'free_delivery_min' => 100000,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(Category $category, array $attributes, Store $store): Product
    {
        $createdAt = $attributes['created_at'] ?? now();
        unset($attributes['created_at']);

        $product = Product::query()->create(array_merge([
            'category_id' => $category->id,
            'unit' => '1 pack',
            'price' => 15000,
            'is_active' => true,
        ], $attributes));

        $product->forceFill(['created_at' => $createdAt])->saveQuietly();

        StoreProductStock::query()->create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'stock' => 25,
            'is_available' => true,
        ]);

        return $product;
    }
}
