<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaniBoxDelivery extends Model
{
    protected $table = 'tanibox_deliveries';

    protected $fillable = [
        'subscription_id',
        'sequence_number',
        'scheduled_date',
        'status',
        'delivered_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'scheduled_date' => 'date',
            'delivered_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'scheduled' => 'Terjadwal',
            'preparing' => 'Disiapkan',
            'out_for_delivery' => 'Diantar Kurir',
            'delivered' => 'Terkirim',
            'skipped' => 'Dilewati',
            default => ucfirst($this->status),
        };
    }
}
