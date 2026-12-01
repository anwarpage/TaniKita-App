<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    public function isConfigured(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    public function configure(): void
    {
        Config::$serverKey = (string) config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized');
        Config::$is3ds = (bool) config('midtrans.is_3ds');
    }

    public function createSnapToken(Order $order): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $this->configure();
        $order->loadMissing('items');

        $itemDetails = [];
        foreach ($order->items as $item) {
            $itemDetails[] = [
                'id' => (string) ($item->product_id ?? $item->id),
                'price' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'name' => mb_substr($item->product_name, 0, 50),
            ];
        }

        if ($order->delivery_fee > 0) {
            $itemDetails[] = [
                'id' => 'DELIVERY-FEE',
                'price' => (int) $order->delivery_fee,
                'quantity' => 1,
                'name' => 'Ongkir Kurir TaniKita',
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->total_amount,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ],
            'item_details' => $itemDetails,
            'enabled_payments' => [
                'other_qris',
                'gopay',
                'shopeepay',
                'bca_va',
                'bni_va',
                'bri_va',
                'echannel',
                'permata_va',
            ],
            'callbacks' => [
                'finish' => route('orders.show', $order->order_number),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap error: '.$e->getMessage(), [
                'order_number' => $order->order_number,
            ]);

            return null;
        }
    }

    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $expected = hash(
            'sha512',
            ($payload['order_id'] ?? '')
            .($payload['status_code'] ?? '')
            .($payload['gross_amount'] ?? '')
            .$serverKey
        );

        return hash_equals($expected, (string) ($payload['signature_key'] ?? ''));
    }

    public function applyTransactionStatus(Order $order, array $payload): Order
    {
        return DB::transaction(function () use ($order, $payload) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $transactionStatus = $payload['transaction_status'] ?? '';
            $fraudStatus = $payload['fraud_status'] ?? 'accept';
            $paymentType = $payload['payment_type'] ?? $locked->payment_method;

            // Prevent out-of-order webhooks from downgrading a paid order
            if ($locked->payment_status === 'paid' && $transactionStatus !== 'refund') {
                return $locked;
            }

            $wasCancelled = $locked->order_status === 'cancelled';
            $paymentStatus = $locked->payment_status;
            $orderStatus = $locked->order_status;
            $paidAt = $locked->paid_at;

            if ($transactionStatus === 'capture') {
                if ($fraudStatus === 'accept') {
                    $paymentStatus = 'paid';
                    $orderStatus = $locked->order_status === 'pending' ? 'confirmed' : $locked->order_status;
                    $paidAt = $paidAt ?? now();
                }
            } elseif ($transactionStatus === 'settlement') {
                $paymentStatus = 'paid';
                $orderStatus = $locked->order_status === 'pending' ? 'confirmed' : $locked->order_status;
                $paidAt = $paidAt ?? now();
            } elseif ($transactionStatus === 'pending') {
                if (! $wasCancelled) {
                    $paymentStatus = 'unpaid';
                }
            } elseif ($transactionStatus === 'expire') {
                $paymentStatus = 'expired';
                $orderStatus = 'cancelled';
            } elseif (in_array($transactionStatus, ['deny', 'cancel'], true)) {
                $paymentStatus = 'failed';
                $orderStatus = 'cancelled';
            } elseif ($transactionStatus === 'refund') {
                $paymentStatus = 'refunded';
                $orderStatus = 'cancelled';
            }

            $locked->update([
                'payment_status' => $paymentStatus,
                'order_status' => $orderStatus,
                'payment_method' => $paymentType,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                'midtrans_response' => $payload,
                'paid_at' => $paidAt,
            ]);

            if (! $wasCancelled && $orderStatus === 'cancelled') {
                $locked->restoreStock();
            }

            return $locked;
        });
    }
}
