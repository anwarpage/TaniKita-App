<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PromoCampaign;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecommendationAndPromoEcosystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.ml.enabled' => false]);
    }

    public function test_promo_events_conglomerate_pages_and_ml_recommendations_render_cleanly(): void
    {
        $customer = User::query()->where('email', 'nadia123@gmail.com')->firstOrFail();
        $product = Product::query()->where('sku', 'TK-BMB-001')->firstOrFail();

        // Home renders original welcome banner, real promo events, vouchers, ML shelf, and conglomerate footer
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Panen Pagi', false)
            ->assertSee('Sembako Harian Tiba', false)
            ->assertSee('hero.jpg', false)
            ->assertSee('5.5 Panen Raya Sale')
            ->assertSee('TANI55')
            ->assertSee('Pilihan Untuk Anda')
            ->assertSee('TaniKita Group')
            ->assertSee('TaniExpress')
            ->assertSee('TaniWarehouse')
            ->assertSee('TaniB2B');

        // Promo event pages
        $this->get(route('promo.show', '5-5-panen-raya'))
            ->assertOk()
            ->assertSee('5.5 Panen Raya Sale')
            ->assertSee('TANI55');

        $this->get(route('promo.show', '11-11-festival-pangan'))
            ->assertOk()
            ->assertSee('11.11 Festival Pangan Akbar')
            ->assertSee('FESTIVAL1111');

        // Ecosystem pages
        $this->get(route('ecosystem.taniexpress'))
            ->assertOk()
            ->assertSee('TaniExpress Cold-Chain Delivery')
            ->assertSee('Simulator Ongkir');

        $this->get(route('ecosystem.taniwarehouse'))
            ->assertOk()
            ->assertSee('TaniWarehouse Cold Storage');

        // About, history, milestone & HQ page
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('PT TaniKita Hasil Nusantara')
            ->assertSee('Perjalanan &amp; Milestone TaniKita', false)
            ->assertSee('Gedung TaniKita HQ')
            ->assertSee('hq-banjarmasin.jpg', false)
            ->assertSee('2021')
            ->assertSee('2026');

        // PDP shows ML Frequently Bought Together
        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee('Sering Dibeli Bersama');

        // Cart shows ML Upsell
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Lengkapi Belanjaan Anda');
    }

    public function test_ml_recommendations_use_python_microservice_when_enabled(): void
    {
        config(['services.ml.enabled' => true, 'services.ml.url' => 'http://ml.test:8001']);

        $targetProduct = Product::query()->where('sku', 'TK-IKN-001')->firstOrFail();

        Http::fake([
            'http://ml.test:8001/v1/recommendations' => Http::response([
                'source' => 'ml-service',
                'items' => [
                    ['product_id' => $targetProduct->id, 'score' => 0.99, 'reason' => 'Prediksi ML Khusus Kamu'],
                ],
            ], 200),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Prediksi ML Khusus Kamu')
            ->assertSee($targetProduct->name);
    }

    public function test_admin_can_manage_promos_vouchers_and_dispatch_async_ml_sync_with_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@tanikita.id')->firstOrFail();
        $warehouseStaff = User::query()->where('email', 'gudang@tanikita.id')->firstOrFail();
        $product = Product::query()->firstOrFail();

        // Warehouse staff cannot access /admin/promos
        $this->actingAs($warehouseStaff)->get(route('admin.promos.index'))->assertForbidden();

        // SuperAdmin can access, create campaign, create voucher, and queue ML sync
        $this->actingAs($admin)->get(route('admin.promos.index'))->assertOk()->assertSee('Event Promo & Kode Diskon');

        $this->actingAs($admin)->post(route('admin.promos.campaigns.store'), [
            'code' => '9.9',
            'title' => '9.9 Super Segar',
            'subtitle' => 'Promo katalog segar',
            'voucher_code' => 'SEGAR99',
            'product_ids' => [$product->id],
        ])->assertRedirect();

        $this->assertTrue(PromoCampaign::query()->where('code', '9.9')->exists());

        $this->actingAs($admin)->post(route('admin.promos.vouchers.store'), [
            'code' => 'SEGAR99',
            'name' => 'Promo 9.9',
            'type' => 'fixed',
            'value' => 12000,
            'min_subtotal' => 60000,
            'usage_limit' => 100,
        ])->assertRedirect();

        $this->assertTrue(Voucher::query()->where('code', 'SEGAR99')->exists());

        // When ML service is disabled/offline, admin sync reports an honest error flash
        $this->actingAs($admin)
            ->post(route('admin.promos.ml_sync'))
            ->assertRedirect()
            ->assertSessionHas('error');

        // When ML service is online (202 Accepted), admin sync reports success flash
        config(['services.ml.enabled' => true, 'services.ml.url' => 'http://ml.test:8001']);
        Http::fake([
            'http://ml.test:8001/v1/train' => Http::response(['status' => 'accepted'], 202),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.promos.ml_sync'))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_ml_sync_and_status_commands_report_truthful_status(): void
    {
        // 1. Disabled -> ml:sync --sync fails honestly (exit code 1)
        config(['services.ml.enabled' => false]);
        $this->artisan('ml:sync --sync')
            ->expectsOutputToContain('ML_SERVICE_ENABLED=false')
            ->assertExitCode(1);

        // 2. Enabled + online -> ml:status & ml:sync --sync succeed (exit code 0)
        config(['services.ml.enabled' => true, 'services.ml.url' => 'http://ml.test:8001']);
        Http::fake([
            'http://ml.test:8001/health' => Http::response([
                'status' => 'ok',
                'version' => '2.1.0',
                'delivery_model' => [
                    'algorithm' => 'Monotonic HistGradientBoostingRegressor',
                    'samples' => 39963,
                    'kaggle_samples' => 39963,
                    'local_samples' => 24,
                    'metrics' => [
                        'eta_mae_min' => 5.87,
                        'baseline_mae_min' => 7.86,
                        'mae_improvement_pct' => 25.3,
                        'eta_r2' => 0.4903,
                        'p90_abs_error_min' => 11.8,
                    ],
                    'trained_at' => '2026-12-25T00:00:00Z',
                ],
                'recommender_model' => [
                    'products' => 40,
                    'covered_products' => 36,
                    'baskets' => 24,
                    'metrics' => [
                        'hit_rate_at_5' => 0.6,
                        'baseline_hit_rate_at_5' => 0.4,
                        'ndcg_at_5' => 0.48,
                        'catalog_coverage' => 0.45,
                    ],
                    'trained_at' => '2026-12-25T00:00:00Z',
                ],
            ], 200),
            'http://ml.test:8001/v1/train' => Http::response(['status' => 'accepted'], 202),
        ]);

        $this->artisan('ml:status')
            ->expectsOutputToContain('ONLINE')
            ->expectsOutputToContain('MAE=5.87 mnt')
            ->expectsOutputToContain('HitRate@5=0.6')
            ->assertExitCode(0);

        $this->artisan('ml:sync --sync')
            ->expectsOutputToContain('202 Accepted')
            ->assertExitCode(0);
    }
}
