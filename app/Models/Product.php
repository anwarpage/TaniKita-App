<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'gallery_images',
        'is_active',
        'b2b_min_qty',
        'b2b_price',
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
            'gallery_images' => 'array',
            'b2b_min_qty' => 'integer',
            'b2b_price' => 'integer',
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

    public function promoCampaigns(): BelongsToMany
    {
        return $this->belongsToMany(PromoCampaign::class, 'promo_campaign_product')
            ->withPivot(['campaign_price', 'sort_order'])
            ->withTimestamps();
    }

    public function activeCampaignPrice(): ?int
    {
        if (! $this->relationLoaded('promoCampaigns')) {
            return null;
        }

        $lowest = null;
        foreach ($this->promoCampaigns as $campaign) {
            if (! $campaign->isCurrentlyRunning()) {
                continue;
            }
            $pivotPrice = $campaign->pivot?->campaign_price;
            if ($pivotPrice !== null && (int) $pivotPrice > 0) {
                $candidate = (int) $pivotPrice;
                if ($lowest === null || $candidate < $lowest) {
                    $lowest = $candidate;
                }
            }
        }

        return $lowest;
    }

    public function defaultVariant(): ?ProductVariant
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->get();

        return $variants->firstWhere('is_default', true) ?? $variants->first();
    }

    public function scopeSoldInStore(Builder $query, int $storeId): Builder
    {
        return $query->whereHas('storeStocks', function (Builder $stockQuery) use ($storeId): void {
            $stockQuery->where('store_id', $storeId)->where('is_available', true);
        });
    }

    public function scopeFlashSaleForStore(Builder $query, ?int $storeId): Builder
    {
        return $query->where(function (Builder $q) use ($storeId): void {
            $q->where(function (Builder $master) use ($storeId): void {
                $master->where('is_flash_sale', true)->whereNotNull('flash_sale_price');
                if ($storeId) {
                    $master->whereDoesntHave('storeStocks', fn ($sq) => $sq->where('store_id', $storeId)->where('is_flash_sale', false));
                }
            });
            if ($storeId) {
                $q->orWhereHas('storeStocks', fn ($sq) => $sq->where('store_id', $storeId)->where('is_available', true)->where('is_flash_sale', true)->whereNotNull('flash_sale_price'));
            }
        });
    }

    public function stockRowForStore(int $storeId): ?StoreProductStock
    {
        if ($this->relationLoaded('storeStocks')) {
            return $this->storeStocks->firstWhere('store_id', $storeId);
        }

        return $this->storeStocks()->where('store_id', $storeId)->first();
    }

    public function isSoldInStore(int $storeId): bool
    {
        $stockRow = $this->stockRowForStore($storeId);

        return (bool) ($stockRow && $stockRow->is_available);
    }

    public function priceForStore(?int $storeId): int
    {
        if ($storeId !== null) {
            $stockRow = $this->stockRowForStore($storeId);
            if ($stockRow && $stockRow->price !== null && $stockRow->price > 0) {
                return $stockRow->price;
            }
        }

        return $this->price;
    }

    /**
     * @return array{is_flash_sale: bool, flash_sale_price: ?int}
     */
    public function flashSaleForStore(?int $storeId): array
    {
        if ($storeId !== null) {
            $stockRow = $this->stockRowForStore($storeId);
            if ($stockRow && ($stockRow->is_flash_sale !== null || $stockRow->flash_sale_price !== null)) {
                $isFlash = $stockRow->is_flash_sale !== null
                    ? (bool) $stockRow->is_flash_sale
                    : (bool) $this->is_flash_sale;

                return [
                    'is_flash_sale' => $isFlash,
                    'flash_sale_price' => $isFlash ? ($stockRow->flash_sale_price ?? $this->flash_sale_price) : null,
                ];
            }
        }

        return [
            'is_flash_sale' => (bool) $this->is_flash_sale,
            'flash_sale_price' => $this->is_flash_sale ? $this->flash_sale_price : null,
        ];
    }

    public function variantsForClient(?int $storeId = null): array
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->get();

        $stockRow = $storeId !== null ? $this->stockRowForStore($storeId) : null;
        $branchPrice = ($stockRow && $stockRow->price !== null && $stockRow->price > 0) ? $stockRow->price : null;
        $flashConfig = $this->flashSaleForStore($storeId);
        $isFlash = $flashConfig['is_flash_sale'];
        $branchFlashPrice = $flashConfig['flash_sale_price'];
        $hasBranchFlashOverride = $stockRow !== null && ($stockRow->is_flash_sale !== null || $stockRow->flash_sale_price !== null);
        $campaignPrice = $this->activeCampaignPrice();

        if ($variants->isEmpty()) {
            $basePrice = $branchPrice ?? $this->price;
            $effectivePrice = ($isFlash && $branchFlashPrice && $branchFlashPrice < $basePrice)
                ? $branchFlashPrice
                : $basePrice;
            if ($campaignPrice !== null && $campaignPrice < $effectivePrice) {
                $effectivePrice = $campaignPrice;
            }
            $discountPercent = ($effectivePrice < $basePrice)
                ? (int) round((($basePrice - $effectivePrice) / $basePrice) * 100)
                : 0;

            return [[
                'id' => 0,
                'label' => $this->unit,
                'unit_type' => 'pack',
                'unit_value' => 1,
                'price' => $basePrice,
                'effective_price' => $effectivePrice,
                'discount_percent' => $discountPercent,
                'is_default' => true,
            ]];
        }

        $defaultVariant = $variants->firstWhere('is_default', true) ?? $variants->first();
        $masterDefaultPrice = max(1, (int) ($defaultVariant?->price ?: $this->price));
        $priceRatio = $branchPrice !== null ? ($branchPrice / $masterDefaultPrice) : 1.0;
        $defaultStorePrice = $branchPrice ?? $masterDefaultPrice;
        $flashDiscountRatio = ($isFlash && $branchFlashPrice && $branchFlashPrice < $defaultStorePrice)
            ? ($branchFlashPrice / $defaultStorePrice)
            : null;
        $campaignDiscountRatio = ($campaignPrice !== null && $campaignPrice < $defaultStorePrice)
            ? ($campaignPrice / $defaultStorePrice)
            : null;

        return $variants->map(function (ProductVariant $variant) use ($defaultVariant, $branchPrice, $priceRatio, $isFlash, $branchFlashPrice, $hasBranchFlashOverride, $flashDiscountRatio, $campaignPrice, $campaignDiscountRatio): array {
            $variantStorePrice = $branchPrice !== null
                ? ($variant->id === $defaultVariant?->id
                    ? $branchPrice
                    : max(500, (int) (round(($variant->price * $priceRatio) / 100) * 100)))
                : $variant->price;

            if (! $isFlash) {
                $effectivePrice = $variantStorePrice;
            } elseif ($hasBranchFlashOverride || $branchPrice !== null) {
                if ($variant->id === $defaultVariant?->id && $branchFlashPrice && $branchFlashPrice < $variantStorePrice) {
                    $effectivePrice = $branchFlashPrice;
                } elseif ($flashDiscountRatio !== null) {
                    $effectivePrice = max(500, (int) (round(($variantStorePrice * $flashDiscountRatio) / 100) * 100));
                } else {
                    $effectivePrice = $variantStorePrice;
                }
            } else {
                $effectivePrice = ($variant->flash_sale_price && $variant->flash_sale_price < $variantStorePrice)
                    ? $variant->flash_sale_price
                    : $variantStorePrice;
            }

            if ($campaignDiscountRatio !== null) {
                $variantCampaignPrice = $variant->id === $defaultVariant?->id
                    ? $campaignPrice
                    : max(500, (int) (round(($variantStorePrice * $campaignDiscountRatio) / 100) * 100));
                if ($variantCampaignPrice !== null && $variantCampaignPrice < $effectivePrice) {
                    $effectivePrice = $variantCampaignPrice;
                }
            }

            $effectivePrice = min($variantStorePrice, $effectivePrice);

            $discountPercent = ($effectivePrice < $variantStorePrice)
                ? (int) round((($variantStorePrice - $effectivePrice) / $variantStorePrice) * 100)
                : 0;

            return [
                'id' => $variant->id,
                'label' => $variant->label,
                'unit_type' => $variant->unit_type,
                'unit_value' => (float) $variant->unit_value,
                'price' => $variantStorePrice,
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

    public function b2bUnitPrice(?B2bProfile $profile = null): int
    {
        if ($this->b2b_price && $this->b2b_price > 0) {
            return $this->b2b_price;
        }

        $discountPercent = $profile ? max(0, min(50, $profile->discount_percent)) : 8;
        $raw = (int) round($this->price * (100 - $discountPercent) / 100);

        return max(1000, (int) (round($raw / 100) * 100));
    }

    public function stockForStore(int $storeId): int
    {
        $stockRow = $this->stockRowForStore($storeId);

        return ($stockRow && $stockRow->is_available) ? $stockRow->stock : 0;
    }

    /**
     * @return list<string>
     */
    public function galleryImages(): array
    {
        $primary = $this->image ?: 'images/products/tomat.webp';
        $extras = array_filter(
            (array) ($this->gallery_images ?? []),
            fn (mixed $path): bool => is_string($path) && $path !== ''
        );

        return array_values(array_unique([$primary, ...$extras]));
    }

    /**
     * @return list<string>
     */
    public function galleryImageUrls(): array
    {
        return array_map(fn (string $path): string => asset($path), $this->galleryImages());
    }
}
