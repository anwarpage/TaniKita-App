<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\B2bAdminController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\PromoAdminController;
use App\Http\Controllers\Admin\TaniBoxAdminController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\B2bController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EcosystemController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\StaffInvitationController;
use App\Http\Controllers\TaniBoxController;
use Illuminate\Support\Facades\Route;

// Storefront Omnichannel
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [HomeController::class, 'catalog'])->name('catalog');
Route::get('/produk/{slug}', [HomeController::class, 'product'])->name('product.show');
Route::get('/gerai', [HomeController::class, 'stores'])->name('stores.index');
Route::get('/promo/{slug}', [PromoController::class, 'show'])->name('promo.show');
Route::get('/taniexpress', [EcosystemController::class, 'taniExpress'])->name('ecosystem.taniexpress');
Route::get('/taniwarehouse', [EcosystemController::class, 'taniWarehouse'])->name('ecosystem.taniwarehouse');
Route::get('/tentang', [EcosystemController::class, 'about'])->name('about');
Route::get('/api-web/search', [HomeController::class, 'searchSuggest'])->name('search.suggest');
Route::get('/api-web/geo/search', [GeoController::class, 'search'])->middleware('throttle:45,1')->name('geo.search');
Route::get('/api-web/geo/reverse', [GeoController::class, 'reverse'])->middleware('throttle:45,1')->name('geo.reverse');
Route::post('/api-web/geo/route', [GeoController::class, 'route'])->middleware('throttle:60,1')->name('geo.route');
Route::post('/api-web/delivery/optimize', [CheckoutController::class, 'optimizeDelivery'])->middleware('throttle:60,1')->name('delivery.optimize');
Route::post('/cabang/pilih', [HomeController::class, 'switchStore'])->name('store.switch');

// TaniBox (Langganan Bulanan Prepaid In-App)
Route::redirect('/kotak-panen', '/tanibox', 301);
Route::get('/tanibox', [TaniBoxController::class, 'index'])->name('tanibox.index');

// TaniKita Bisnis (B2B HORECA)
Route::get('/b2b', [B2bController::class, 'index'])->name('b2b.index');

// Aktivasi Undangan Tim Internal (Invite-Only Staff)
Route::get('/undangan-staff/{token}', [StaffInvitationController::class, 'show'])->name('staff.invitation.show');
Route::post('/undangan-staff/{token}', [StaffInvitationController::class, 'accept'])
    ->middleware('throttle:10,1')
    ->name('staff.invitation.accept');

// Webhook Midtrans (Order TK- & TaniBox TBX-, diverifikasi SHA-512)
Route::post('/midtrans/webhook', [CheckoutController::class, 'webhook'])->name('midtrans.webhook');

