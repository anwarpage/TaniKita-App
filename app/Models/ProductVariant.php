<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    public const UNIT_TYPES = [
        'gram',
        'kg',
        'ml',
        'liter',
        'ikat',
        'butir',
        'buah',
        'sisir',
        'papan',
        'pcs',
        'box',
        'pouch',
        'botol',
        'tray',
        'pack',
    ];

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

    public static function formatLabel(float $value, string $unitType): string
    {
        return self::formatNumericValue($value).' '.self::unitSuffix($unitType);
    }

    public function formatTotalMeasurement(int $quantity): string
    {
        $qty = max(1, $quantity);
        $total = $this->unit_value * $qty;

        if ($this->unit_type === 'gram') {
            if ($total >= 1000) {
                return self::formatNumericValue($total / 1000).' kg';
            }

            return (int) round($total).' gr';
        }

        if ($this->unit_type === 'ml') {
            if ($total >= 1000) {
                return self::formatNumericValue($total / 1000).' L';
            }

            return (int) round($total).' ml';
        }

        return self::formatNumericValue($total).' '.self::unitSuffix($this->unit_type);
    }

    private static function formatNumericValue(float $value): string
    {
        return fmod($value, 1.0) === 0.0
            ? (string) (int) $value
            : rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }

    private static function unitSuffix(string $unitType): string
    {
        return match ($unitType) {
            'gram' => 'gr',
            'kg' => 'kg',
            'ml' => 'ml',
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
    }
}
