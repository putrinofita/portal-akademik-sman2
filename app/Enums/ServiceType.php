<?php

namespace App\Enums;

enum ServiceType: string
{
    case Activity = 'activity';
    case Pkh = 'pkh';
    case Pip = 'pip';
    case Skl = 'skl';

    public function label(): string
    {
        return match ($this) {
            self::Activity => 'SKSA Kegiatan Sekolah (Pola A)',
            self::Pkh => 'SKSA PKH Kolektif (Pola B)',
            self::Pip => 'SKSA PIP Kolektif (Pola B)',
            self::Skl => 'SKL (Modul Lanjutan)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Activity => 'SKSA Kegiatan',
            self::Pkh => 'SKSA PKH',
            self::Pip => 'SKSA PIP',
            self::Skl => 'SKL',
        };
    }

    public function isCollective(): bool
    {
        return in_array($this, [self::Pkh, self::Pip], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<string>
     */
    public static function collectiveValues(): array
    {
        return [self::Pkh->value, self::Pip->value];
    }
}
