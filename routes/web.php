<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Storefront Omnichannel
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [HomeController::class, 'catalog'])->name('catalog');
Route::get('/produk/{slug}', [HomeController::class, 'product'])->name('product.show');
Route::get('/api-web/search', [HomeController::class, 'searchSuggest'])->name('search.suggest');
Route::post('/cabang/pilih', [HomeController::class, 'switchStore'])->name('store.switch');

// Kotak Panen (Langganan Mingguan)
Route::get('/kotak-panen', [HomeController::class, 'subscriptions'])->name('subscriptions.index');
Route::post('/kotak-panen', [HomeController::class, 'storeSubscription'])
    ->middleware('throttle:5,1')
    ->name('subscriptions.store');

// Webhook Midtrans (server-to-server, diverifikasi SHA-512)
Route::post('/midtrans/webhook', [CheckoutController::class, 'webhook'])->name('midtrans.webhook');

// Auth & Akun Pelanggan
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    // Pengaturan Akun, Profil, Riwayat Pembelian & Langganan
    Route::get('/akun', [AccountController::class, 'index'])->name('account.index');
    Route::patch('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::patch('/akun/kata-sandi', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/akun/langganan', [AccountController::class, 'subscriptions'])->name('account.subscriptions');
    Route::patch('/akun/langganan/{subscription}/status', [AccountController::class, 'updateSubscriptionStatus'])->name('account.subscriptions.status');
    Route::get('/pesanan-saya', [AccountController::class, 'orders'])->name('orders.index');

    // Keranjang Belanja (wajib login)
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::get('/keranjang/state', [CartController::class, 'state'])->name('cart.state');
    Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{product}', [CartController::class, 'remove'])->name('cart.remove');

    // Checkout & Pembayaran Midtrans (wajib login)
    Route::post('/beli-langsung', [CheckoutController::class, 'buyNow'])->name('checkout.buy_now');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan/{orderNumber}', [CheckoutController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/{orderNumber}/nota', [CheckoutController::class, 'invoice'])->name('orders.invoice');
    Route::post('/pesanan/{orderNumber}/cek-status', [CheckoutController::class, 'syncPayment'])->name('orders.sync_payment');
    Route::post('/pesanan/{orderNumber}/batalkan', [CheckoutController::class, 'cancelOrder'])->name('orders.cancel');
    Route::post('/pesanan/{orderNumber}/selesai', [CheckoutController::class, 'confirmReceived'])->name('orders.confirm_received');
    Route::post('/pesanan/{orderNumber}/simulasi-bayar', [CheckoutController::class, 'simulatePayment'])->name('orders.simulate');
});

// Dashboard Admin TaniKita Store
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    // Pesanan
    Route::get('/orders/export', [AdminController::class, 'exportOrders'])->name('orders.export');
    Route::patch('/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])->name('orders.status');
    Route::post('/orders/{order}/sync-midtrans', [AdminController::class, 'syncOrderMidtrans'])->name('orders.sync_midtrans');

    // Produk & Stok
    Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])->name('products.destroy');
    Route::patch('/products/{product}/stock', [AdminController::class, 'updateProductStock'])->name('products.stock');

    // Kategori
    Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');

    // Cabang / Store
    Route::post('/stores', [AdminController::class, 'storeBranch'])->name('stores.store');
    Route::patch('/stores/{store}', [AdminController::class, 'updateBranch'])->name('stores.update');

    // Pelanggan / Users
    Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');

    // Langganan Kotak Panen
    Route::patch('/subscriptions/{subscription}/status', [AdminController::class, 'updateSubscriptionStatus'])->name('subscriptions.status');
});
