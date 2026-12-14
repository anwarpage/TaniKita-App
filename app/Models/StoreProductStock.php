<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreProductStock extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'stock',
        'is_available',
        'price',
        'is_flash_sale',
        'flash_sale_price',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'is_available' => 'boolean',
            'price' => 'integer',
            'is_flash_sale' => 'boolean',
            'flash_sale_price' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
