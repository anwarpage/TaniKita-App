<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class B2bProfile extends Model
{
    protected $fillable = [
        'user_id',
        'preferred_store_id',
        'company_name',
        'business_type',
        'pic_name',
        'pic_phone',
        'tax_id',
        'business_address',
        'estimated_monthly_spend',
        'status',
        'rejection_reason',
        'discount_percent',
        'payment_term_days',
        'credit_limit',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_monthly_spend' => 'integer',
            'discount_percent' => 'integer',
            'payment_term_days' => 'integer',
            'credit_limit' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferredStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'preferred_store_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'b2b_profile_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function usedCredit(): int
    {
        return (int) $this->orders()
            ->where('order_channel', 'b2b')
            ->where('payment_term_days', '>', 0)
            ->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')
            ->sum('total_amount');
    }

    public function availableCredit(): int
    {
        return max(0, $this->credit_limit - $this->usedCredit());
    }

    public function businessTypeLabel(): string
    {
        return match ($this->business_type) {
            'cafe' => 'Kafe / Coffee Shop',
            'restaurant' => 'Restoran / Rumah Makan',
            'catering' => 'Katering',
            'warung' => 'Warung / Toko Kelontong',
            'hotel' => 'Hotel / Penginapan',
            'reseller' => 'Reseller / Agen Pangan',
            default => ucfirst($this->business_type),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Mitra Aktif',
            'pending' => 'Menunggu Verifikasi',
            'rejected' => 'Ditolak',
            'suspended' => 'Ditangguhkan',
            default => ucfirst($this->status),
        };
    }

    public function paymentTermLabel(): string
    {
        if ($this->payment_term_days <= 0) {
            return 'Prepaid (Bayar di Muka)';
        }

        return "Tempo NET {$this->payment_term_days} Hari";
    }
}
