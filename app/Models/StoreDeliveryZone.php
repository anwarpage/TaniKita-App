<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreDeliveryZone extends Model
{
    protected $fillable = [
        'store_id',
        'name',
        'coverage_areas',
        'min_distance_km',
        'max_distance_km',
        'delivery_fee',
        'instant_extra_fee',
        'estimated_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_distance_km' => 'integer',
            'max_distance_km' => 'integer',
            'delivery_fee' => 'integer',
            'instant_extra_fee' => 'integer',
            'estimated_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function distanceLabel(): string
    {
        return "{$this->min_distance_km}–{$this->max_distance_km} km";
    }
}
