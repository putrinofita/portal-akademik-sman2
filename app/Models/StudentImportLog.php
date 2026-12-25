<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'imported_by',
    'source_name',
    'source_type',
    'disk',
    'stored_path',
    'total_rows',
    'inserted_count',
    'updated_count',
    'failed_count',
    'status',
    'error_summary_json',
    'completed_at',
])]
class StudentImportLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'inserted_count' => 'integer',
            'updated_count' => 'integer',
            'failed_count' => 'integer',
            'error_summary_json' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'completed' => 'Berhasil',
            'completed_with_errors' => 'Selesai dengan Peringatan',
            'failed' => 'Gagal',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'completed' => 'badge-green',
            'completed_with_errors' => 'badge-amber',
            'failed' => 'badge-red',
            default => 'badge-slate',
        };
    }
}
