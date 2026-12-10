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
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(
        private MidtransService $midtransService,
    ) {}

    public function dashboard(Request $request): View
    {
        $stores = Store::query()->orderBy('id')->get();
        $selectedStoreId = (int) ($request->query('store_id') ?: $stores->first()?->id);
        $activeSection = (string) $request->query('tab', 'overview');

        $stats = [
            'revenue_paid' => (int) Order::query()->where('payment_status', 'paid')->sum('total_amount'),
            'revenue_today' => (int) Order::query()->where('payment_status', 'paid')->whereDate('paid_at', today())->sum('total_amount'),
            'orders_today' => Order::query()->whereDate('created_at', today())->count(),
            'orders_total' => Order::query()->count(),
            'orders_to_process' => Order::query()->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'orders_in_delivery' => Order::query()->whereIn('order_status', ['out_for_delivery', 'ready_for_pickup'])->count(),
            'orders_completed' => Order::query()->where('order_status', 'completed')->count(),
            'orders_unpaid' => Order::query()->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'active_subscriptions' => Subscription::query()->where('status', 'active')->count(),
            'flash_sale_count' => Product::query()->where('is_flash_sale', true)->count(),
            'low_stock_count' => StoreProductStock::query()->where('store_id', $selectedStoreId)->where('stock', '<=', 10)->count(),
            'customers_count' => User::query()->where('role', 'customer')->count(),
            'products_count' => Product::query()->count(),
        ];

        $branchRevenue = Store::query()
            ->withSum(['orders as paid_revenue' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->withCount('orders')
            ->orderBy('id')
            ->get();

        $paymentMethodBreakdown = Order::query()
            ->select('payment_method', DB::raw('COUNT(*) as total_orders'), DB::raw("SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as paid_total"))
            ->groupBy('payment_method')
            ->orderByDesc('total_orders')
            ->get();

        $orders = Order::query()
            ->with(['store', 'items', 'user'])
            ->latest()
            ->limit(100)
            ->get();

        $products = Product::query()
            ->with(['category', 'storeStocks' => fn ($q) => $q->where('store_id', $selectedStoreId)])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $categories = Category::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();
        $subscriptions = Subscription::query()->with(['store', 'user'])->latest()->limit(50)->get();

        $users = User::query()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->latest()
            ->limit(100)
            ->get();

        $midtransInfo = [
            'configured' => $this->midtransService->isConfigured(),
            'is_production' => (bool) config('midtrans.is_production'),
            'webhook_url' => route('midtrans.webhook'),
            'client_key_preview' => config('midtrans.client_key') ? Str::mask((string) config('midtrans.client_key'), '*', 6, -4) : 'Belum diset',
        ];

        return view('admin.dashboard', compact(
            'stores',
            'selectedStoreId',
            'activeSection',
            'stats',
            'branchRevenue',
            'paymentMethodBreakdown',
            'orders',
            'products',
            'categories',
            'subscriptions',
            'users',
            'midtransInfo'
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
        $isCod = $order->payment_method === 'cod';

        $error = null;
        if ($order->order_status === 'cancelled' && $nextOrderStatus !== 'cancelled') {
            $error = 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.';
        } elseif ($nextOrderStatus === 'ready_for_pickup' && $order->fulfillment_type !== 'pickup') {
            $error = 'Status Siap Diambil hanya untuk pesanan Click & Collect.';
        } elseif ($nextOrderStatus === 'out_for_delivery' && $order->fulfillment_type !== 'delivery') {
            $error = 'Status Diantar Kurir hanya untuk pesanan Delivery.';
        } elseif ($nextOrderStatus === 'completed' && $nextPaymentStatus !== 'paid') {
            $error = 'Pesanan belum lunas tidak dapat ditandai Selesai. Ubah status pembayaran ke Lunas terlebih dahulu.';
        } elseif (! $isCod && in_array($nextOrderStatus, ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'], true) && $nextPaymentStatus !== 'paid') {
            $error = 'Pesanan non-COD yang belum lunas tidak dapat diproses.';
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
                'message' => "Pesanan {$updatedOrder->order_number} → {$updatedOrder->orderStatusLabel()} ({$updatedOrder->paymentStatusLabel()})",
                'order_status' => $updatedOrder->order_status,
                'order_status_label' => $updatedOrder->orderStatusLabel(),
                'payment_status' => $updatedOrder->payment_status,
                'payment_status_label' => $updatedOrder->paymentStatusLabel(),
            ]);
        }

        return back()->with('success', "Status pesanan {$updatedOrder->order_number} diperbarui.");
    }

    public function syncOrderMidtrans(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $result = $this->midtransService->syncTransactionStatus($order);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
                'payment_status' => $result['order']->payment_status,
                'order_status' => $result['order']->order_status,
            ]);
        }

        return redirect()
            ->route('admin.dashboard', ['tab' => 'orders'])
            ->with($result['ok'] ? 'success' : 'error', "{$order->order_number}: {$result['message']}");
    }

    public function exportOrders(): StreamedResponse
    {
        $filename = 'tanikita-orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Nomor Pesanan',
                'Tanggal',
                'Cabang',
                'Pelanggan',
                'HP',
                'Pengiriman',
                'Slot',
                'Metode Pembayaran',
                'Status Pembayaran',
                'Status Pesanan',
                'Total (Rp)',
            ]);

            Order::query()->with('store')->latest()->chunk(200, function ($chunk) use ($out): void {
                foreach ($chunk as $order) {
                    fputcsv($out, [
                        $order->order_number,
                        $order->created_at?->format('Y-m-d H:i:s'),
                        $order->store?->name,
                        $order->customer_name,
                        $order->customer_phone,
                        $order->fulfillment_type,
                        $order->delivery_slot,
                        $order->paymentMethodLabel(),
                        $order->paymentStatusLabel(),
                        $order->orderStatusLabel(),
                        $order->total_amount,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:500'],
            'origin' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:250'],
            'is_private_label' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'price' => $validated['price'],
            'origin' => $validated['origin'] ?? $product->origin,
            'short_description' => $validated['short_description'] ?? $product->short_description,
            'description' => $validated['short_description'] ?? $product->description,
            'is_private_label' => $request->boolean('is_private_label'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'inventory'])->with('success', "Produk {$product->name} berhasil diperbarui.");
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'inventory'])->with('success', "Produk {$name} berhasil dihapus.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'layer' => ['required', 'in:fresh,daily_needs,value_added'],
            'description' => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'layer' => $validated['layer'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])->with('success', "Kategori {$validated['name']} berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'layer' => ['required', 'in:fresh,daily_needs,value_added'],
            'description' => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'layer' => $validated['layer'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->route('admin.dashboard', ['tab' => 'categories'])->with('error', "Kategori {$category->name} masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])->with('success', "Kategori {$name} berhasil dihapus.");
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:400'],
            'phone' => ['required', 'string', 'max:30'],
            'opening_hours' => ['required', 'string', 'max:60'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'free_delivery_min' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $store = Store::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'city' => $validated['city'],
            'address' => $validated['address'],
            'phone' => $validated['phone'],
            'opening_hours' => $validated['opening_hours'],
            'delivery_fee' => $validated['delivery_fee'],
            'free_delivery_min' => $validated['free_delivery_min'],
            'is_active' => true,
        ]);

        foreach (Product::query()->get() as $product) {
            StoreProductStock::query()->firstOrCreate(
                ['store_id' => $store->id, 'product_id' => $product->id],
                ['stock' => 20, 'is_available' => true]
            );
        }

        return redirect()->route('admin.dashboard', ['tab' => 'stores'])->with('success', "Cabang {$store->name} berhasil ditambahkan.");
    }

    public function updateBranch(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:400'],
            'phone' => ['required', 'string', 'max:30'],
            'opening_hours' => ['required', 'string', 'max:60'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'free_delivery_min' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $store->update([
            'name' => $validated['name'],
            'city' => $validated['city'],
            'address' => $validated['address'],
            'phone' => $validated['phone'],
            'opening_hours' => $validated['opening_hours'],
            'delivery_fee' => $validated['delivery_fee'],
            'free_delivery_min' => $validated['free_delivery_min'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'stores'])->with('success', "Cabang {$store->name} berhasil diperbarui.");
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('admin.dashboard', ['tab' => 'users'])->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:customer,admin'],
        ]);

        $user->update(['role' => $validated['role']]);

        return redirect()->route('admin.dashboard', ['tab' => 'users'])->with('success', "Role {$user->name} diperbarui menjadi {$validated['role']}.");
    }

    public function updateSubscriptionStatus(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,paused,cancelled'],
        ]);

        $subscription->update(['status' => $validated['status']]);

        return redirect()->route('admin.dashboard', ['tab' => 'subscriptions'])->with('success', "Status langganan {$subscription->customer_name} diperbarui.");
    }
}
