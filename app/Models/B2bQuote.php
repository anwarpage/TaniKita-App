<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class B2bQuote extends Model
{
    protected $fillable = [
        'quote_number',
        'user_id',
        'b2b_profile_id',
        'company_name',
        'contact_name',
        'contact_phone',
        'contact_email',
        'items_summary',
        'requested_delivery_date',
        'status',
        'quoted_total',
        'admin_notes',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_delivery_date' => 'date',
            'quoted_total' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function b2bProfile(): BelongsTo
    {
        return $this->belongsTo(B2bProfile::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Baru Masuk',
            'reviewed' => 'Sedang Ditinjau',
            'quoted' => 'Penawaran Dikirim',
            'closed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }
}
