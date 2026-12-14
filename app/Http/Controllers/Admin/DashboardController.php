<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $stores = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->orderBy('id')
            ->get();
        $selectedStoreId = $scopedStoreId ?? ($request->integer('store_id') ?: null);

        $orderBase = Order::query()->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId));

        $retailPaid = (int) (clone $orderBase)->where('order_channel', 'retail')->where('payment_status', 'paid')->sum('total_amount');
        $b2bPaid = (int) (clone $orderBase)->where('order_channel', 'b2b')->where('payment_status', 'paid')->sum('total_amount');
        $b2bOutstanding = (int) (clone $orderBase)
            ->where('order_channel', 'b2b')
            ->where('payment_term_days', '>', 0)
            ->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')
            ->sum('total_amount');

        $taniBoxPaid = (int) Subscription::query()
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->where('payment_status', 'paid')
            ->sum('price_per_month');

        $stats = [
            'gmv_total' => $retailPaid + $b2bPaid + $taniBoxPaid,
            'retail_paid' => $retailPaid,
            'b2b_paid' => $b2bPaid,
            'b2b_outstanding' => $b2bOutstanding,
            'tanibox_paid' => $taniBoxPaid,
            'revenue_today' => (int) (clone $orderBase)->where('payment_status', 'paid')->whereDate('paid_at', today())->sum('total_amount'),
            'orders_today' => (clone $orderBase)->whereDate('created_at', today())->count(),
            'orders_to_process' => (clone $orderBase)->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'orders_in_delivery' => (clone $orderBase)->whereIn('order_status', ['out_for_delivery', 'ready_for_pickup'])->count(),
            'orders_unpaid' => (clone $orderBase)->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'low_stock_count' => StoreProductStock::query()
                ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
                ->where('is_available', true)
                ->where('stock', '<=', 10)
                ->count(),
            'active_tanibox' => Subscription::query()
                ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
                ->where('status', 'active')
                ->count(),
            'pending_b2b' => B2bProfile::query()->where('status', 'pending')->count(),
            'new_rfq' => B2bQuote::query()->where('status', 'new')->count(),
            'customers_count' => User::query()->where('role', UserRole::Customer->value)->count(),
            'products_count' => Product::query()->count(),
        ];

        $since = Carbon::today()->subDays(6);
        $paidByDate = (clone $orderBase)
            ->where('payment_status', 'paid')
            ->where('paid_at', '>=', $since)
            ->selectRaw('DATE(paid_at) as paid_day, SUM(total_amount) as total')
            ->groupByRaw('DATE(paid_at)')
            ->pluck('total', 'paid_day');

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $dateKey = $day->toDateString();

            $trend[] = [
                'label' => $day->format('d M'),
                'amount' => (int) ($paidByDate[$dateKey] ?? 0),
            ];
        }
        $maxTrend = max(1, (int) collect($trend)->max('amount'));

        $branchPerformance = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->withSum(['orders as paid_revenue' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->withCount('orders')
            ->orderBy('id')
            ->get();

        $priorityOrders = (clone $orderBase)
            ->with('store')
            ->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'])
            ->latest()
            ->limit(8)
            ->get();

        $lowStockItems = StoreProductStock::query()
            ->with(['store', 'product'])
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->where('is_available', true)
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->limit(8)
            ->get();

        return view('admin.overview', compact(
            'stores',
            'selectedStoreId',
            'stats',
            'trend',
            'maxTrend',
            'branchPerformance',
            'priorityOrders',
            'lowStockItems'
        ));
    }
}
