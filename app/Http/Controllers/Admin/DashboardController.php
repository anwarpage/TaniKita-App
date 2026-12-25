<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use App\Models\TaniBoxDelivery;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $rangeDays = in_array($request->integer('range', 7), [7, 14, 30], true) ? $request->integer('range', 7) : 7;

        $periodStart = Carbon::today()->subDays($rangeDays - 1)->startOfDay();
        $prevPeriodStart = (clone $periodStart)->subDays($rangeDays);
        $prevPeriodEnd = (clone $periodStart)->subSecond();

        $orderBase = Order::query()->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId));

        $retailPaid = (int) (clone $orderBase)->where('order_channel', 'retail')->where('payment_status', 'paid')->sum('total_amount');
        $b2bPaid = (int) (clone $orderBase)->where('order_channel', 'b2b')->where('payment_status', 'paid')->sum('total_amount');

        $b2bUnpaidQuery = (clone $orderBase)
            ->where('order_channel', 'b2b')
            ->where('payment_term_days', '>', 0)
            ->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled');

        $b2bOutstanding = (int) (clone $b2bUnpaidQuery)->sum('total_amount');
        $b2bOverdueCount = (clone $b2bUnpaidQuery)->whereNotNull('payment_due_at')->where('payment_due_at', '<', now())->count();
        $b2bOverdueAmount = (int) (clone $b2bUnpaidQuery)->whereNotNull('payment_due_at')->where('payment_due_at', '<', now())->sum('total_amount');

        $taniBoxPaid = (int) Subscription::query()
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->where('payment_status', 'paid')
            ->sum('price_per_month');

        // Period performance & growth comparison
        $periodPaidOrders = (clone $orderBase)
            ->where('payment_status', 'paid')
            ->where('paid_at', '>=', $periodStart);

        $periodGmv = (int) (clone $periodPaidOrders)->sum('total_amount');
        $periodPaidCount = (clone $periodPaidOrders)->count();

        $prevPeriodGmv = (int) (clone $orderBase)
            ->where('payment_status', 'paid')
            ->whereBetween('paid_at', [$prevPeriodStart, $prevPeriodEnd])
            ->sum('total_amount');

        $gmvGrowthPct = $prevPeriodGmv > 0
            ? round((($periodGmv - $prevPeriodGmv) / $prevPeriodGmv) * 100, 1)
            : ($periodGmv > 0 ? 100.0 : 0.0);

        $aov = $periodPaidCount > 0 ? (int) round($periodGmv / $periodPaidCount) : 0;

        // Fulfillment completion health in period
        $periodNonCancelled = (clone $orderBase)
            ->where('created_at', '>=', $periodStart)
            ->where('order_status', '!=', 'cancelled')
            ->count();
        $periodCompleted = (clone $orderBase)
            ->where('created_at', '>=', $periodStart)
            ->where('order_status', 'completed')
            ->count();
        $fulfillmentRate = $periodNonCancelled > 0
            ? round(($periodCompleted / $periodNonCancelled) * 100, 1)
            : 100.0;

        $outOfStockCount = StoreProductStock::query()
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->where('is_available', true)
            ->where('stock', '<=', 0)
            ->count();

        $lowStockCount = StoreProductStock::query()
            ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
            ->where('is_available', true)
            ->where('stock', '<=', 10)
            ->count();

        $taniboxDueSoon = TaniBoxDelivery::query()
            ->whereIn('status', ['scheduled', 'preparing'])
            ->whereDate('scheduled_date', '<=', today()->addDays(2))
            ->when($selectedStoreId, fn ($q) => $q->whereHas('subscription', fn ($sq) => $sq->where('store_id', $selectedStoreId)))
            ->count();

        $stats = [
            'gmv_total' => $retailPaid + $b2bPaid + $taniBoxPaid,
            'period_gmv' => $periodGmv,
            'prev_period_gmv' => $prevPeriodGmv,
            'gmv_growth_pct' => $gmvGrowthPct,
            'period_paid_count' => $periodPaidCount,
            'aov' => $aov,
            'fulfillment_rate' => $fulfillmentRate,
            'period_completed' => $periodCompleted,
            'period_non_cancelled' => $periodNonCancelled,
            'retail_paid' => $retailPaid,
            'b2b_paid' => $b2bPaid,
            'b2b_outstanding' => $b2bOutstanding,
            'b2b_overdue_count' => $b2bOverdueCount,
            'b2b_overdue_amount' => $b2bOverdueAmount,
            'tanibox_paid' => $taniBoxPaid,
            'tanibox_due_soon' => $taniboxDueSoon,
            'revenue_today' => (int) (clone $orderBase)->where('payment_status', 'paid')->whereDate('paid_at', today())->sum('total_amount'),
            'orders_today' => (clone $orderBase)->whereDate('created_at', today())->count(),
            'orders_to_process' => (clone $orderBase)->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'orders_in_delivery' => (clone $orderBase)->whereIn('order_status', ['out_for_delivery', 'ready_for_pickup'])->count(),
            'orders_unpaid' => (clone $orderBase)->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'out_of_stock_count' => $outOfStockCount,
            'low_stock_count' => $lowStockCount,
            'active_tanibox' => Subscription::query()
                ->when($selectedStoreId, fn ($q) => $q->where('store_id', $selectedStoreId))
                ->where('status', 'active')
                ->count(),
            'pending_b2b' => B2bProfile::query()->where('status', 'pending')->count(),
            'new_rfq' => B2bQuote::query()->where('status', 'new')->count(),
            'customers_count' => User::query()->where('role', UserRole::Customer->value)->count(),
            'products_count' => Product::query()->count(),
        ];

        $paidByDate = (clone $orderBase)
            ->where('payment_status', 'paid')
            ->where('paid_at', '>=', $periodStart)
            ->selectRaw('DATE(paid_at) as paid_day, SUM(total_amount) as total, COUNT(*) as order_count')
            ->groupByRaw('DATE(paid_at)')
            ->get()
            ->keyBy('paid_day');

        $trend = [];
        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $dateKey = $day->toDateString();
            $row = $paidByDate->get($dateKey);

            $trend[] = [
                'date' => $dateKey,
                'label' => $day->format('d M'),
                'short_label' => $rangeDays > 14 ? $day->format('d/m') : $day->format('d M'),
                'amount' => (int) ($row->total ?? 0),
                'orders' => (int) ($row->order_count ?? 0),
            ];
        }
        $maxTrend = max(1, (int) collect($trend)->max('amount'));

        $branchPerformance = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->withSum(['orders as paid_revenue' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->withCount('orders')
            ->withCount(['orders as active_orders_count' => fn ($q) => $q->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'])])
            ->orderBy('id')
            ->get()
            ->sortByDesc(fn (Store $branch): int => (int) ($branch->paid_revenue ?? 0))
            ->values();

        $topProducts = OrderItem::query()
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal) as total_revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', 'paid')
            ->where('orders.paid_at', '>=', $periodStart)
            ->when($selectedStoreId, fn ($q) => $q->where('orders.store_id', $selectedStoreId))
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        $priorityOrders = (clone $orderBase)
            ->with('store')
            ->withCount('items')
            ->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'])
            ->orderByRaw("CASE order_status WHEN 'confirmed' THEN 1 WHEN 'preparing' THEN 2 WHEN 'ready_for_pickup' THEN 3 ELSE 4 END")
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
            'rangeDays',
            'stats',
            'trend',
            'maxTrend',
            'branchPerformance',
            'topProducts',
            'priorityOrders',
            'lowStockItems'
        ));
    }
}
