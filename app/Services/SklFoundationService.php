<?php

namespace App\Services;

use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Models\SklRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SklFoundationService
{
    /** @var array<string, string> */
    public const IDENTITY_SOURCES = [
        'kk' => 'Kartu Keluarga (KK)',
        'ktp' => 'KTP Orang Tua / Siswa',
        'ijazah' => 'Ijazah SMP',
        'dapodik' => 'Dapodik',
    ];

    /**
     * Save or update a draft SKL census, identity mismatch flag, DKN summary,
     * and run cross-table anti-duplicate number checking before print.
     *
     * @param  array<string, mixed>  $data
     */
    public function upsertDraft(Student $student, array $data, User $actor): SklRecord
    {
        $proposedNumber = isset($data['proposed_skl_number']) && trim((string) $data['proposed_skl_number']) !== ''
            ? trim((string) $data['proposed_skl_number'])
            : null;

        try {
            return DB::transaction(function () use ($student, $data, $actor, $proposedNumber): SklRecord {
                /** @var SklRecord|null $existing */
                $existing = SklRecord::query()->where('student_id', $student->id)->lockForUpdate()->first();

                if ($proposedNumber !== null) {
                    $this->assertNumberUniqueAcrossServices($proposedNumber, $existing?->id);
                }

                $hasKk = (bool) ($data['has_kk'] ?? false);
                $hasKtpParent = (bool) ($data['has_ktp_parent'] ?? false);
                $hasDiplomaSmp = (bool) ($data['has_diploma_smp'] ?? false);
                $hasRapor = (bool) ($data['has_rapor'] ?? false);

                $censusStatus = match (true) {
                    $hasKk && $hasKtpParent && $hasDiplomaSmp && $hasRapor => 'complete',
                    ! $hasKk && ! $hasKtpParent && ! $hasDiplomaSmp && ! $hasRapor => 'pending',
                    default => 'incomplete',
                };

                $allowedSources = array_keys(self::IDENTITY_SOURCES);
                $mismatchSources = array_values(array_intersect(
                    $allowedSources,
                    array_map('strval', (array) ($data['mismatch_sources'] ?? [])),
                ));
                $hasMismatch = (bool) ($data['has_identity_mismatch'] ?? false) || $mismatchSources !== [];

                $dknAverage = isset($data['dkn_average']) && $data['dkn_average'] !== ''
                    ? round((float) $data['dkn_average'], 2)
                    : null;

                $isPrintReady = $censusStatus === 'complete'
                    && ! $hasMismatch
                    && $proposedNumber !== null
                    && $dknAverage !== null;

                $payload = [
                    'student_id' => $student->id,
                    'school_year' => trim((string) ($data['school_year'] ?? '2025/2026')),
                    'has_kk' => $hasKk,
                    'has_ktp_parent' => $hasKtpParent,
                    'has_diploma_smp' => $hasDiplomaSmp,
                    'has_rapor' => $hasRapor,
                    'census_status' => $censusStatus,
                    'has_identity_mismatch' => $hasMismatch,
                    'mismatch_sources_json' => $mismatchSources === [] ? null : $mismatchSources,
                    'mismatch_note' => isset($data['mismatch_note']) && trim((string) $data['mismatch_note']) !== ''
                        ? trim((string) $data['mismatch_note'])
                        : null,
                    'dkn_average' => $dknAverage,
                    'dkn_status' => ($data['dkn_status'] ?? 'draft') === 'verified' ? 'verified' : 'draft',
                    'proposed_skl_number' => $proposedNumber,
                    'number_checked_at' => $proposedNumber !== null ? now() : null,
                    'number_checked_by' => $proposedNumber !== null ? $actor->id : null,
                    'is_print_ready' => $isPrintReady,
                    'updated_by' => $actor->id,
                ];

                if ($existing !== null) {
                    $existing->fill($payload);
                    $existing->save();

                    return $existing->fresh(['student', 'numberChecker', 'updater']);
                }

                return SklRecord::query()->create($payload)->fresh(['student', 'numberChecker', 'updater']);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($e instanceof UniqueConstraintViolationException || str_contains(strtoupper($e->getMessage()), 'UNIQUE')) {
                throw ValidationException::withMessages([
                    'proposed_skl_number' => "Nomor SKL {$proposedNumber} sudah tercatat (deteksi anti-nomor-ganda).",
                ]);
            }

            throw $e;
        }
    }

    private function assertNumberUniqueAcrossServices(string $number, ?int $ignoreSklRecordId): void
    {
        $sklConflict = SklRecord::query()
            ->where('proposed_skl_number', $number)
            ->when($ignoreSklRecordId !== null, fn ($q) => $q->where('id', '!=', $ignoreSklRecordId))
            ->first();

        if ($sklConflict !== null) {
            throw ValidationException::withMessages([
                'proposed_skl_number' => "Nomor {$number} sudah digunakan pada draf SKL siswa lain.",
            ]);
        }

        if (LetterRequest::query()->where('srikandi_number', $number)->exists()) {
            throw ValidationException::withMessages([
                'proposed_skl_number' => "Nomor {$number} sudah terdaftar pada tabel letter_requests.",
            ]);
        }

        if (LetterArchive::query()->where('letter_number', $number)->exists()) {
            throw ValidationException::withMessages([
                'proposed_skl_number' => "Nomor {$number} sudah terdaftar pada tabel letter_archives.",
            ]);
        }
    }
}
