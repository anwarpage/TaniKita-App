<?php

namespace App\Providers;

use App\Services\CartService;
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
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'home', 'subscriptions'], function ($view) {
            if (! Schema::hasTable('stores')) {
                return;
            }

            $storeContext = app(StoreContext::class);
            $cartService = app(CartService::class);
            $activeStore = $storeContext->current();
            $isLoggedIn = auth()->check();

            $view->with([
                'activeStore' => $activeStore,
                'allStores' => $storeContext->all(),
                'cartCount' => $isLoggedIn ? $cartService->count() : 0,
                'initialCartPayload' => $isLoggedIn ? $cartService->toClientPayload($activeStore) : null,
            ]);
        });
    }
}
