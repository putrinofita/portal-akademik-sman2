<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Tidak Aktif',
            self::Graduated => 'Lulus',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'badge-green',
            self::Inactive => 'badge-red',
            self::Graduated => 'badge-slate',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
