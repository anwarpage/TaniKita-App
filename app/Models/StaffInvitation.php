<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffInvitation extends Model
{
    protected $fillable = [
        'email',
        'name',
        'role',
        'store_id',
        'token',
        'invited_by',
        'expires_at',
        'accepted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function roleEnum(): ?UserRole
    {
        return UserRole::tryFrom($this->role);
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        if ($this->accepted_at !== null) {
            return 'Diterima';
        }

        if ($this->revoked_at !== null) {
            return 'Dicabut';
        }

        if ($this->expires_at->isPast()) {
            return 'Kedaluwarsa';
        }

        return 'Menunggu Aktivasi';
    }
}
