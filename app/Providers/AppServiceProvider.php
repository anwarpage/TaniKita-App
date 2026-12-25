<?php

namespace App\Providers;

use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Category;
use App\Models\Order;
use App\Models\StoreProductStock;
use App\Models\TaniBoxDelivery;
use App\Services\CartService;
use App\Services\FulfillmentService;
use App\Services\MlServiceClient;
use App\Services\StoreContext;
use App\Services\VoucherService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StoreContext::class);
        $this->app->singleton(CartService::class);
        $this->app->singleton(MlServiceClient::class);
        $this->app->singleton(VoucherService::class);
        $this->app->singleton(FulfillmentService::class);
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'home', 'tanibox.*', 'b2b.*'], function ($view): void {
            $request = request();
            $shared = $request->attributes->get('_tk_view_shared');

            if ($shared === null) {
                if (! Schema::hasTable('stores')) {
                    $request->attributes->set('_tk_view_shared', false);

                    return;
                }

                $storeContext = app(StoreContext::class);
                $cartService = app(CartService::class);
                $activeStore = $storeContext->current();
                $user = auth()->user();
                $isCustomer = $user !== null && $user->isCustomer();
                $isStaffPreview = $user !== null && $user->isStaff();

                $shared = [
                    'activeStore' => $activeStore,
                    'allStores' => $storeContext->all(),
                    'navCategories' => Schema::hasTable('categories')
                        ? Category::query()->orderBy('sort_order')->get(['id', 'name', 'slug', 'layer'])
                        : collect(),
                    'isStaffPreview' => $isStaffPreview,
                    'cartCount' => $isCustomer ? $cartService->count() : 0,
                    'initialCartPayload' => $isCustomer ? $cartService->toClientPayload($activeStore) : null,
                ];
                $request->attributes->set('_tk_view_shared', $shared);
            }

            if (is_array($shared)) {
                $view->with($shared);
            }
        });

        View::composer('layouts.admin', function ($view): void {
            $request = request();
            $cached = $request->attributes->get('_tk_admin_badges');

            if ($cached === null) {
                $user = auth()->user();
                if (! $user || ! $user->isStaff() || ! Schema::hasTable('orders')) {
                    $cached = [
                        'orders_to_process' => 0,
                        'overdue_b2b' => 0,
                        'low_stock' => 0,
                        'b2b_action' => 0,
                        'tanibox_due' => 0,
                    ];
                } else {
                    $scopedStoreId = $user->scopedStoreId();

                    $ordersToProcess = $user->hasPermission('orders')
                        ? Order::query()
                            ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
                            ->whereIn('order_status', ['confirmed', 'preparing'])
                            ->count()
                        : 0;

                    $overdueB2b = $user->hasPermission('orders')
                        ? Order::query()
                            ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
                            ->where('order_channel', 'b2b')
                            ->where('payment_status', 'unpaid')
                            ->where('order_status', '!=', 'cancelled')
                            ->whereNotNull('payment_due_at')
                            ->where('payment_due_at', '<', now())
                            ->count()
                        : 0;

                    $lowStock = $user->hasPermission('inventory') && Schema::hasTable('store_product_stocks')
                        ? StoreProductStock::query()
                            ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
                            ->where('is_available', true)
                            ->where('stock', '<=', 10)
                            ->count()
                        : 0;

                    $b2bAction = $user->hasPermission('b2b') && Schema::hasTable('b2b_profiles')
                        ? (B2bProfile::query()->where('status', 'pending')->count()
                            + (Schema::hasTable('b2b_quotes') ? B2bQuote::query()->where('status', 'new')->count() : 0))
                        : 0;

                    $taniboxDue = $user->hasPermission('tanibox') && Schema::hasTable('tani_box_deliveries')
                        ? TaniBoxDelivery::query()
                            ->whereIn('status', ['scheduled', 'preparing'])
                            ->whereDate('scheduled_date', '<=', today()->addDays(2))
                            ->when($scopedStoreId, fn ($q) => $q->whereHas('subscription', fn ($sq) => $sq->where('store_id', $scopedStoreId)))
                            ->count()
                        : 0;

                    $cached = [
                        'orders_to_process' => $ordersToProcess,
                        'overdue_b2b' => $overdueB2b,
                        'low_stock' => $lowStock,
                        'b2b_action' => $b2bAction,
                        'tanibox_due' => $taniboxDue,
                    ];
                }

                $request->attributes->set('_tk_admin_badges', $cached);
            }

            $view->with('adminBadges', $cached);
        });
    }
}
