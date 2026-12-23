<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'layer',
        'icon',
        'description',
        'sort_order',
    ];

    private bool $thumbnailResolved = false;

    private ?string $resolvedThumbnailPath = null;

    private ?string $resolvedThumbnailProductName = null;

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function latestActiveProduct(): HasOne
    {
        return $this->hasOne(Product::class)->ofMany([
            'created_at' => 'max',
            'id' => 'max',
        ], function (Builder $query): void {
            $query->where('is_active', true)
                ->whereNotNull('image')
                ->where('image', '!=', '');
        });
    }

    /**
     * Resolve and attach the latest active product thumbnail to each category in 1-2 queries.
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    public static function attachLatestProductThumbnails(Collection $categories, ?int $storeId = null): Collection
    {
        if ($categories->isEmpty()) {
            return $categories;
        }

        $categoryIds = $categories->pluck('id')->all();

        $storeProducts = $storeId !== null
            ? self::latestThumbnailsByCategory($categoryIds, $storeId)
            : new Collection;

        $missingCategoryIds = array_values(array_diff($categoryIds, $storeProducts->keys()->all()));

        $globalProducts = $missingCategoryIds !== []
            ? self::latestThumbnailsByCategory($missingCategoryIds, null)
            : new Collection;

        foreach ($categories as $category) {
            $product = $storeProducts->get($category->id) ?? $globalProducts->get($category->id);
            $category->setResolvedThumbnail($product?->image, $product?->name);
        }

        return $categories;
    }

    /**
     * @param  list<int>  $categoryIds
     * @return Collection<int, Product>
     */
    private static function latestThumbnailsByCategory(array $categoryIds, ?int $storeId): Collection
    {
        $ranked = Product::query()
            ->select(['id', 'category_id', 'name', 'image'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY category_id ORDER BY created_at DESC, id DESC) as category_rank')
            ->whereIn('category_id', $categoryIds)
            ->where('is_active', true)
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->when($storeId !== null, fn (Builder $query) => $query->soldInStore($storeId));

        return Product::query()
            ->fromSub($ranked, 'ranked_products')
            ->where('category_rank', 1)
            ->get(['id', 'category_id', 'name', 'image'])
            ->keyBy('category_id');
    }

    public function setResolvedThumbnail(?string $path, ?string $productName = null): void
    {
        $this->thumbnailResolved = true;
        $this->resolvedThumbnailPath = ($path !== null && trim($path) !== '') ? $path : null;
        $this->resolvedThumbnailProductName = $productName;
    }

    public function thumbnailPath(): ?string
    {
        if ($this->thumbnailResolved) {
            return $this->resolvedThumbnailPath;
        }

        if ($this->relationLoaded('latestActiveProduct')) {
            $path = $this->latestActiveProduct?->image;

            return ($path !== null && trim($path) !== '') ? $path : null;
        }

        return null;
    }

    public function thumbnailProductName(): ?string
    {
        if ($this->thumbnailResolved) {
            return $this->resolvedThumbnailProductName;
        }

        if ($this->relationLoaded('latestActiveProduct')) {
            return $this->latestActiveProduct?->name;
        }

        return null;
    }

    public function shortLabel(): string
    {
        return match ($this->slug) {
            'sayuran' => 'Sayuran',
            'buah-buahan' => 'Buah',
            'daging-unggas' => 'Daging',
            'ikan-seafood' => 'Seafood',
            'telur-tahu-tempe' => 'Telur & Tahu',
            'bumbu-rempah' => 'Bumbu',
            'susu-olahan' => 'Susu & Dairy',
            'sembako-minyak' => 'Sembako',
            'beras-biji' => 'Beras',
            'mi-makanan-kering' => 'Mi & Kering',
            'minuman-kopi-teh' => 'Minuman',
            'siap-masak-umkm' => 'Siap Masak',
            default => $this->name,
        };
    }

    public function tintClass(): string
    {
        return match ($this->slug) {
            'sayuran' => 'bg-[#EAF5EE]',
            'buah-buahan' => 'bg-[#FDF1EB]',
            'daging-unggas' => 'bg-[#FBECEB]',
            'ikan-seafood' => 'bg-[#EBF3FA]',
            'telur-tahu-tempe' => 'bg-[#FBF4E4]',
            'bumbu-rempah' => 'bg-[#FCEEE9]',
            'susu-olahan' => 'bg-[#EBF4FB]',
            'sembako-minyak' => 'bg-[#FCF6E3]',
            'beras-biji' => 'bg-[#EFF5EC]',
            'mi-makanan-kering' => 'bg-[#FFF3E6]',
            'minuman-kopi-teh' => 'bg-[#F3EFEA]',
            'siap-masak-umkm' => 'bg-[#EDF6F0]',
            default => match ($this->layer) {
                'fresh' => 'bg-[#EAF5EE]',
                'daily_needs' => 'bg-[#FCF6E3]',
                'value_added' => 'bg-[#EDF6F0]',
                default => 'bg-[#F4F6F4]',
            },
        };
    }

    public function layerLabel(): string
    {
        return match ($this->layer) {
            'fresh' => 'Segar Harian',
            'daily_needs' => 'Kebutuhan Dapur',
            'value_added' => 'Siap Masak & Lokal TaniKita',
            default => 'Produk',
        };
    }
}
