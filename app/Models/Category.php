<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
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
