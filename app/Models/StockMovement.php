<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'user_id',
        'type',
        'quantity_change',
        'stock_before',
        'stock_after',
        'reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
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

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'restock' => 'Restock Masuk',
            'sale' => 'Penjualan',
            'cancel_restore' => 'Retur Batal',
            'adjustment' => 'Opname / Koreksi',
            default => ucfirst($this->type),
        };
    }
}
