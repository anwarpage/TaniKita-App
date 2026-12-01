<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'slug',
        'unit',
        'price',
        'flash_sale_price',
        'is_flash_sale',
        'is_featured',
        'is_private_label',
        'origin',
        'short_description',
        'description',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'flash_sale_price' => 'integer',
            'is_flash_sale' => 'boolean',
            'is_featured' => 'boolean',
            'is_private_label' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function storeStocks(): HasMany
    {
        return $this->hasMany(StoreProductStock::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function defaultVariant(): ?ProductVariant
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->get();

        return $variants->firstWhere('is_default', true) ?? $variants->first();
    }

    public function variantsForClient(): array
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->get();

        if ($variants->isEmpty()) {
            return [[
                'id' => 0,
                'label' => $this->unit,
                'unit_type' => 'pack',
                'unit_value' => 1,
                'price' => $this->price,
                'effective_price' => $this->effective_price,
                'discount_percent' => $this->discount_percent,
                'is_default' => true,
            ]];
        }

        return $variants->map(function (ProductVariant $variant) {
            $effectivePrice = ($this->is_flash_sale && $variant->flash_sale_price && $variant->flash_sale_price < $variant->price)
                ? $variant->flash_sale_price
                : $variant->price;

            $discountPercent = ($effectivePrice < $variant->price)
                ? (int) round((($variant->price - $effectivePrice) / $variant->price) * 100)
                : 0;

            return [
                'id' => $variant->id,
                'label' => $variant->label,
                'unit_type' => $variant->unit_type,
                'unit_value' => (float) $variant->unit_value,
                'price' => $variant->price,
                'effective_price' => $effectivePrice,
                'discount_percent' => $discountPercent,
                'is_default' => $variant->is_default,
            ];
        })->values()->all();
    }

    public function getEffectivePriceAttribute(): int
    {
        if ($this->is_flash_sale && $this->flash_sale_price && $this->flash_sale_price < $this->price) {
            return $this->flash_sale_price;
        }

        return $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_flash_sale || ! $this->flash_sale_price || $this->flash_sale_price >= $this->price) {
            return 0;
        }

        return (int) round((($this->price - $this->flash_sale_price) / $this->price) * 100);
    }

    public function stockForStore(int $storeId): int
    {
        $stockRow = $this->relationLoaded('storeStocks')
            ? $this->storeStocks->firstWhere('store_id', $storeId)
            : $this->storeStocks()->where('store_id', $storeId)->first();

        return ($stockRow && $stockRow->is_available) ? $stockRow->stock : 0;
    }
}
