<?php

namespace App\Models;

use App\Services\MidtransService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'subscription_code',
        'user_id',
        'store_id',
        'plan_name',
        'plan_slug',
        'billing_cycle',
        'price_per_week',
        'price_per_month',
        'delivery_day',
        'delivery_slot',
        'deliveries_per_month',
        'deliveries_remaining',
        'next_delivery_date',
        'current_period_start',
        'current_period_end',
        'customer_name',
        'customer_phone',
        'shipping_address',
        'status',
        'payment_status',
        'payment_method',
        'snap_token',
        'midtrans_transaction_id',
        'midtrans_response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'price_per_week' => 'integer',
            'price_per_month' => 'integer',
            'deliveries_per_month' => 'integer',
            'deliveries_remaining' => 'integer',
            'next_delivery_date' => 'date',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'midtrans_response' => 'array',
            'paid_at' => 'datetime',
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

    public function deliveries(): HasMany
    {
        return $this->hasMany(TaniBoxDelivery::class)->orderBy('sequence_number');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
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

    public function monthlyPrice(): int
    {
        return $this->price_per_month > 0 ? $this->price_per_month : ($this->price_per_week * 4);
    }

    public function paymentMethodLabel(): string
    {
        return MidtransService::paymentMethodLabel($this->payment_method);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'awaiting_payment', 'pending' => 'Menunggu Pembayaran',
            'active' => 'Aktif',
            'paused' => 'Dijeda',
            'expired' => 'Periode Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'unpaid' => 'Belum Dibayar',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            default => ucfirst($this->payment_status),
        };
    }
}
