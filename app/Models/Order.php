<?php

namespace App\Models;

use App\Services\MidtransService;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'invoice_number',
        'po_number',
        'user_id',
        'b2b_profile_id',
        'store_id',
        'order_channel',
        'customer_name',
        'customer_email',
        'customer_phone',
        'fulfillment_type',
        'delivery_service',
        'courier_provider',
        'courier_service_name',
        'estimated_eta_minutes',
        'dispatched_at',
        'delivered_at',
        'actual_delivery_minutes',
        'ml_pricing_snapshot',
        'delivery_zone_id',
        'delivery_slot',
        'delivery_date',
        'pickup_code',
        'shipping_address',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_distance_km',
        'notes',
        'subtotal',
        'discount_amount',
        'voucher_id',
        'voucher_code',
        'voucher_discount',
        'delivery_fee',
        'total_amount',
        'payment_status',
        'order_status',
        'payment_method',
        'payment_term_days',
        'payment_due_at',
        'snap_token',
        'midtrans_transaction_id',
        'midtrans_invoice_id',
        'midtrans_invoice_url',
        'midtrans_invoice_pdf_url',
        'midtrans_response',
        'paid_at',
        'invoice_issued_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'voucher_discount' => 'integer',
            'delivery_fee' => 'integer',
            'total_amount' => 'integer',
            'estimated_eta_minutes' => 'integer',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'actual_delivery_minutes' => 'integer',
            'delivery_latitude' => 'float',
            'delivery_longitude' => 'float',
            'delivery_distance_km' => 'float',
            'ml_pricing_snapshot' => 'array',
            'payment_term_days' => 'integer',
            'delivery_date' => 'date',
            'payment_due_at' => 'datetime',
            'midtrans_response' => 'array',
            'paid_at' => 'datetime',
            'invoice_issued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(StoreDeliveryZone::class, 'delivery_zone_id');
    }

    public function b2bProfile(): BelongsTo
    {
        return $this->belongsTo(B2bProfile::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function courierLabel(): string
    {
        if ($this->isPickup()) {
            return 'Ambil di Gerai (Click & Collect)';
        }

        if ($this->courier_service_name) {
            return $this->courier_service_name;
        }

        return match ($this->courier_provider) {
            'gosend' => 'GoSend',
            'grabexpress' => 'GrabExpress',
            'paxel' => 'Paxel Cold-Chain',
            'lalamove' => 'Lalamove',
            default => 'TaniExpress',
        };
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if ($user->isStaff()) {
            $scopedStoreId = $user->scopedStoreId();

            return $scopedStoreId === null || $this->store_id === $scopedStoreId;
        }

        return $this->user_id === $user->id;
    }

    public function isB2b(): bool
    {
        return $this->order_channel === 'b2b';
    }

    public function isPickup(): bool
    {
        return $this->fulfillment_type === 'pickup';
    }

    /**
     * Records actual dispatch/delivery timestamps and verified elapsed minutes for ML ground truth.
     * Ignores implausible sub-10m or >180m intervals (e.g. accidental double-click transitions).
     *
     * @return array<string, mixed>
     */
    public function deliveryMilestoneAttributes(string $nextOrderStatus): array
    {
        if ($this->fulfillment_type !== 'delivery') {
            return [];
        }

        $now = now();

        if ($nextOrderStatus === 'out_for_delivery' && ! $this->dispatched_at) {
            return ['dispatched_at' => $now];
        }

        if ($nextOrderStatus === 'completed' && ! $this->delivered_at) {
            $attrs = ['delivered_at' => $now];

            if ($this->dispatched_at !== null && $this->actual_delivery_minutes === null) {
                $startTime = ($this->paid_at !== null && $this->paid_at->lt($this->dispatched_at))
                    ? $this->paid_at
                    : $this->dispatched_at;
                $elapsed = (int) round($startTime->diffInMinutes($now));
                if ($elapsed >= 10 && $elapsed <= 180) {
                    $attrs['actual_delivery_minutes'] = $elapsed;
                }
            }

            return $attrs;
        }

        return [];
    }

    /**
     * Computes live online prediction-vs-actual ETA accuracy across completed local deliveries.
     *
     * @return array{completed_samples: int, online_mae_min: ?float, within_10m_rate: ?float}
     */
    public static function localEtaTelemetry(): array
    {
        $rows = self::query()
            ->where('fulfillment_type', 'delivery')
            ->where('order_status', 'completed')
            ->whereNotNull('actual_delivery_minutes')
            ->whereNotNull('estimated_eta_minutes')
            ->get(['estimated_eta_minutes', 'actual_delivery_minutes']);

        $count = $rows->count();
        if ($count === 0) {
            return [
                'completed_samples' => 0,
                'online_mae_min' => null,
                'within_10m_rate' => null,
            ];
        }

        $totalAbsError = 0;
        $within10 = 0;
        foreach ($rows as $row) {
            $err = abs((int) $row->actual_delivery_minutes - (int) $row->estimated_eta_minutes);
            $totalAbsError += $err;
            if ($err <= 10) {
                $within10++;
            }
        }

        return [
            'completed_samples' => $count,
            'online_mae_min' => round($totalAbsError / $count, 2),
            'within_10m_rate' => round(($within10 / $count) * 100, 1),
        ];
    }

    public function isNetTerm(): bool
    {
        return $this->payment_term_days > 0;
    }

    public function isOverdueInvoice(): bool
    {
        return $this->isNetTerm()
            && $this->payment_status === 'unpaid'
            && $this->order_status !== 'cancelled'
            && $this->payment_due_at !== null
            && $this->payment_due_at->isPast();
    }

    /**
     * Determine the single deterministic next operational action for fulfillment staff.
     *
     * @return array{label: string, order_status: string, payment_status: ?string, tone: string}|null
     */
    public function nextOperationalAction(): ?array
    {
        if (in_array($this->order_status, ['completed', 'cancelled'], true)) {
            return null;
        }

        $isCod = $this->payment_method === 'cod';
        $isNet = $this->isNetTerm();
        $canProcess = $this->payment_status === 'paid' || $isCod || $isNet;

        if ($this->order_status === 'pending') {
            if ($canProcess) {
                return [
                    'label' => 'Konfirmasi Pesanan',
                    'order_status' => 'confirmed',
                    'payment_status' => null,
                    'tone' => 'primary',
                ];
            }

            return null;
        }

        if ($this->order_status === 'confirmed') {
            return [
                'label' => 'Mulai Siapkan',
                'order_status' => 'preparing',
                'payment_status' => null,
                'tone' => 'primary',
            ];
        }

        if ($this->order_status === 'preparing') {
            if ($this->isPickup()) {
                return [
                    'label' => 'Siap Diambil',
                    'order_status' => 'ready_for_pickup',
                    'payment_status' => null,
                    'tone' => 'primary',
                ];
            }

            return [
                'label' => 'Kirim Kurir',
                'order_status' => 'out_for_delivery',
                'payment_status' => null,
                'tone' => 'primary',
            ];
        }

        if (in_array($this->order_status, ['ready_for_pickup', 'out_for_delivery'], true)) {
            if ($isCod && $this->payment_status !== 'paid') {
                return [
                    'label' => 'Lunasi COD & Selesai',
                    'order_status' => 'completed',
                    'payment_status' => 'paid',
                    'tone' => 'primary',
                ];
            }

            if ($this->payment_status === 'paid' || $isNet) {
                return [
                    'label' => 'Tandai Selesai',
                    'order_status' => 'completed',
                    'payment_status' => null,
                    'tone' => 'primary',
                ];
            }
        }

        return null;
    }

    /**
     * Gross product total before catalog/B2B item discounts so vertical invoice math holds:
     * grossSubtotal() - discount_amount - voucher_discount + delivery_fee === total_amount.
     */
    public function grossSubtotal(): int
    {
        return (int) $this->subtotal + max(0, (int) $this->discount_amount);
    }

    public function restoreStock(?int $actorId = null): void
    {
        $this->loadMissing('items');
        $stockService = app(StockService::class);

        foreach ($this->items->sortBy('product_id') as $item) {
            if (! $item->product_id) {
                continue;
            }

            $stockRow = StoreProductStock::query()
                ->where('store_id', $this->store_id)
                ->where('product_id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if ($stockRow) {
                $stockService->recordDelta(
                    $stockRow,
                    $item->quantity,
                    'cancel_restore',
                    $actorId,
                    $this->order_number,
                    'Pengembalian stok otomatis dari pembatalan pesanan'
                );
            }
        }
    }

    public function displayInvoiceNumber(): string
    {
        if ($this->invoice_number) {
            return $this->invoice_number;
        }

        return 'INV-'.preg_replace('/^TK-/', '', (string) $this->order_number);
    }

    public function paymentMethodLabel(): string
    {
        if ($this->payment_method === 'b2b_invoice') {
            return "Faktur Tempo NET {$this->payment_term_days} Hari";
        }

        return MidtransService::paymentMethodLabel($this->payment_method);
    }

    public function deliveryServiceLabel(): string
    {
        return match ($this->delivery_service) {
            'instant' => 'Instan (60–90 mnt)',
            'scheduled' => 'Terjadwal (Same-Day / Besok)',
            'pickup' => 'Ambil di Gerai (Pick Up)',
            'b2b_morning' => 'Kirim Subuh B2B',
            default => ucfirst((string) $this->delivery_service),
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'unpaid' => $this->isNetTerm() ? 'Faktur Berjalan' : 'Menunggu Pembayaran',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            'refunded' => 'Dikembalikan',
            default => ucfirst($this->payment_status),
        };
    }

    public function orderStatusLabel(): string
    {
        return match ($this->order_status) {
            'pending' => 'Menunggu Bayar',
            'confirmed' => 'Dikonfirmasi',
            'preparing' => 'Sedang Disiapkan',
            'ready_for_pickup' => 'Siap Diambil di Gerai',
            'out_for_delivery' => 'Sedang Diantar Kurir',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->order_status),
        };
    }
}
