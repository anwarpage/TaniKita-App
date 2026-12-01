<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'store_id',
        'plan_name',
        'plan_slug',
        'price_per_week',
        'delivery_day',
        'customer_name',
        'customer_phone',
        'shipping_address',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price_per_week' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
