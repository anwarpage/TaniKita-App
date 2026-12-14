<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\MidtransService;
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
        $channel = (string) $request->query('channel', 'all');
        $storeId = $scopedStoreId ?? ($request->integer('store_id') ?: null);
        $orderStatus = (string) $request->query('order_status', 'all');
        $paymentStatus = (string) $request->query('payment_status', 'all');
        $fulfillment = (string) $request->query('fulfillment', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Order::query()
            ->with(['store', 'deliveryZone'])
            ->withCount('items')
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

        $orders = $query->latest()->paginate(20)->withQueryString();

        $summaryBase = Order::query()->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId));
        $summary = [
            'all' => (clone $summaryBase)->count(),
            'to_process' => (clone $summaryBase)->whereIn('order_status', ['confirmed', 'preparing'])->count(),
            'in_transit' => (clone $summaryBase)->whereIn('order_status', ['ready_for_pickup', 'out_for_delivery'])->count(),
            'b2b_count' => (clone $summaryBase)->where('order_channel', 'b2b')->count(),
        ];

        return view('admin.orders.index', compact(
            'orders',
            'stores',
            'summary',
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

        $nextOrderStatus = $validated['order_status'];
        $actorId = $request->user()?->id;

        $result = DB::transaction(function () use ($order, $validated, $nextOrderStatus, $actorId): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $nextPaymentStatus = $validated['payment_status'] ?? $locked->payment_status;
            $isCod = $locked->payment_method === 'cod';
            $isNetB2b = $locked->isNetTerm();

            $error = null;
            if ($locked->order_status === 'cancelled' && $nextOrderStatus !== 'cancelled') {
                $error = 'Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.';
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

            $data = ['order_status' => $nextOrderStatus];
            if (! empty($validated['payment_status'])) {
                $data['payment_status'] = $validated['payment_status'];
                if ($validated['payment_status'] === 'paid' && ! $locked->paid_at) {
                    $data['paid_at'] = now();
                }
            }

            $locked->update($data);

            if (! $wasCancelled && $nextOrderStatus === 'cancelled') {
                $locked->restoreStock($actorId);
            }

            return ['error' => null, 'order' => $locked];
        });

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

        return back()->with('success', "Status pesanan {$updatedOrder->order_number} berhasil diperbarui.");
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

        return response()->streamDownload(function () use ($scopedStoreId): void {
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

            Order::query()
                ->with('store')
                ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
                ->latest()
                ->chunk(200, function ($chunk) use ($out, $csvSafe): void {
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
}
