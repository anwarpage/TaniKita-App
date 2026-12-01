<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'label',
        'unit_type',
        'unit_value',
        'price',
        'flash_sale_price',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'unit_value' => 'float',
            'price' => 'integer',
            'flash_sale_price' => 'integer',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getEffectivePriceAttribute(): int
    {
        $isFlash = $this->relationLoaded('product')
            ? (bool) $this->product?->is_flash_sale
            : true;

        if ($isFlash && $this->flash_sale_price && $this->flash_sale_price < $this->price) {
            return $this->flash_sale_price;
        }

        return $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->flash_sale_price || $this->flash_sale_price >= $this->price) {
            return 0;
        }

        return (int) round((($this->price - $this->flash_sale_price) / $this->price) * 100);
    }

    public function formatTotalMeasurement(int $quantity): string
    {
        $qty = max(1, $quantity);
        $total = $this->unit_value * $qty;

        if ($this->unit_type === 'gram') {
            if ($total >= 1000) {
                $kg = $total / 1000;
                $formatted = fmod($kg, 1.0) === 0.0 ? (string) (int) $kg : rtrim(rtrim(number_format($kg, 2, ',', '.'), '0'), ',');

                return "{$formatted} kg";
            }

            return (int) round($total).' gr';
        }

        if ($this->unit_type === 'ml') {
            if ($total >= 1000) {
                $liter = $total / 1000;
                $formatted = fmod($liter, 1.0) === 0.0 ? (string) (int) $liter : rtrim(rtrim(number_format($liter, 2, ',', '.'), '0'), ',');

                return "{$formatted} L";
            }

            return (int) round($total).' ml';
        }

        $num = fmod($total, 1.0) === 0.0 ? (string) (int) $total : rtrim(rtrim(number_format($total, 2, ',', '.'), '0'), ',');

        $suffix = match ($this->unit_type) {
            'kg' => 'kg',
            'liter' => 'L',
            'ikat' => 'ikat',
            'butir' => 'butir',
            'buah' => 'buah',
            'sisir' => 'sisir',
            'papan' => 'papan',
            'pcs' => 'pcs',
            'box' => 'box',
            'pouch' => 'pouch',
            'botol' => 'botol',
            'tray' => 'tray',
            default => 'pack',
        };

        return "{$num} {$suffix}";
    }
}
