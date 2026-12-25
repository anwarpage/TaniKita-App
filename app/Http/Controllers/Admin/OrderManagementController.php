<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\MidtransService;
use App\Services\VoucherService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderManagementController extends Controller
{
    public function __construct(
        private MidtransService $midtransService,
    ) {}

    public function index(Request $request): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $stores = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->orderBy('id')
            ->get();

        $queue = (string) $request->query('queue', 'all');
        $channel = (string) $request->query('channel', 'all');
        $storeId = $scopedStoreId ?? ($request->integer('store_id') ?: null);
        $orderStatus = (string) $request->query('order_status', 'all');
        $paymentStatus = (string) $request->query('payment_status', 'all');
        $fulfillment = (string) $request->query('fulfillment', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = $this->filteredQuery($request, $scopedStoreId);

        $filteredTotalAmount = (int) (clone $query)->sum('total_amount');
        $orders = $query->with(['store', 'deliveryZone'])->withCount('items')->latest()->paginate(20)->withQueryString();

        $summaryBase = Order::query()->when($storeId, fn ($q) => $q->where('store_id', $storeId));
        $summary = [
            'all' => (clone $summaryBase)->count(),
            'to_process' => (clone $summaryBase)->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'in_transit' => (clone $summaryBase)->whereIn('order_status', ['ready_for_pickup', 'out_for_delivery'])->count(),
            'unpaid' => (clone $summaryBase)->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'overdue' => (clone $summaryBase)
                ->where('order_channel', 'b2b')
                ->where('payment_term_days', '>', 0)
                ->where('payment_status', 'unpaid')
                ->where('order_status', '!=', 'cancelled')
                ->whereNotNull('payment_due_at')
                ->where('payment_due_at', '<', now())
                ->count(),
            'completed' => (clone $summaryBase)->where('order_status', 'completed')->count(),
            'cancelled' => (clone $summaryBase)->where('order_status', 'cancelled')->count(),
            'b2b_count' => (clone $summaryBase)->where('order_channel', 'b2b')->count(),
            'filtered_total_amount' => $filteredTotalAmount,
        ];

        return view('admin.orders.index', compact(
            'orders',
            'stores',
            'summary',
            'queue',
            'channel',
            'storeId',
            'orderStatus',
            'paymentStatus',
            'fulfillment',
            'search'
        ));
    }

    public function show(Request $request, Order $order): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $order->store_id !== $scopedStoreId, 403);

        $order->load(['store', 'items', 'user', 'b2bProfile', 'deliveryZone']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $order->store_id !== $scopedStoreId, 403);

        $validated = $request->validate([
            'order_status' => ['required', 'in:pending,confirmed,preparing,ready_for_pickup,out_for_delivery,completed,cancelled'],
            'payment_status' => ['nullable', 'in:unpaid,paid,expired,failed,refunded'],
        ]);

        $actorId = $request->user()?->id;
        $result = $this->applyTransition($order, $validated['order_status'], $validated['payment_status'] ?? null, $actorId);

        if ($result['error'] !== null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }

            return back()->with('error', $result['error']);
        }

        $updatedOrder = $result['order'];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Pesanan {$updatedOrder->order_number} → {$updatedOrder->orderStatusLabel()} ({$updatedOrder->paymentStatusLabel()})",
                'order_status' => $updatedOrder->order_status,
                'payment_status' => $updatedOrder->payment_status,
            ]);
        }

        return back()->with('success', "Status pesanan {$updatedOrder->order_number} diperbarui menjadi {$updatedOrder->orderStatusLabel()}.");
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'action' => ['required', 'in:advance,preparing,completed'],
        ]);

        $scopedStoreId = $request->user()?->scopedStoreId();
        $actorId = $request->user()?->id;

        $orders = Order::query()
            ->whereIn('id', array_values(array_unique(array_map('intval', $validated['order_ids']))))
            ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
            ->get();

        $updated = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            $targetStatus = null;
            $targetPayment = null;

            if ($validated['action'] === 'advance') {
                $next = $order->nextOperationalAction();
                if ($next !== null) {
                    $targetStatus = $next['order_status'];
                    $targetPayment = $next['payment_status'];
                }
            } elseif ($validated['action'] === 'preparing') {
                $targetStatus = 'preparing';
            } elseif ($validated['action'] === 'completed') {
                $targetStatus = 'completed';
                if ($order->payment_method === 'cod' && $order->payment_status !== 'paid') {
                    $targetPayment = 'paid';
                }
            }

            if ($targetStatus === null) {
                $skipped++;

                continue;
            }

            $res = $this->applyTransition($order, $targetStatus, $targetPayment, $actorId);
            if ($res['error'] === null) {
                $updated++;
            } else {
                $skipped++;
            }
        }

        if ($updated === 0) {
            return back()->with('error', "Tidak ada pesanan yang dapat diperbarui ({$skipped} dilewati karena belum memenuhi syarat status/pembayaran).");
        }

        $msg = "{$updated} pesanan berhasil diproses ke tahap berikutnya.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} dilewati.)";
        }

        return back()->with('success', $msg);
    }

    public function syncMidtrans(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $order->store_id !== $scopedStoreId, 403);

        $result = $this->midtransService->syncTransactionStatus($order);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
                'payment_status' => $result['order']->payment_status,
                'order_status' => $result['order']->order_status,
            ]);
        }

        return back()->with($result['ok'] ? 'success' : 'error', "{$order->order_number}: {$result['message']}");
    }

    public function export(Request $request): StreamedResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $filename = 'tanikita-orders-'.now()->format('Ymd-His').'.csv';
        $query = $this->filteredQuery($request, $scopedStoreId)->with('store')->latest();

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Nomor Pesanan',
                'Channel',
                'PO Number',
                'Tanggal',
                'Cabang',
                'Pelanggan',
                'Telepon',
                'Fulfillment',
                'Layanan Kirim',
                'Pickup Code',
                'Slot',
                'Metode Bayar',
                'Status Bayar',
                'Status Pesanan',
                'Total',
            ]);

            $csvSafe = static function (mixed $value): string {
                $text = (string) ($value ?? '');

                return $text !== '' && preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
            };

            $query->chunk(200, function ($chunk) use ($out, $csvSafe): void {
                foreach ($chunk as $order) {
                    fputcsv($out, [
                        $csvSafe($order->order_number),
                        strtoupper($order->order_channel),
                        $csvSafe($order->po_number ?? '-'),
                        $order->created_at?->format('Y-m-d H:i'),
                        $csvSafe($order->store?->name),
                        $csvSafe($order->customer_name),
                        $csvSafe($order->customer_phone),
                        $order->fulfillment_type,
                        $order->delivery_service,
                        $csvSafe($order->pickup_code ?? '-'),
                        $csvSafe($order->delivery_slot),
                        $order->payment_method ?? '-',
                        $order->payment_status,
                        $order->order_status,
                        $order->total_amount,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Order>
     */
    private function filteredQuery(Request $request, ?int $scopedStoreId): Builder
    {
        $queue = (string) $request->query('queue', 'all');
        $channel = (string) $request->query('channel', 'all');
        $storeId = $scopedStoreId ?? ($request->integer('store_id') ?: null);
        $orderStatus = (string) $request->query('order_status', 'all');
        $paymentStatus = (string) $request->query('payment_status', 'all');
        $fulfillment = (string) $request->query('fulfillment', 'all');
        $search = trim((string) $request->query('q', ''));

        return Order::query()
            ->when($queue === 'to_process', fn ($q) => $q->whereIn('order_status', ['confirmed', 'preparing']))
            ->when($queue === 'in_transit', fn ($q) => $q->whereIn('order_status', ['ready_for_pickup', 'out_for_delivery']))
            ->when($queue === 'unpaid', fn ($q) => $q->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled'))
            ->when($queue === 'overdue', fn ($q) => $q
                ->where('order_channel', 'b2b')
                ->where('payment_term_days', '>', 0)
                ->where('payment_status', 'unpaid')
                ->where('order_status', '!=', 'cancelled')
                ->whereNotNull('payment_due_at')
                ->where('payment_due_at', '<', now()))
            ->when($queue === 'completed', fn ($q) => $q->where('order_status', 'completed'))
            ->when($queue === 'cancelled', fn ($q) => $q->where('order_status', 'cancelled'))
            ->when($channel !== 'all' && in_array($channel, ['retail', 'b2b'], true), fn ($q) => $q->where('order_channel', $channel))
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($orderStatus !== 'all', fn ($q) => $q->where('order_status', $orderStatus))
            ->when($paymentStatus !== 'all', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($fulfillment !== 'all' && in_array($fulfillment, ['delivery', 'pickup'], true), fn ($q) => $q->where('fulfillment_type', $fulfillment))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->whereLike('order_number', "%{$search}%")
                        ->orWhereLike('po_number', "%{$search}%")
                        ->orWhereLike('pickup_code', "%{$search}%")
                        ->orWhereLike('customer_name', "%{$search}%")
                        ->orWhereLike('customer_phone', "%{$search}%");
                });
            });
    }

    /**
     * @return array{error: ?string, order: Order}
     */
    private function applyTransition(Order $order, string $nextOrderStatus, ?string $requestedPaymentStatus, ?int $actorId): array
    {
        return DB::transaction(function () use ($order, $nextOrderStatus, $requestedPaymentStatus, $actorId): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $nextPaymentStatus = $requestedPaymentStatus ?? $locked->payment_status;
            $isCod = $locked->payment_method === 'cod';
            $isNetB2b = $locked->isNetTerm();

            $error = null;
            if ($locked->order_status === 'cancelled' && $nextOrderStatus !== 'cancelled') {
                $error = 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.';
            } elseif ($locked->order_status === 'completed' && $nextOrderStatus !== 'completed') {
                $error = 'Pesanan yang sudah selesai tidak dapat dibatalkan atau dikembalikan ke status sebelumnya.';
            } elseif ($nextOrderStatus === 'ready_for_pickup' && $locked->fulfillment_type !== 'pickup') {
                $error = 'Status Siap Diambil hanya untuk pesanan Pick Up.';
            } elseif ($nextOrderStatus === 'out_for_delivery' && $locked->fulfillment_type !== 'delivery') {
                $error = 'Status Diantar Kurir hanya untuk pesanan Delivery.';
            } elseif ($nextOrderStatus === 'completed' && ! $isNetB2b && $nextPaymentStatus !== 'paid') {
                $error = 'Pesanan non-NET yang belum lunas tidak dapat ditandai Selesai. Ubah status pembayaran ke Lunas terlebih dahulu.';
            } elseif (! $isCod && ! $isNetB2b && in_array($nextOrderStatus, ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'], true) && $nextPaymentStatus !== 'paid') {
                $error = 'Pesanan prepaid yang belum lunas tidak dapat diproses.';
            }

            if ($error !== null) {
                return ['error' => $error, 'order' => $locked];
            }

            $wasCancelled = $locked->order_status === 'cancelled';

            $data = array_merge(
                ['order_status' => $nextOrderStatus],
                $locked->deliveryMilestoneAttributes($nextOrderStatus)
            );
            if (! empty($requestedPaymentStatus)) {
                $data['payment_status'] = $requestedPaymentStatus;
                if ($requestedPaymentStatus === 'paid' && ! $locked->paid_at) {
                    $data['paid_at'] = now();
                }
            }

            $locked->update($data);

            if (! $wasCancelled && $nextOrderStatus === 'cancelled') {
                $locked->restoreStock($actorId);
                app(VoucherService::class)->releaseForOrder($locked);
            }

            return ['error' => null, 'order' => $locked];
        });
    }
}
