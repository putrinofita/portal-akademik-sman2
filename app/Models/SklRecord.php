<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'school_year',
    'has_kk',
    'has_ktp_parent',
    'has_diploma_smp',
    'has_rapor',
    'census_status',
    'has_identity_mismatch',
    'mismatch_sources_json',
    'mismatch_note',
    'dkn_average',
    'dkn_status',
    'proposed_skl_number',
    'number_checked_at',
    'number_checked_by',
    'is_print_ready',
    'updated_by',
])]
class SklRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'has_kk' => 'boolean',
            'has_ktp_parent' => 'boolean',
            'has_diploma_smp' => 'boolean',
            'has_rapor' => 'boolean',
            'has_identity_mismatch' => 'boolean',
            'mismatch_sources_json' => 'array',
            'dkn_average' => 'decimal:2',
            'number_checked_at' => 'datetime',
            'is_print_ready' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function numberChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'number_checked_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function censusComplete(): bool
    {
        return $this->has_kk && $this->has_ktp_parent && $this->has_diploma_smp && $this->has_rapor;
    }
}
