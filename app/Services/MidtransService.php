<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Subscription;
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
     * @return array<string, array{code: string, label: string, short_label: string, group: string, description: string, logo: ?string, tag: string, tag_class: string, midtrans_channel: ?string, is_online: bool}>
     */
    public static function paymentMethods(): array
    {
        return [
            'qris' => [
                'code' => 'qris',
                'label' => 'QRIS (Semua E-Wallet & Mobile Banking)',
                'short_label' => 'QRIS',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Scan QR dari DANA, OVO, GoPay, LinkAja, BCA/BRI/Mandiri Mobile.',
                'logo' => 'images/payments/qris.svg',
                'tag' => 'Populer',
                'tag_class' => 'bg-emerald-100 text-emerald-800',
                'midtrans_channel' => 'other_qris',
                'is_online' => true,
            ],
            'gopay' => [
                'code' => 'gopay',
                'label' => 'GoPay',
                'short_label' => 'GoPay',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Bayar instan melalui aplikasi Gojek / GoPay.',
                'logo' => 'images/payments/gopay.svg',
                'tag' => 'Instan',
                'tag_class' => 'bg-sky-100 text-sky-800',
                'midtrans_channel' => 'gopay',
                'is_online' => true,
            ],
            'shopeepay' => [
                'code' => 'shopeepay',
                'label' => 'ShopeePay',
                'short_label' => 'ShopeePay',
                'group' => 'E-Wallet & QRIS',
                'description' => 'Bayar langsung dari saldo ShopeePay.',
                'logo' => 'images/payments/shopeepay.svg',
                'tag' => 'Instan',
                'tag_class' => 'bg-orange-100 text-orange-800',
                'midtrans_channel' => 'shopeepay',
                'is_online' => true,
            ],
            'bca_va' => [
                'code' => 'bca_va',
                'label' => 'BCA Virtual Account',
                'short_label' => 'BCA VA',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via m-BCA, KlikBCA, atau ATM BCA.',
                'logo' => 'images/payments/bca.svg',
                'tag' => 'Otomatis',
                'tag_class' => 'bg-slate-100 text-slate-700',
                'midtrans_channel' => 'bca_va',
                'is_online' => true,
            ],
            'bni_va' => [
                'code' => 'bni_va',
                'label' => 'BNI Virtual Account',
                'short_label' => 'BNI VA',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via BNI Mobile Banking atau ATM BNI.',
                'logo' => 'images/payments/bni.svg',
                'tag' => 'Otomatis',
                'tag_class' => 'bg-slate-100 text-slate-700',
                'midtrans_channel' => 'bni_va',
                'is_online' => true,
            ],
            'bri_va' => [
                'code' => 'bri_va',
                'label' => 'BRI Virtual Account (BRIVA)',
                'short_label' => 'BRI VA',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via BRImo atau ATM BRI.',
                'logo' => 'images/payments/bri.svg',
                'tag' => 'Otomatis',
                'tag_class' => 'bg-slate-100 text-slate-700',
                'midtrans_channel' => 'bri_va',
                'is_online' => true,
            ],
            'echannel' => [
                'code' => 'echannel',
                'label' => 'Mandiri Bill / Virtual Account',
                'short_label' => 'Mandiri VA',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via Livin by Mandiri.',
                'logo' => 'images/payments/mandiri.svg',
                'tag' => 'Otomatis',
                'tag_class' => 'bg-slate-100 text-slate-700',
                'midtrans_channel' => 'echannel',
                'is_online' => true,
            ],
            'permata_va' => [
                'code' => 'permata_va',
                'label' => 'Permata Virtual Account',
                'short_label' => 'Permata VA',
                'group' => 'Transfer Virtual Account',
                'description' => 'Verifikasi otomatis via PermataMobile X atau transfer antarbank.',
                'logo' => 'images/payments/permata.svg',
                'tag' => 'Otomatis',
                'tag_class' => 'bg-slate-100 text-slate-700',
                'midtrans_channel' => 'permata_va',
                'is_online' => true,
            ],
            'cod' => [
                'code' => 'cod',
                'label' => 'Bayar di Tempat (COD / Tunai)',
                'short_label' => 'COD / Tunai',
                'group' => 'Bayar Langsung',
                'description' => 'Bayar tunai langsung ke kurir saat barang tiba atau di kasir gerai (maks. Rp 500.000).',
                'logo' => null,
                'tag' => 'Maks Rp 500rb',
                'tag_class' => 'bg-amber-100 text-amber-900',
                'midtrans_channel' => null,
                'is_online' => false,
            ],
        ];
    }

    /**
     * Hanya kanal pembayaran online (untuk TaniBox Prepaid & B2B Prepaid).
     *
     * @return array<string, array{code: string, label: string, short_label: string, group: string, description: string, logo: ?string, tag: string, tag_class: string, midtrans_channel: ?string, is_online: bool}>
     */
    public static function onlinePaymentMethods(): array
    {
        return array_filter(self::paymentMethods(), static fn (array $m): bool => $m['is_online']);
    }

    public static function paymentMethodLabel(?string $code): string
    {
        if (! $code) {
            return 'Belum dipilih';
        }

        if ($code === 'b2b_invoice') {
            return 'Faktur Tempo B2B (NET)';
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

    /**
     * Builds the Snap API transaction payload with balanced item_details (including voucher discount).
     *
     * @return array<string, mixed>
     */
    public function buildSnapPayload(Order $order, ?string $selectedMethod = null): array
    {
        $methodCode = $selectedMethod ?? $order->payment_method;
        $methods = self::paymentMethods();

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

        if ($order->voucher_discount > 0) {
            $itemDetails[] = [
                'id' => 'VOUCHER-'.mb_substr((string) ($order->voucher_code ?: 'DISC'), 0, 20),
                'price' => -(int) $order->voucher_discount,
                'quantity' => 1,
                'name' => mb_substr('Diskon Voucher '.($order->voucher_code ?: ''), 0, 50),
            ];
        }

        $itemsSum = array_reduce(
            $itemDetails,
            static fn (int $carry, array $row): int => $carry + ((int) $row['price'] * (int) $row['quantity']),
            0
        );
        $grossAmount = (int) $order->total_amount;
        if ($itemsSum !== $grossAmount) {
            $itemDetails[] = [
                'id' => 'ROUNDING-ADJ',
                'price' => $grossAmount - $itemsSum,
                'quantity' => 1,
                'name' => 'Penyesuaian Total Pembayaran',
            ];
        }

        $enabledPayments = array_values(array_filter(array_column(self::onlinePaymentMethods(), 'midtrans_channel')));

        if ($methodCode && isset($methods[$methodCode]) && $methods[$methodCode]['midtrans_channel']) {
            $enabledPayments = [$methods[$methodCode]['midtrans_channel']];
        }

        return [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => $grossAmount,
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
    }

    public function createSnapToken(Order $order, ?string $selectedMethod = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $methodCode = $selectedMethod ?? $order->payment_method;
        if ($methodCode === 'cod' || $methodCode === 'b2b_invoice') {
            return null;
        }

        $this->configure();
        $params = $this->buildSnapPayload($order, $methodCode);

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

    public function createSubscriptionSnapToken(Subscription $subscription, ?string $selectedMethod = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $methodCode = $selectedMethod ?? $subscription->payment_method;
        $methods = self::onlinePaymentMethods();

        $this->configure();

        $enabledPayments = array_values(array_filter(array_column($methods, 'midtrans_channel')));
        if ($methodCode && isset($methods[$methodCode]) && $methods[$methodCode]['midtrans_channel']) {
            $enabledPayments = [$methods[$methodCode]['midtrans_channel']];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $subscription->subscription_code,
                'gross_amount' => $subscription->monthlyPrice(),
            ],
            'customer_details' => [
                'first_name' => $subscription->customer_name,
                'email' => $subscription->user?->email ?? 'cs@tanikita.id',
                'phone' => $subscription->customer_phone,
            ],
            'item_details' => [[
                'id' => 'TANIBOX-'.strtoupper($subscription->plan_slug),
                'price' => $subscription->monthlyPrice(),
                'quantity' => 1,
                'name' => mb_substr($subscription->plan_name.' (Bulanan 4x Kirim)', 0, 50),
            ]],
            'enabled_payments' => $enabledPayments,
            'callbacks' => [
                'finish' => route('tanibox.payment', $subscription->subscription_code),
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            Log::error('Midtrans TaniBox Snap error: '.$e->getMessage(), [
                'subscription_code' => $subscription->subscription_code,
                'payment_method' => $methodCode,
            ]);

            return null;
        }
    }

    /**
     * Membuat invoice di Midtrans Invoicing API (opsional, aktif jika MIDTRANS_INVOICING_ENABLED=true).
     *
     * @return array{ok: bool, invoice_id?: string, invoice_url?: string, pdf_url?: string, message?: string}
     */
    public function createMidtransInvoice(Order $order): array
    {
        if (! config('midtrans.invoicing_enabled') || ! $this->isConfigured() || in_array($order->payment_method, ['cod', 'b2b_invoice'], true)) {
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

        if ($order->voucher_discount > 0) {
            $itemDetails[] = [
                'item_id' => 'VOUCHER-'.mb_substr((string) ($order->voucher_code ?: 'DISC'), 0, 20),
                'description' => mb_substr('Diskon Voucher '.($order->voucher_code ?: ''), 0, 100),
                'quantity' => 1,
                'price' => -(int) $order->voucher_discount,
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

        if ($order->payment_method === 'b2b_invoice') {
            return [
                'ok' => true,
                'message' => "Pesanan ini menggunakan Faktur Tempo NET {$order->payment_term_days} Hari.",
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

    /**
     * @return array{ok: bool, message: string, subscription: Subscription}
     */
    public function syncSubscriptionStatus(Subscription $subscription, TaniBoxService $taniBoxService): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Midtrans belum dikonfigurasi.',
                'subscription' => $subscription,
            ];
        }

        $this->configure();

        try {
            $response = Transaction::status($subscription->subscription_code);
            $payload = json_decode(json_encode($response), true);

            if (! is_array($payload) || empty($payload['transaction_status'])) {
                return [
                    'ok' => false,
                    'message' => 'Status pembayaran TaniBox belum tersedia di Midtrans.',
                    'subscription' => $subscription,
                ];
            }

            $updated = $taniBoxService->applyPaymentPayload($subscription, $payload);

            return [
                'ok' => true,
                'message' => "Status TaniBox diperbarui: {$updated->statusLabel()} ({$updated->paymentStatusLabel()}).",
                'subscription' => $updated,
            ];
        } catch (\Throwable $e) {
            Log::warning('Midtrans sync TaniBox gagal: '.$e->getMessage(), [
                'subscription_code' => $subscription->subscription_code,
            ]);

            return [
                'ok' => false,
                'message' => 'Transaksi TaniBox belum ditemukan atau belum dibayar di Midtrans.',
                'subscription' => $subscription,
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
        return DB::transaction(function () use ($order, $payload): Order {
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

            if ($locked->payment_status === 'paid' && $transactionStatus !== 'refund') {
                return $locked;
            }

            $wasCancelled = $locked->order_status === 'cancelled';

            if ($wasCancelled && in_array($transactionStatus, ['settlement', 'capture'], true)) {
                Log::critical('Midtrans late settlement untuk pesanan yang sudah dibatalkan (perlu tindak lanjut refund)', [
                    'order_number' => $locked->order_number,
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'transaction_status' => $transactionStatus,
                ]);

                $locked->update([
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                    'midtrans_response' => $payload,
                ]);

                return $locked;
            }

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
                app(VoucherService::class)->releaseForOrder($locked);
            }

            return $locked;
        });
    }

    public function cancelTransaction(Order|string $target): bool
    {
        if ($target instanceof Order && in_array($target->payment_method, ['cod', 'b2b_invoice'], true)) {
            return false;
        }

        if (! $this->isConfigured()) {
            return false;
        }

        $orderId = $target instanceof Order ? $target->order_number : $target;
        $this->configure();

        try {
            Transaction::cancel($orderId);

            return true;
        } catch (\Throwable $e) {
            Log::info('Midtrans cancel dilewati (transaksi mungkin belum dibuat di Midtrans): '.$e->getMessage(), [
                'order_number' => $orderId,
            ]);

            return false;
        }
    }
}
