<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case SuperAdmin = 'super_admin';
    case StoreManager = 'store_manager';
    case WarehouseStaff = 'warehouse_staff';
    case B2bManager = 'b2b_manager';

    /**
     * @return list<self>
     */
    public static function staffRoles(): array
    {
        return [
            self::SuperAdmin,
            self::StoreManager,
            self::WarehouseStaff,
            self::B2bManager,
        ];
    }

    /**
     * @return list<string>
     */
    public static function staffValues(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::staffRoles());
    }

    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::SuperAdmin => 'Super Admin',
            self::StoreManager => 'Manajer Cabang',
            self::WarehouseStaff => 'Staf Gudang & Kurir',
            self::B2bManager => 'Manajer B2B',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SuperAdmin => 'bg-slate-900 text-white',
            self::StoreManager => 'bg-emerald-100 text-emerald-800',
            self::WarehouseStaff => 'bg-blue-100 text-blue-800',
            self::B2bManager => 'bg-amber-100 text-amber-800',
            self::Customer => 'bg-gray-100 text-gray-700',
        };
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => [
                'overview',
                'orders',
                'inventory',
                'promos',
                'master_data',
                'tanibox',
                'b2b',
                'customers',
                'team',
                'settings',
            ],
            self::StoreManager => [
                'overview',
                'orders',
                'inventory',
                'promos',
                'master_data',
                'tanibox',
                'customers',
            ],
            self::WarehouseStaff => [
                'overview',
                'orders',
                'inventory',
                'tanibox',
            ],
            self::B2bManager => [
                'overview',
                'orders',
                'b2b',
                'customers',
            ],
            self::Customer => [],
        };
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
