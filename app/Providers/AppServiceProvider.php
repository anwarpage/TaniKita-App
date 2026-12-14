<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\FulfillmentService;
use App\Services\StoreContext;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StoreContext::class);
        $this->app->singleton(CartService::class);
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
    }
}
