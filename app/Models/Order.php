<?php

namespace App\Models;

use App\Services\MidtransService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'invoice_number',
        'user_id',
        'store_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'fulfillment_type',
        'delivery_slot',
        'shipping_address',
        'notes',
        'subtotal',
        'discount_amount',
        'delivery_fee',
        'total_amount',
        'payment_status',
        'order_status',
        'payment_method',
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $this->user_id === $user->id);
    }

    public function restoreStock(): void
    {
        $this->loadMissing('items');

        foreach ($this->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $stockRow = StoreProductStock::query()
                ->where('store_id', $this->store_id)
                ->where('product_id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if ($stockRow) {
                $stockRow->update([
                    'stock' => $stockRow->stock + $item->quantity,
                    'is_available' => true,
                ]);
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
        return MidtransService::paymentMethodLabel($this->payment_method);
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'unpaid' => 'Menunggu Pembayaran',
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
            'ready_for_pickup' => 'Siap Diambil di Toko',
            'out_for_delivery' => 'Sedang Diantar Kurir',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->order_status),
        };
    }
}
