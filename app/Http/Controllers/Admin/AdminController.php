<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $stores = Store::query()->orderBy('id')->get();
        $selectedStoreId = (int) ($request->query('store_id') ?: $stores->first()?->id);
        $activeSection = (string) $request->query('tab', 'overview');

        $stats = [
            'revenue_paid' => (int) Order::query()->where('payment_status', 'paid')->sum('total_amount'),
            'orders_total' => Order::query()->count(),
            'orders_to_process' => Order::query()->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'orders_unpaid' => Order::query()->where('payment_status', 'unpaid')->count(),
            'active_subscriptions' => Subscription::query()->where('status', 'active')->count(),
            'flash_sale_count' => Product::query()->where('is_flash_sale', true)->count(),
            'low_stock_count' => StoreProductStock::query()->where('store_id', $selectedStoreId)->where('stock', '<=', 10)->count(),
        ];

        $branchRevenue = Store::query()
            ->withSum(['orders as paid_revenue' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->withCount('orders')
            ->get();

        $orders = Order::query()
            ->with(['store', 'items'])
            ->latest()
            ->limit(25)
            ->get();

        $products = Product::query()
            ->with(['category', 'storeStocks' => fn ($q) => $q->where('store_id', $selectedStoreId)])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $categories = Category::query()->orderBy('sort_order')->get();
        $subscriptions = Subscription::query()->with('store')->latest()->limit(20)->get();

        return view('admin.dashboard', compact(
            'stores',
            'selectedStoreId',
            'activeSection',
            'stats',
            'branchRevenue',
            'orders',
            'products',
            'categories',
            'subscriptions'
        ));
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'in:pending,confirmed,preparing,ready_for_pickup,out_for_delivery,completed,cancelled'],
            'payment_status' => ['nullable', 'in:unpaid,paid,expired,failed,refunded'],
        ]);

        $nextOrderStatus = $validated['order_status'];
        $nextPaymentStatus = $validated['payment_status'] ?? $order->payment_status;

        $error = null;
        if ($order->order_status === 'cancelled' && $nextOrderStatus !== 'cancelled') {
            $error = 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.';
        } elseif ($nextOrderStatus === 'ready_for_pickup' && $order->fulfillment_type !== 'pickup') {
            $error = 'Status Siap Diambil hanya untuk pesanan Click & Collect.';
        } elseif ($nextOrderStatus === 'out_for_delivery' && $order->fulfillment_type !== 'delivery') {
            $error = 'Status Diantar Kurir hanya untuk pesanan Delivery.';
        } elseif (in_array($nextOrderStatus, ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery', 'completed'], true) && $nextPaymentStatus !== 'paid') {
            $error = 'Pesanan belum lunas tidak dapat diproses atau diselesaikan.';
        }

        if ($error) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $error], 422);
            }

            return back()->with('error', $error);
        }

        $updatedOrder = DB::transaction(function () use ($order, $validated, $nextOrderStatus) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $wasCancelled = $locked->order_status === 'cancelled';

            $data = ['order_status' => $nextOrderStatus];
            if (! empty($validated['payment_status'])) {
                $data['payment_status'] = $validated['payment_status'];
                if ($validated['payment_status'] === 'paid' && ! $locked->paid_at) {
                    $data['paid_at'] = now();
                }
            }

            $locked->update($data);

            if (! $wasCancelled && $nextOrderStatus === 'cancelled') {
                $locked->restoreStock();
            }

            return $locked;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Pesanan {$updatedOrder->order_number} → {$updatedOrder->orderStatusLabel()}",
                'order_status' => $updatedOrder->order_status,
                'order_status_label' => $updatedOrder->orderStatusLabel(),
            ]);
        }

        return back()->with('success', "Status pesanan {$updatedOrder->order_number} diperbarui.");
    }

    public function updateProductStock(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'stock' => ['required', 'integer', 'min:0', 'max:9999'],
            'price' => ['required', 'integer', 'min:500'],
            'is_flash_sale' => ['nullable', 'boolean'],
            'flash_sale_price' => ['nullable', 'integer', 'min:500', 'lt:price'],
        ]);

        $isFlashSale = $request->boolean('is_flash_sale');
        $flashPrice = $validated['flash_sale_price'] ?? null;

        if ($isFlashSale) {
            if ($validated['price'] < 1000 && $flashPrice === null) {
                $message = 'Harga normal minimal Rp 1.000 untuk mengaktifkan Tebus Segar Sore.';

                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => $message], 422)
                    : back()->with('error', $message);
            }

            $flashPrice = $flashPrice ?? max(500, min((int) round($validated['price'] * 0.7), $validated['price'] - 500));
        }

        $product->update([
            'price' => $validated['price'],
            'is_flash_sale' => $isFlashSale,
            'flash_sale_price' => $flashPrice,
        ]);

        StoreProductStock::query()->updateOrCreate(
            ['store_id' => $validated['store_id'], 'product_id' => $product->id],
            ['stock' => $validated['stock'], 'is_available' => $validated['stock'] > 0]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "{$product->name} disimpan",
            ]);
        }

        return back()->with('success', "Stok & harga {$product->name} berhasil diperbarui.");
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:500'],
            'origin' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:250'],
            'is_private_label' => ['nullable', 'boolean'],
            'initial_stock' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $slug = Str::slug($validated['name']).'-'.strtolower(Str::random(4));
        $product = Product::query()->create([
            'category_id' => $validated['category_id'],
            'sku' => 'TK-'.strtoupper(Str::random(6)),
            'name' => $validated['name'],
            'slug' => $slug,
            'unit' => $validated['unit'],
            'price' => $validated['price'],
            'origin' => $validated['origin'] ?? 'Mitra TaniKita Lokal',
            'short_description' => $validated['short_description'] ?? 'Produk segar pilihan TaniKita Store.',
            'description' => $validated['short_description'] ?? 'Produk segar pilihan TaniKita Store.',
            'image' => 'images/products/tomat.webp',
            'is_private_label' => $request->boolean('is_private_label'),
            'is_active' => true,
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'label' => $validated['unit'],
            'unit_type' => 'pack',
            'unit_value' => 1,
            'price' => $validated['price'],
            'is_default' => true,
            'sort_order' => 1,
        ]);

        foreach (Store::query()->get() as $store) {
            StoreProductStock::query()->create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'stock' => $validated['initial_stock'],
                'is_available' => $validated['initial_stock'] > 0,
            ]);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'inventory'])->with('success', "Produk {$product->name} berhasil ditambahkan ke semua cabang.");
    }
}
