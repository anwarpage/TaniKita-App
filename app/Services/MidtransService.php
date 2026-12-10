<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    /**
     * Daftar metode pembayaran yang tersedia di checkout TaniKita.
     *
     * @return array<string, array{code: string, label: string, group: string, description: string, midtrans_channel: ?string, is_online: bool}>
     */
    public static function paymentMethods(): array
    {
        return [
            'qris' => [
                'code' => 'qris',
                'label' => 'QRIS (Semua E-Wallet & Mobile Banking)',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Scan QR dari DANA, OVO, GoPay, LinkAja, BCA/BRI/Mandiri Mobile.',
                'midtrans_channel' => 'other_qris',
                'is_online' => true,
            ],
            'gopay' => [
                'code' => 'gopay',
                'label' => 'GoPay',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Bayar instan melalui aplikasi Gojek / GoPay.',
                'midtrans_channel' => 'gopay',
                'is_online' => true,
            ],
            'shopeepay' => [
                'code' => 'shopeepay',
                'label' => 'ShopeePay',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Bayar langsung dari saldo ShopeePay.',
                'midtrans_channel' => 'shopeepay',
                'is_online' => true,
            ],
            'bca_va' => [
                'code' => 'bca_va',
                'label' => 'BCA Virtual Account',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via m-BCA, KlikBCA, atau ATM BCA.',
                'midtrans_channel' => 'bca_va',
                'is_online' => true,
            ],
            'bni_va' => [
                'code' => 'bni_va',
                'label' => 'BNI Virtual Account',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via BNI Mobile Banking atau ATM BNI.',
                'midtrans_channel' => 'bni_va',
                'is_online' => true,
            ],
            'bri_va' => [
                'code' => 'bri_va',
                'label' => 'BRI Virtual Account (BRIVA)',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via BRImo atau ATM BRI.',
                'midtrans_channel' => 'bri_va',
                'is_online' => true,
            ],
            'echannel' => [
                'code' => 'echannel',
                'label' => 'Mandiri Bill / Virtual Account',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via Livin by Mandiri.',
                'midtrans_channel' => 'echannel',
                'is_online' => true,
            ],
            'permata_va' => [
                'code' => 'permata_va',
                'label' => 'Permata Virtual Account',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via PermataMobile X atau transfer antarbank.',
                'midtrans_channel' => 'permata_va',
                'is_online' => true,
            ],
            'cod' => [
                'code' => 'cod',
                'label' => 'Bayar di Tempat (COD / Tunai)',
                'group' => 'Bayar Langsung',
                'description' => 'Bayar tunai langsung ke kurir saat barang tiba atau di kasir toko.',
                'midtrans_channel' => null,
                'is_online' => false,
            ],
        ];
    }

    public static function paymentMethodLabel(?string $code): string
    {
        if (! $code) {
            return 'Belum dipilih';
        }

        $methods = self::paymentMethods();
        if (isset($methods[$code])) {
            return $methods[$code]['label'];
        }

        return match ($code) {
            'bank_transfer' => 'Transfer Virtual Account',
            'other_qris' => 'QRIS',
            default => strtoupper(str_replace('_', ' ', $code)),
        };
    }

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

        if (! ini_get('curl.cainfo')) {
            $caCertPath = base_path('vendor/midtrans/midtrans-php/data/cacert.pem');
            if (is_file($caCertPath)) {
                Config::$curlOptions = [
                    CURLOPT_HTTPHEADER => ['Accept: application/json'],
                    CURLOPT_CAINFO => $caCertPath,
                ];
            }
        }
    }

    public function createSnapToken(Order $order, ?string $selectedMethod = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $methodCode = $selectedMethod ?? $order->payment_method;
        $methods = self::paymentMethods();

        if ($methodCode === 'cod') {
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

        $enabledPayments = [
            'other_qris',
            'gopay',
            'shopeepay',
            'bca_va',
            'bni_va',
            'bri_va',
            'echannel',
            'permata_va',
        ];

        if ($methodCode && isset($methods[$methodCode]) && $methods[$methodCode]['midtrans_channel']) {
            $enabledPayments = [$methods[$methodCode]['midtrans_channel']];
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
            'enabled_payments' => $enabledPayments,
            'callbacks' => [
                'finish' => route('orders.show', $order->order_number),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap error: '.$e->getMessage(), [
                'order_number' => $order->order_number,
                'payment_method' => $methodCode,
            ]);

            return null;
        }
    }

    /**
     * Membuat invoice di Midtrans Invoicing API (opsional, aktif jika MIDTRANS_INVOICING_ENABLED=true
     * dan akun merchant sudah mendapatkan akses Invoicing API dari Midtrans).
     *
     * @return array{ok: bool, invoice_id?: string, invoice_url?: string, pdf_url?: string, message?: string}
     */
    public function createMidtransInvoice(Order $order): array
    {
        if (! config('midtrans.invoicing_enabled') || ! $this->isConfigured() || $order->payment_method === 'cod') {
            return ['ok' => false, 'message' => 'Midtrans Invoicing API tidak aktif.'];
        }

        $order->loadMissing('items');
        $invoiceNumber = $order->displayInvoiceNumber();

        $itemDetails = [];
        foreach ($order->items as $item) {
            $itemDetails[] = [
                'item_id' => (string) ($item->product_id ?? $item->id),
                'description' => mb_substr($item->product_name.' ('.$item->unit.')', 0, 100),
                'quantity' => (int) $item->quantity,
                'price' => (int) $item->unit_price,
            ];
        }

        if ($order->delivery_fee > 0) {
            $itemDetails[] = [
                'item_id' => 'DELIVERY-FEE',
                'description' => 'Ongkos Kirim Kurir TaniKita',
                'quantity' => 1,
                'price' => (int) $order->delivery_fee,
            ];
        }

        $payload = [
            'order_id' => $invoiceNumber,
            'invoice_number' => $invoiceNumber,
            'invoice_date' => now()->format('Y-m-d H:i:s O'),
            'due_date' => now()->addDay()->format('Y-m-d H:i:s O'),
            'invoice_title' => 'NOTA PEMBELIAN TANIKITA',
            'invoice_paid_title' => 'NOTA LUNAS TANIKITA',
            'customer_details' => [
                'id' => (string) ($order->user_id ?? $order->id),
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ],
            'payment_type' => 'payment_link',
            'reference' => $order->order_number,
            'item_details' => $itemDetails,
            'notes' => $order->notes ?: 'Terima kasih telah berbelanja di TaniKita.',
        ];

        try {
            $options = [];
            if (! ini_get('curl.cainfo')) {
                $caCertPath = base_path('vendor/midtrans/midtrans-php/data/cacert.pem');
                if (is_file($caCertPath)) {
                    $options['verify'] = $caCertPath;
                }
            }

            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->withOptions($options)
                ->acceptJson()
                ->timeout(10)
                ->post(rtrim((string) config('midtrans.api_url'), '/').'/v1/invoices', $payload);

            if ($response->successful()) {
                $data = $response->json();
                $order->update([
                    'midtrans_invoice_id' => $data['id'] ?? null,
                    'midtrans_invoice_url' => $data['payment_link_url'] ?? null,
                    'midtrans_invoice_pdf_url' => $data['pdf_url'] ?? null,
                ]);

                return [
                    'ok' => true,
                    'invoice_id' => $data['id'] ?? '',
                    'invoice_url' => $data['payment_link_url'] ?? '',
                    'pdf_url' => $data['pdf_url'] ?? '',
                ];
            }

            Log::info('Midtrans Invoicing API tidak berhasil', [
                'order_number' => $order->order_number,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['ok' => false, 'message' => 'HTTP '.$response->status()];
        } catch (\Throwable $e) {
            Log::warning('Midtrans Invoicing API error: '.$e->getMessage(), [
                'order_number' => $order->order_number,
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Sinkronisasi status transaksi langsung dari Midtrans API (server-to-server).
     * Berguna saat callback Snap selesai di browser maupun untuk tombol cek status manual / admin.
     *
     * @return array{ok: bool, message: string, order: Order}
     */
    public function syncTransactionStatus(Order $order): array
    {
        if ($order->payment_method === 'cod') {
            return [
                'ok' => true,
                'message' => 'Pesanan ini menggunakan metode Bayar di Tempat (COD).',
                'order' => $order,
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Midtrans belum dikonfigurasi.',
                'order' => $order,
            ];
        }

        $this->configure();

        try {
            $response = Transaction::status($order->order_number);
            $payload = json_decode(json_encode($response), true);

            if (! is_array($payload) || empty($payload['transaction_status'])) {
                return [
                    'ok' => false,
                    'message' => 'Status transaksi belum tersedia di Midtrans.',
                    'order' => $order,
                ];
            }

            $updated = $this->applyTransactionStatus($order, $payload);

            return [
                'ok' => true,
                'message' => "Status pembayaran diperbarui: {$updated->paymentStatusLabel()}.",
                'order' => $updated,
            ];
        } catch (\Throwable $e) {
            Log::warning('Midtrans sync status gagal: '.$e->getMessage(), [
                'order_number' => $order->order_number,
            ]);

            return [
                'ok' => false,
                'message' => 'Transaksi belum ditemukan atau belum dibayar di Midtrans.',
                'order' => $order,
            ];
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
            if ($paymentType === 'bank_transfer' && ! empty($payload['va_numbers'][0]['bank'])) {
                $paymentType = strtolower((string) $payload['va_numbers'][0]['bank']).'_va';
            } elseif ($paymentType === 'bank_transfer' && ! empty($payload['permata_va_number'])) {
                $paymentType = 'permata_va';
            } elseif ($locked->payment_method && $paymentType === 'bank_transfer') {
                $paymentType = $locked->payment_method;
            }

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
