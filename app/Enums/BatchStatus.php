<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Draft = 'draft';
    case ReadyExport = 'ready_export';
    case ExportedForSrikandi = 'exported_for_srikandi';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf Batch',
            self::ReadyExport => 'Siap Ekspor CSV/XLSX',
            self::ExportedForSrikandi => 'Diekspor ke SRIKANDI (Manual)',
            self::InProgress => 'Sedang Diproses',
            self::Completed => 'Selesai',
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
