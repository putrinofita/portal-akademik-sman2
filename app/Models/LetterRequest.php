<?php

namespace App\Models;

use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tracking_code',
    'service_type',
    'student_id',
    'batch_id',
    'purpose_title',
    'event_date',
    'destination_party',
    'status',
    'srikandi_number',
    'submitted_at',
    'tu_validated_at',
    'srikandi_requested_at',
    'headmaster_approved_at',
    'archived_at',
    'completed_at',
])]
class LetterRequest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'status' => LetterRequestStatus::class,
            'event_date' => 'date',
            'submitted_at' => 'datetime',
            'tu_validated_at' => 'datetime',
            'srikandi_requested_at' => 'datetime',
            'headmaster_approved_at' => 'datetime',
            'archived_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(LetterBatch::class, 'batch_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(LetterStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function archive(): HasOne
    {
        return $this->hasOne(LetterArchive::class);
    }

    public function isHeadmasterSlaBreached(?int $hours = null): bool
    {
        if ($this->status !== LetterRequestStatus::WaitingHeadmasterAcc) {
            return false;
        }

        $threshold = $hours ?? (int) config('portal.headmaster_sla_hours', 48);
        $reference = $this->srikandi_requested_at ?? $this->updated_at ?? $this->created_at;

        return $reference !== null && $reference->lte(now()->subHours($threshold));
    }

    public function scopeWaitingHeadmasterSlaBreached(Builder $query, ?int $hours = null): Builder
    {
        $threshold = $hours ?? (int) config('portal.headmaster_sla_hours', 48);

        return $query
            ->where('status', LetterRequestStatus::WaitingHeadmasterAcc->value)
            ->where('srikandi_requested_at', '<=', now()->subHours($threshold));
    }
}
