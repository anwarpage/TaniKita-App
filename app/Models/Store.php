<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'city',
        'address',
        'phone',
        'opening_hours',
        'delivery_fee',
        'free_delivery_min',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'delivery_fee' => 'integer',
            'free_delivery_min' => 'integer',
        ];
    }

    public function productStocks(): HasMany
    {
        return $this->hasMany(StoreProductStock::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
