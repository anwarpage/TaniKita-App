<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_create_and_manage_multiple_product_gallery_images(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Mangga Harum Manis Uji',
            'unit' => '1 kg',
            'price' => 28000,
            'initial_stock' => 20,
            'image' => UploadedFile::fake()->image('cover.jpg', 600, 600),
            'gallery_images' => [
                UploadedFile::fake()->image('angle2.jpg', 600, 600),
                UploadedFile::fake()->image('angle3.jpg', 600, 600),
            ],
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Mangga Harum Manis Uji')->firstOrFail();
        $this->assertStringStartsWith('storage/products/', $product->image);
        $this->assertCount(2, $product->gallery_images ?? []);
        $this->assertCount(3, $product->galleryImages());

        Storage::disk('public')->assertExists(substr($product->image, 8));
        Storage::disk('public')->assertExists(substr($product->gallery_images[0], 8));
        Storage::disk('public')->assertExists(substr($product->gallery_images[1], 8));

        $oldPrimary = $product->image;
        $promotedPath = $product->gallery_images[0];
        $removedPath = $product->gallery_images[1];

        $this->actingAs($admin)->patch(route('admin.inventory.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'unit' => $product->unit,
            'price' => $product->price,
            'is_active' => '1',
            'primary_image' => $promotedPath,
            'remove_gallery_images' => [$removedPath],
            'gallery_images' => [
                UploadedFile::fake()->image('angle4.jpg', 600, 600),
            ],
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame($promotedPath, $product->image);
        $this->assertContains($oldPrimary, $product->gallery_images ?? []);
        $this->assertNotContains($removedPath, $product->gallery_images ?? []);
        $this->assertCount(2, $product->gallery_images ?? []);
        Storage::disk('public')->assertMissing(substr($removedPath, 8));
    }

    public function test_product_detail_and_card_render_multi_image_gallery(): void
    {
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $product->update([
            'gallery_images' => [
                'images/products/brokoli.jpg',
                'images/products/wortel.webp',
            ],
        ]);

        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee('brokoli.jpg', false)
            ->assertSee('wortel.webp', false)
            ->assertSee('Perbesar foto produk', false)
            ->assertSee('x-teleport="body"', false);

        $this->get(route('catalog', ['kategori' => $product->category->slug]))
            ->assertOk()
            ->assertSee('images/products/brokoli.jpg', false)
            ->assertSee('3 foto', false);
    }

    public function test_replacing_primary_image_and_deleting_product_cleans_up_old_storage_files(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Bayam Bersih Storage Uji',
            'unit_value' => 500,
            'unit_type' => 'gram',
            'price' => 12000,
            'initial_stock' => 15,
            'description' => 'Bayam organik petik pagi hari.',
            'image' => UploadedFile::fake()->image('cover-v1.jpg', 500, 500),
            'gallery_images' => [
                UploadedFile::fake()->image('extra-1.jpg', 500, 500),
            ],
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Bayam Bersih Storage Uji')->firstOrFail();
        $oldCover = $product->image;
        $galleryPath = $product->gallery_images[0];

        $this->assertSame('500 gr', $product->unit);
        $this->assertSame('Bayam organik petik pagi hari.', $product->description);
        Storage::disk('public')->assertExists(substr($oldCover, 8));
        Storage::disk('public')->assertExists(substr($galleryPath, 8));

        // Replace primary image via upload -> old primary file must be deleted
        $defaultVariant = $product->defaultVariant();
        $this->actingAs($admin)->patch(route('admin.inventory.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'default_variant_id' => $defaultVariant->id,
            'price' => $product->price,
            'description' => 'Deskripsi terbaru bayam segar.',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('cover-v2.jpg', 500, 500),
        ])->assertRedirect();

        $product->refresh();
        $newCover = $product->image;
        $this->assertNotSame($oldCover, $newCover);
        $this->assertSame('Deskripsi terbaru bayam segar.', $product->description);
        Storage::disk('public')->assertMissing(substr($oldCover, 8));
        Storage::disk('public')->assertExists(substr($newCover, 8));

        // Deleting product removes all remaining storage files
        $this->actingAs($admin)->delete(route('admin.inventory.products.destroy', $product))
            ->assertRedirect();

        Storage::disk('public')->assertMissing(substr($newCover, 8));
        Storage::disk('public')->assertMissing(substr($galleryPath, 8));
    }

    public function test_admin_can_switch_default_unit_only_from_existing_variants(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Wortel Varian Uji',
            'unit_value' => 500,
            'unit_type' => 'gram',
            'price' => 10000,
            'initial_stock' => 25,
            'description' => 'Wortel manis dataran tinggi.',
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Wortel Varian Uji')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.inventory.variants.store', $product), [
            'label' => '1 kg',
            'unit_type' => 'kg',
            'unit_value' => 1,
            'price' => 18500,
        ])->assertRedirect();

        $secondVariant = $product->variants()->where('label', '1 kg')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.inventory.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'default_variant_id' => $secondVariant->id,
            'price' => 18500,
            'is_active' => '1',
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('1 kg', $product->unit);
        $this->assertSame($secondVariant->id, $product->defaultVariant()?->id);
        $this->assertTrue((bool) $secondVariant->fresh()->is_default);
    }

    public function test_admin_unified_draggable_photo_order_and_delete_button(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $category = Category::query()->firstOrFail();

        // 1. Store product via unified photos[] (index 0 becomes primary image, rest gallery)
        $this->actingAs($admin)->post(route('admin.inventory.products.store'), [
            'category_id' => $category->id,
            'name' => 'Jeruk Siam Drag Uji',
            'unit_value' => 1,
            'unit_type' => 'kg',
            'price' => 22000,
            'initial_stock' => 20,
            'photos' => [
                UploadedFile::fake()->image('slot1.jpg', 500, 500),
                UploadedFile::fake()->image('slot2.jpg', 500, 500),
            ],
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Jeruk Siam Drag Uji')->firstOrFail();
        $slot1 = $product->image;
        $slot2 = $product->gallery_images[0] ?? null;
        $this->assertNotNull($slot2);

        // 2. Inventory index renders delete product action and draggable photo manager
        $this->actingAs($admin)->get(route('admin.inventory.index', ['q' => 'Jeruk Siam Drag Uji']))
            ->assertOk()
            ->assertSee('productPhotoManager', false)
            ->assertSee(route('admin.inventory.products.destroy', $product), false)
            ->assertSee('Hapus Produk', false);

        // 3. Reorder via photo_order: new uploaded photo dragged to first, slot2 kept as second, slot1 removed
        $this->actingAs($admin)->patch(route('admin.inventory.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'default_variant_id' => $product->defaultVariant()?->id,
            'price' => $product->price,
            'is_active' => '1',
            'photo_order' => json_encode(['new:0', 'existing:'.$slot2]),
            'photos' => [
                UploadedFile::fake()->image('new-cover.jpg', 500, 500),
            ],
        ])->assertRedirect();

        $product->refresh();
        $this->assertNotSame($slot1, $product->image);
        $this->assertNotSame($slot2, $product->image);
        $this->assertSame([$slot2], $product->gallery_images);
        Storage::disk('public')->assertMissing(substr($slot1, 8));
        Storage::disk('public')->assertExists(substr($slot2, 8));
        Storage::disk('public')->assertExists(substr($product->image, 8));
    }
}
