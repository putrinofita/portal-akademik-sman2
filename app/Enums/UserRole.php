<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Tu = 'tu';
    case Operator = 'operator';
    case Headmaster = 'headmaster';
    case Curriculum = 'curriculum';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Siswa',
            self::Tu => 'Petugas TU',
            self::Operator => 'Operator Sekolah',
            self::Headmaster => 'Kepala Sekolah',
            self::Curriculum => 'Wakasek Kurikulum',
            self::Admin => 'Administrator',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Student => 'student.dashboard',
            self::Tu => 'tu.dashboard',
            self::Operator => 'operator.dashboard',
            self::Headmaster => 'headmaster.dashboard',
            self::Curriculum => 'curriculum.dashboard',
            self::Admin => 'admin.users.index',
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
