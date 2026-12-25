<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'max_discount',
        'min_subtotal',
        'courier_restriction',
        'usage_limit',
        'used_count',
        'per_user_limit',
        'starts_at',
        'ends_at',
        'is_active',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_subtotal' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function scopeActivePublic(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where('is_public', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('min_subtotal');
    }

    public function benefitLabel(): string
    {
        return match ($this->type) {
            'percent' => "Diskon {$this->value}%".($this->max_discount ? ' maks. Rp '.number_format($this->max_discount, 0, ',', '.') : ''),
            'shipping' => 'Gratis Ongkir s/d Rp '.number_format($this->value, 0, ',', '.'),
            default => 'Potongan Rp '.number_format($this->value, 0, ',', '.'),
        };
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'percent' => 'Diskon %',
            'shipping' => 'Ongkir',
            default => 'Potongan Rp',
        };
    }
}
