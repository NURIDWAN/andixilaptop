<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Owner = 'owner';
    case Admin = 'admin';
    case WarehouseStaff = 'warehouse_staff';
    case ContentStaff = 'content_staff';
    case Editor = 'editor';
    case Member = 'member';
    case Customer = 'customer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::WarehouseStaff => 'Staf Gudang',
            self::ContentStaff => 'Staf Konten',
            self::Editor => 'Editor',
            self::Member => 'Member',
            self::Customer => 'Pelanggan',
        };
    }

    /**
     * @return list<self>
     */
    public static function staffRoles(): array
    {
        return [
            self::Owner,
            self::Admin,
            self::WarehouseStaff,
            self::ContentStaff,
            self::Editor,
        ];
    }
}
