<?php

namespace App\Models;

use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'nisn',
    'nik',
    'full_name',
    'gender',
    'birth_place',
    'birth_date',
    'rombel',
    'entry_year',
    'student_number',
    'status',
    'parent_meta_json',
    'imported_at',
])]
class Student extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'entry_year' => 'integer',
            'status' => StudentStatus::class,
            'parent_meta_json' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    public function sklRecord(): HasOne
    {
        return $this->hasOne(SklRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', StudentStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === StudentStatus::Active;
    }

    public function isBlockedForSksa(): bool
    {
        return in_array($this->status, [StudentStatus::Inactive, StudentStatus::Graduated], true);
    }

    public function canApplyForService(ServiceType|string $serviceType): bool
    {
        $type = $serviceType instanceof ServiceType ? $serviceType : ServiceType::tryFrom($serviceType);

        if ($type === null) {
            return false;
        }

        if ($type === ServiceType::Skl) {
            return $this->status === StudentStatus::Graduated;
        }

        // SKSA Kegiatan (activity), PKH, dan PIP wajib berstatus active.
        return $this->status === StudentStatus::Active;
    }

    /**
     * @return list<string>
     */
    public function blockedSksaServices(): array
    {
        if ($this->status === StudentStatus::Active) {
            return [];
        }

        return [
            ServiceType::Activity->value,
            ServiceType::Pkh->value,
            ServiceType::Pip->value,
        ];
    }

    public function eligibilityMessage(ServiceType|string|null $serviceType = null): ?string
    {
        $type = $serviceType instanceof ServiceType
            ? $serviceType
            : ($serviceType !== null ? ServiceType::tryFrom($serviceType) : null);

        if ($type === ServiceType::Skl) {
            return $this->status === StudentStatus::Graduated
                ? null
                : sprintf('Status siswa [%s]. Modul SKL hanya ditujukan untuk siswa berstatus Lulus.', $this->status->label());
        }

        if ($this->status === StudentStatus::Active) {
            return null;
        }

        if ($this->status === StudentStatus::Graduated) {
            return 'Siswa berstatus Lulus (graduated) sehingga diblokir untuk pengajuan SKSA Aktif, PKH, maupun PIP (hanya relevan untuk modul SKL).';
        }

        return 'Siswa berstatus Tidak Aktif (inactive) sehingga tidak dapat diajukan untuk SKSA Aktif, PKH, maupun PIP.';
    }
}
