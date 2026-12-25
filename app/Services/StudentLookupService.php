<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StudentLookupService
{
    public function paginate(?string $query = null, ?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->baseQuery($query, $status)
            ->with('user')
            ->orderBy('rombel')
            ->orderBy('full_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Student>
     */
    public function search(?string $query = null, ?string $status = null, int $limit = 20): Collection
    {
        $safeLimit = max(1, min($limit, 50));

        return $this->baseQuery($query, $status)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('full_name')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatForAutofill(Student $student, ServiceType|string|null $serviceType = null): array
    {
        $eligibleForSksa = $student->isActive();
        $canApplyRequested = $serviceType !== null ? $student->canApplyForService($serviceType) : $eligibleForSksa;

        return [
            'id' => $student->id,
            'nisn' => $student->nisn,
            'nik' => $student->nik,
            'full_name' => $student->full_name,
            'gender' => $student->gender,
            'birth_place' => $student->birth_place,
            'birth_date' => $student->birth_date?->format('Y-m-d'),
            'rombel' => $student->rombel,
            'entry_year' => $student->entry_year,
            'student_number' => $student->student_number,
            'status' => $student->status->value,
            'status_label' => $student->status->label(),
            'parent_meta' => [
                'father_name' => $student->parent_meta_json['father_name'] ?? null,
                'mother_name' => $student->parent_meta_json['mother_name'] ?? null,
            ],
            'is_eligible_for_sksa' => $eligibleForSksa,
            'is_eligible_for_requested_service' => $canApplyRequested,
            'blocked_services' => $student->blockedSksaServices(),
            'block_reason' => $student->eligibilityMessage($serviceType),
        ];
    }

    private function baseQuery(?string $query, ?string $status): Builder
    {
        $term = trim((string) $query);
        $validStatus = StudentStatus::tryFrom((string) $status);

        return Student::query()
            ->when($validStatus !== null, fn (Builder $builder) => $builder->where('status', $validStatus->value))
            ->when($term !== '', function (Builder $builder) use ($term): void {
                $escaped = addcslashes($term, '%_\\');
                $pattern = "%{$escaped}%";

                $builder->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('nisn', 'like', $pattern)
                        ->orWhere('nik', 'like', $pattern)
                        ->orWhere('full_name', 'like', $pattern)
                        ->orWhere('rombel', 'like', $pattern)
                        ->orWhere('student_number', 'like', $pattern);
                });
            });
    }
}
