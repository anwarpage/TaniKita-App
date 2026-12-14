<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'address', 'password', 'role', 'is_active', 'assigned_store_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roleEnum(): UserRole
    {
        if ($this->role === 'admin') {
            return UserRole::SuperAdmin;
        }

        return UserRole::tryFrom((string) $this->role) ?? UserRole::Customer;
    }

    public function isStaff(): bool
    {
        return $this->roleEnum()->isStaff();
    }

    public function isAdmin(): bool
    {
        return $this->isStaff();
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleEnum() === UserRole::SuperAdmin;
    }

    public function isCustomer(): bool
    {
        return $this->roleEnum() === UserRole::Customer;
    }

    public function hasPermission(string $permission): bool
    {
        return (bool) $this->is_active && $this->roleEnum()->can($permission);
    }

    public function roleLabel(): string
    {
        return $this->roleEnum()->label();
    }

    public function scopedStoreId(): ?int
    {
        if ($this->isSuperAdmin() || $this->roleEnum() === UserRole::B2bManager) {
            return null;
        }

        return $this->assigned_store_id;
    }

    public function assignedStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'assigned_store_id');
    }

    public function b2bProfile(): HasOne
    {
        return $this->hasOne(B2bProfile::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
