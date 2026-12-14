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
        'region',
        'address',
        'phone',
        'opening_hours',
        'latitude',
        'longitude',
        'coverage_radius_km',
        'is_hub',
        'delivery_fee',
        'free_delivery_min',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_hub' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'coverage_radius_km' => 'integer',
            'delivery_fee' => 'integer',
            'free_delivery_min' => 'integer',
        ];
    }

    public function deliveryZones(): HasMany
    {
        return $this->hasMany(StoreDeliveryZone::class)->orderBy('min_distance_km');
    }

    public function activeDeliveryZones(): HasMany
    {
        return $this->deliveryZones()->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
