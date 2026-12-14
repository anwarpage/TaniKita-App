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
        'delivery_zone_id',
        'delivery_slot',
        'delivery_date',
        'pickup_code',
        'shipping_address',
        'notes',
        'subtotal',
        'discount_amount',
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
            'delivery_fee' => 'integer',
            'total_amount' => 'integer',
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->is_active && ($user->isStaff() || $this->user_id === $user->id);
    }

    public function isB2b(): bool
    {
        return $this->order_channel === 'b2b';
    }

    public function isPickup(): bool
    {
        return $this->fulfillment_type === 'pickup';
    }

    public function isNetTerm(): bool
    {
        return $this->payment_term_days > 0;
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
