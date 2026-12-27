<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreLocatorAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_banjarbakula_store_locator_covers_all_five_regions_evenly(): void
    {
        $stores = Store::query()->where('is_active', true)->get();
        $this->assertCount(15, $stores);

        $byRegion = $stores->groupBy('region');
        foreach ([
            'Kota Banjarmasin',
            'Kota Banjarbaru',
            'Kab. Banjar',
            'Kab. Barito Kuala',
            'Kab. Tanah Laut',
        ] as $region) {
            $this->assertTrue($byRegion->has($region), "Missing Banjarbakula region: {$region}");
            $this->assertGreaterThanOrEqual(2, $byRegion->get($region)->count(), "Region {$region} should have at least 2 stores.");
        }

        foreach ($stores as $store) {
            $this->assertNotNull($store->latitude);
            $this->assertNotNull($store->longitude);
        }

        $this->get(route('stores.index'))
            ->assertOk()
            ->assertSee('TaniKita Kayutangi')
            ->assertSee('TaniKita Marabahan')
            ->assertSee('TaniKita Gambut KM 14')
            ->assertSee('TaniKita Landasan Ulin')
            ->assertSee('TaniKita Pelaihari')
            ->assertSee('TaniKita Bati-Bati')
            ->assertSee('banjarbakula-map')
            ->assertDontSee('>TK</div>', false);
    }

    public function test_catalog_payment_logos_and_unified_midtrans_invoice_export(): void
    {
        $this->assertEquals(12, Category::query()->count());

        $products = Product::query()->where('is_active', true)->get();
        $this->assertEquals(40, $products->count());

        foreach ($products as $product) {
            $this->assertNotEmpty($product->image, "Product {$product->sku} has no image path.");
            $fullPath = public_path($product->image);
            $this->assertFileExists($fullPath, "Image file missing for {$product->sku}: {$product->image}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty image file for {$product->sku}");

            foreach ($product->gallery_images ?? [] as $galleryPath) {
                $galleryFullPath = public_path($galleryPath);
                $this->assertFileExists($galleryFullPath, "Gallery image missing for {$product->sku}: {$galleryPath}");
                $this->assertGreaterThan(0, filesize($galleryFullPath), "Empty gallery image for {$product->sku}: {$galleryPath}");
            }
        }

        foreach (['qris', 'gopay', 'shopeepay', 'bca', 'bni', 'bri', 'mandiri', 'permata'] as $brand) {
            $logoPath = public_path("images/payments/{$brand}.svg");
            $this->assertFileExists($logoPath, "Official payment SVG logo missing: {$brand}.svg");
            $this->assertGreaterThan(200, filesize($logoPath));
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('tanikitaHeroCarousel')
            ->assertSee('trackSlides')
            ->assertSee('onTransitionEnd');
        $this->get(route('login'))->assertOk()->assertSee('nadia123@gmail.com')->assertSee('fillDemo');
        $this->get(route('tanibox.index'))->assertOk()->assertSee('tanikitaTaniBox');

        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($customer)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Lihat &amp; Unduh Nota', false)
            ->assertDontSee('Lihat Nota Lengkap');

        $this->actingAs($customer)
            ->get(route('orders.invoice', $order->order_number))
            ->assertOk()
            ->assertSee('id="invoice-sheet"', false)
            ->assertSee('downloadInvoiceElementAsJpg')
            ->assertSee('PT TaniKita Hasil Nusantara');
    }
}