// Auth & Registrasi Pelanggan
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    // Nota / Invoice (dapat diakses pemilik pesanan & tim internal)
    Route::get('/pesanan/{orderNumber}/nota', [CheckoutController::class, 'invoice'])->name('orders.invoice');
    Route::get('/pesanan/{orderNumber}', [CheckoutController::class, 'show'])->name('orders.show');

    // Area Transaksi & Akun Khusus Pelanggan (Diblokir untuk Akun Staff / Admin)
    Route::middleware('customer')->group(function () {
        // Pengaturan Akun, Profil, Riwayat Pembelian & TaniBox
        Route::get('/akun', [AccountController::class, 'index'])->name('account.index');
        Route::patch('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile.update');
        Route::patch('/akun/kata-sandi', [AccountController::class, 'updatePassword'])->name('account.password.update');
        Route::get('/akun/tanibox', [AccountController::class, 'subscriptions'])->name('account.subscriptions');
        Route::redirect('/akun/langganan', '/akun/tanibox', 301);
        Route::patch('/akun/tanibox/{subscription}/status', [AccountController::class, 'updateSubscriptionStatus'])->name('account.subscriptions.status');
        Route::post('/akun/tanibox/{subscription}/perpanjang', [TaniBoxController::class, 'renew'])->name('tanibox.renew');
        Route::get('/pesanan-saya', [AccountController::class, 'orders'])->name('orders.index');

        // Langganan TaniBox Prepaid In-App (Pilih Paket -> Checkout Jadwal & Bayar -> Tagihan)
        Route::get('/tanibox/checkout/{plan}', [TaniBoxController::class, 'checkout'])->name('tanibox.checkout');
        Route::post('/tanibox/berlangganan', [TaniBoxController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('tanibox.store');
        Route::get('/tanibox/tagihan/{subscriptionCode}', [TaniBoxController::class, 'payment'])->name('tanibox.payment');
        Route::post('/tanibox/tagihan/{subscriptionCode}/cek-status', [TaniBoxController::class, 'syncPayment'])->name('tanibox.sync_payment');
        Route::post('/tanibox/tagihan/{subscriptionCode}/simulasi-bayar', [TaniBoxController::class, 'simulatePayment'])->name('tanibox.simulate');
        Route::post('/tanibox/tagihan/{subscriptionCode}/batalkan', [TaniBoxController::class, 'cancelUnpaid'])->name('tanibox.cancel_unpaid');

        // Portal & Purchase Order B2B + RFQ Terautentikasi
        Route::post('/b2b/daftar', [B2bController::class, 'apply'])->name('b2b.apply');
        Route::post('/b2b/rfq', [B2bController::class, 'storeQuote'])
            ->middleware('throttle:5,1')
            ->name('b2b.rfq');
        Route::get('/b2b/portal', [B2bController::class, 'portal'])->name('b2b.portal');
        Route::post('/b2b/po', [B2bController::class, 'storePurchaseOrder'])->name('b2b.po.store');

        // Keranjang Belanja
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::get('/keranjang/state', [CartController::class, 'state'])->name('cart.state');
        Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
        Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{product}', [CartController::class, 'remove'])->name('cart.remove');

        // Checkout & Aksi Pesanan
        Route::post('/api-web/voucher/validate', [CheckoutController::class, 'validateVoucher'])->name('voucher.validate');
        Route::post('/beli-langsung', [CheckoutController::class, 'buyNow'])->name('checkout.buy_now');
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/pesanan/{orderNumber}/cek-status', [CheckoutController::class, 'syncPayment'])->name('orders.sync_payment');
        Route::post('/pesanan/{orderNumber}/batalkan', [CheckoutController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('/pesanan/{orderNumber}/selesai', [CheckoutController::class, 'confirmReceived'])->name('orders.confirm_received');
        Route::post('/pesanan/{orderNumber}/simulasi-bayar', [CheckoutController::class, 'simulatePayment'])->name('orders.simulate');
    });
});

// Enterprise Admin OMS (RBAC Multi-Halaman)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Pesanan & Pembelian
    Route::middleware('admin:orders')->group(function () {
        Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [OrderManagementController::class, 'export'])->name('orders.export');
        Route::post('/orders/bulk-status', [OrderManagementController::class, 'bulkStatus'])->name('orders.bulk_status');
        Route::get('/orders/{order}', [OrderManagementController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [OrderManagementController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/sync-midtrans', [OrderManagementController::class, 'syncMidtrans'])->name('orders.sync_midtrans');
    });

    // Produk, Varian, Stok Cabang & Mutasi Audit
    Route::middleware('admin:inventory')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/products', [InventoryController::class, 'storeProduct'])->name('inventory.products.store');
        Route::delete('/inventory/products/bulk-destroy', [InventoryController::class, 'bulkDestroy'])->name('inventory.products.bulk_destroy');
        Route::post('/inventory/products/bulk-branches', [InventoryController::class, 'bulkBranches'])->name('inventory.products.bulk_branches');
        Route::patch('/inventory/products/{product}', [InventoryController::class, 'updateProduct'])->name('inventory.products.update');
        Route::delete('/inventory/products/{product}', [InventoryController::class, 'destroyProduct'])->name('inventory.products.destroy');
        Route::patch('/inventory/products/{product}/stock', [InventoryController::class, 'updateStock'])->name('inventory.stock');
        Route::patch('/inventory/products/{product}/branch-availability', [InventoryController::class, 'toggleBranchAvailability'])->name('inventory.branch_availability');
        Route::post('/inventory/products/{product}/variants', [InventoryController::class, 'storeVariant'])->name('inventory.variants.store');
        Route::delete('/inventory/variants/{variant}', [InventoryController::class, 'destroyVariant'])->name('inventory.variants.destroy');
    });

    // Master Data: Kategori, Cabang & Zona Pengiriman
    Route::middleware('admin:master_data')->group(function () {
        Route::get('/categories', [MasterDataController::class, 'categories'])->name('categories.index');
        Route::post('/categories', [MasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{category}', [MasterDataController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [MasterDataController::class, 'destroyCategory'])->name('categories.destroy');

        Route::get('/stores', [MasterDataController::class, 'stores'])->name('stores.index');
        Route::post('/stores', [MasterDataController::class, 'storeBranch'])->name('stores.store');
        Route::patch('/stores/{store}', [MasterDataController::class, 'updateBranch'])->name('stores.update');
        Route::post('/stores/{store}/zones', [MasterDataController::class, 'storeZone'])->name('stores.zones.store');
        Route::delete('/stores/zones/{zone}', [MasterDataController::class, 'destroyZone'])->name('stores.zones.destroy');
    });

    // Event Promo, Voucher & Sync ML
    Route::middleware('admin:promos')->group(function () {
        Route::get('/promos', [PromoAdminController::class, 'index'])->name('promos.index');
        Route::post('/promos/campaigns', [PromoAdminController::class, 'storeCampaign'])->name('promos.campaigns.store');
        Route::patch('/promos/campaigns/{campaign}', [PromoAdminController::class, 'updateCampaign'])->name('promos.campaigns.update');
        Route::post('/promos/vouchers', [PromoAdminController::class, 'storeVoucher'])->name('promos.vouchers.store');
        Route::patch('/promos/vouchers/{voucher}', [PromoAdminController::class, 'updateVoucher'])->name('promos.vouchers.update');
        Route::delete('/promos/vouchers/{voucher}', [PromoAdminController::class, 'destroyVoucher'])->name('promos.vouchers.destroy');
        Route::post('/promos/ml-sync', [PromoAdminController::class, 'syncMl'])->name('promos.ml_sync');
    });

    // Langganan TaniBox
    Route::middleware('admin:tanibox')->group(function () {
        Route::get('/tanibox', [TaniBoxAdminController::class, 'index'])->name('tanibox.index');
        Route::patch('/tanibox/{subscription}/status', [TaniBoxAdminController::class, 'updateStatus'])->name('tanibox.status');
        Route::patch('/tanibox/deliveries/{delivery}', [TaniBoxAdminController::class, 'updateDelivery'])->name('tanibox.deliveries.update');
    });

    // Mitra B2B & RFQ
    Route::middleware('admin:b2b')->group(function () {
        Route::get('/b2b', [B2bAdminController::class, 'index'])->name('b2b.index');
        Route::patch('/b2b/profiles/{b2bProfile}', [B2bAdminController::class, 'updateProfile'])->name('b2b.profiles.update');
        Route::patch('/b2b/quotes/{quote}', [B2bAdminController::class, 'updateQuote'])->name('b2b.quotes.update');
    });

    // Pelanggan (Read-Only CRM — tanpa promosi role)
    Route::middleware('admin:customers')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    });

    // Tim Internal & Undangan Staff (Khusus Super Admin)
    Route::middleware('admin:team')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team/invite', [TeamController::class, 'invite'])->name('team.invite');
        Route::delete('/team/invitations/{invitation}', [TeamController::class, 'revokeInvitation'])->name('team.invitations.revoke');
        Route::patch('/team/staff/{user}', [TeamController::class, 'updateStaff'])->name('team.staff.update');
    });

    // Midtrans & Webhook
    Route::middleware('admin:settings')->group(function () {
        Route::get('/settings/payments', [PaymentSettingController::class, 'index'])->name('settings.payments');
    });
});
