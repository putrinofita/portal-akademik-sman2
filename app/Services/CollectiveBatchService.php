<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use App\Models\LetterBatch;
use App\Models\LetterRequest;
use App\Models\LetterStatusLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CollectiveBatchService
{
    public function __construct(
        private readonly LetterStatusTransitionService $transitions,
        private readonly SpreadsheetWriterService $writer,
    ) {}

    /**
     * Create a PKH/PIP batch from selected students.
     * Active students enter tu_validated; inactive/graduated students enter excluded_inactive with reason.
     *
     * @param  array{service_type: string, period_label: string, deadline_at?: string|null, destination_party?: string|null}  $data
     * @param  list<int>  $studentIds
     * @return array{batch: LetterBatch, included_count: int, excluded_count: int}
     */
    public function createBatch(array $data, array $studentIds, User $actor): array
    {
        $serviceType = ServiceType::tryFrom($data['service_type']);
        if ($serviceType === null || ! $serviceType->isCollective()) {
            throw new InvalidArgumentException('Jenis layanan batch hanya mendukung PKH atau PIP.');
        }

        $uniqueIds = array_values(array_unique(array_map('intval', $studentIds)));

        return DB::transaction(function () use ($serviceType, $data, $uniqueIds, $actor): array {
            $students = Student::query()
                ->whereIn('id', $uniqueIds)
                ->orderBy('rombel')
                ->orderBy('full_name')
                ->get();

            $batchCode = $this->generateBatchCode($serviceType);

            $batch = LetterBatch::query()->create([
                'batch_code' => $batchCode,
                'service_type' => $serviceType,
                'period_label' => trim($data['period_label']),
                'deadline_at' => $data['deadline_at'] ?? null,
                'export_path' => null,
                'status' => BatchStatus::Draft,
                'created_by' => $actor->id,
            ]);

            $included = 0;
            $excluded = 0;
            $purpose = sprintf(
                'Verifikasi Siswa Aktif %s — %s',
                strtoupper($serviceType->value),
                trim($data['period_label']),
            );
            $destination = isset($data['destination_party']) && trim((string) $data['destination_party']) !== ''
                ? trim((string) $data['destination_party'])
                : sprintf('Penyalur / Pendamping %s', strtoupper($serviceType->value));

            foreach ($students as $student) {
                $request = LetterRequest::query()->create([
                    'tracking_code' => $this->generateTrackingCode($serviceType),
                    'service_type' => $serviceType,
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'purpose_title' => $purpose,
                    'event_date' => null,
                    'destination_party' => $destination,
                    'status' => LetterRequestStatus::Draft,
                    'srikandi_number' => null,
                ]);

                LetterStatusLog::query()->create([
                    'letter_request_id' => $request->id,
                    'from_status' => null,
                    'to_status' => LetterRequestStatus::Draft->value,
                    'actor_id' => $actor->id,
                    'note' => "Dimasukkan ke batch kolektif {$batchCode}.",
                    'created_at' => now(),
                ]);

                if ($student->canApplyForService($serviceType)) {
                    $request = $this->transitions->transition(
                        $request,
                        LetterRequestStatus::Submitted,
                        $actor,
                        "Diajukan kolektif dalam batch {$batchCode}.",
                    );
                    $this->transitions->transition(
                        $request,
                        LetterRequestStatus::TuValidated,
                        $actor,
                        'Status siswa terverifikasi aktif pada master data.',
                    );
                    $included++;
                } else {
                    $reason = $student->eligibilityMessage($serviceType)
                        ?? "Siswa berstatus {$student->status->label()} sehingga dikecualikan otomatis.";
                    $this->transitions->transition(
                        $request,
                        LetterRequestStatus::ExcludedInactive,
                        $actor,
                        "Dikecualikan otomatis dari batch {$batchCode}: {$reason}",
                    );
                    $excluded++;
                }
            }

            $batch->status = $included > 0 ? BatchStatus::ReadyExport : BatchStatus::Draft;
            $batch->save();

            return [
                'batch' => $batch->fresh(['creator', 'requests.student']),
                'included_count' => $included,
                'excluded_count' => $excluded,
            ];
        });
    }

    /**
     * Export eligible (non-excluded) batch items as CSV or XLSX staging file for manual SRIKANDI input.
     *
     * @return array{relative_path: string, filename: string, content_type: string}
     */
    public function exportBatch(LetterBatch $batch, string $format, User $actor): array
    {
        $ext = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';

        $headers = [
            'no',
            'batch_code',
            'tracking_code',
            'service_type',
            'period_label',
            'nisn',
            'nik',
            'full_name',
            'gender',
            'birth_place',
            'birth_date',
            'rombel',
            'father_name',
            'mother_name',
            'purpose_title',
            'destination_party',
            'srikandi_number',
            'status',
        ];

        return DB::transaction(function () use ($batch, $ext, $headers, $actor): array {
            $eligibleRequests = $batch->requests()
                ->with('student')
                ->where('status', '!=', LetterRequestStatus::ExcludedInactive->value)
                ->get()
                ->sortBy(fn (LetterRequest $r) => ($r->student->rombel ?? '').'|'.($r->student->full_name ?? ''))
                ->values();

            if ($eligibleRequests->isEmpty()) {
                throw new InvalidArgumentException('Batch ini tidak memiliki siswa aktif yang siap diekspor ke SRIKANDI.');
            }

            // Move tu_validated items into external waiting_srikandi_number staging state (single collection reuse, no duplicate query)
            foreach ($eligibleRequests as $req) {
                if ($req->status === LetterRequestStatus::TuValidated) {
                    $this->transitions->transition(
                        $req,
                        LetterRequestStatus::WaitingSrikandiNumber,
                        $actor,
                        "Diekspor ke file {$ext} untuk penomoran manual di SRIKANDI (batch {$batch->batch_code}).",
                    );
                    $req->status = LetterRequestStatus::WaitingSrikandiNumber;
                }
            }

            $rows = [];
            foreach ($eligibleRequests as $index => $req) {
                $student = $req->student;
                $parentMeta = $student->parent_meta_json ?? [];
                $rows[] = [
                    $index + 1,
                    $batch->batch_code,
                    $req->tracking_code,
                    strtoupper($req->service_type->value),
                    $batch->period_label,
                    $student->nisn,
                    $student->nik,
                    $student->full_name,
                    $student->gender,
                    $student->birth_place,
                    $student->birth_date?->format('Y-m-d') ?? '',
                    $student->rombel,
                    $parentMeta['father_name'] ?? '',
                    $parentMeta['mother_name'] ?? '',
                    $req->purpose_title,
                    $req->destination_party ?? '',
                    $req->srikandi_number ?? '',
                    $req->status->value,
                ];
            }

            $filename = sprintf('%s_srikandi_%s.%s', $batch->batch_code, now()->format('Ymd_His'), $ext);
            $relativePath = 'exports/batches/'.$filename;
            $absolutePath = Storage::disk('local')->path($relativePath);

            if ($ext === 'xlsx') {
                $this->writer->writeXlsx($absolutePath, $headers, $rows, $batch->batch_code);
                $contentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            } else {
                $this->writer->writeCsv($absolutePath, $headers, $rows);
                $contentType = 'text/csv; charset=UTF-8';
            }

            $batch->export_path = $relativePath;
            if (in_array($batch->status, [BatchStatus::Draft, BatchStatus::ReadyExport], true)) {
                $batch->status = BatchStatus::ExportedForSrikandi;
            }
            $batch->save();

            return [
                'relative_path' => $relativePath,
                'filename' => $filename,
                'content_type' => $contentType,
            ];
        });
    }

    /**
     * Record returned srikandi_number values for batch items atomically with strict uniqueness check.
     *
     * @param  array<int|string, string|null>  $numbersByRequestId
     * @return array{updated_count: int, skipped_count: int}
     */
    public function recordSrikandiNumbers(LetterBatch $batch, array $numbersByRequestId, User $actor): array
    {
        try {
            return DB::transaction(function () use ($batch, $numbersByRequestId, $actor): array {
                $requests = LetterRequest::query()
                    ->where('batch_id', $batch->id)
                    ->where('status', '!=', LetterRequestStatus::ExcludedInactive->value)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $candidateNumbers = [];
                foreach ($numbersByRequestId as $rawNumber) {
                    $trimmed = trim((string) ($rawNumber ?? ''));
                    if ($trimmed !== '') {
                        $candidateNumbers[] = $trimmed;
                    }
                }

                // Single bulk lookup prevents N+1 conflict checks across large batches
                $existingConflicts = $candidateNumbers === []
                    ? collect()
                    : LetterRequest::query()
                        ->whereIn('srikandi_number', array_values(array_unique($candidateNumbers)))
                        ->get(['id', 'tracking_code', 'srikandi_number'])
                        ->keyBy(fn (LetterRequest $item) => mb_strtolower((string) $item->srikandi_number));

                $errors = [];
                $seenLower = [];
                $prepared = [];

                foreach ($numbersByRequestId as $requestId => $rawNumber) {
                    $id = (int) $requestId;
                    $number = trim((string) ($rawNumber ?? ''));

                    if ($number === '') {
                        continue;
                    }

                    /** @var LetterRequest|null $req */
                    $req = $requests->get($id);
                    if ($req === null) {
                        continue;
                    }

                    if (strlen($number) > 100) {
                        $errors["numbers.{$id}"] = "Nomor surat untuk {$req->tracking_code} maksimal 100 karakter.";

                        continue;
                    }

                    $key = mb_strtolower($number);
                    if (isset($seenLower[$key])) {
                        $otherTracking = $seenLower[$key];
                        $errors["numbers.{$id}"] = "Nomor surat {$number} duplikat di dalam batch (sama dengan {$otherTracking}).";

                        continue;
                    }

                    /** @var LetterRequest|null $dbConflict */
                    $dbConflict = $existingConflicts->get($key);
                    if ($dbConflict !== null && $dbConflict->id !== $req->id) {
                        $errors["numbers.{$id}"] = "Nomor surat {$number} sudah terdaftar pada pengajuan {$dbConflict->tracking_code}.";

                        continue;
                    }

                    $seenLower[$key] = $req->tracking_code;
                    $prepared[$id] = ['request' => $req, 'number' => $number];
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $updatedCount = 0;
                $skippedCount = 0;

                foreach ($prepared as $entry) {
                    /** @var LetterRequest $req */
                    $req = $entry['request'];
                    $number = $entry['number'];

                    if ($req->srikandi_number === $number && $req->status !== LetterRequestStatus::WaitingSrikandiNumber) {
                        $skippedCount++;

                        continue;
                    }

                    if ($req->status === LetterRequestStatus::TuValidated) {
                        $req = $this->transitions->transition(
                            $req,
                            LetterRequestStatus::WaitingSrikandiNumber,
                            $actor,
                            "Menyiapkan pencatatan nomor surat manual SRIKANDI (batch {$batch->batch_code}).",
                        );
                    }

                    if ($req->status === LetterRequestStatus::WaitingSrikandiNumber) {
                        $this->transitions->transition(
                            $req,
                            LetterRequestStatus::WaitingHeadmasterAcc,
                            $actor,
                            "Nomor surat {$number} diinput balik dari SRIKANDI, masuk antrean ACC Kepala Sekolah.",
                            ['srikandi_number' => $number],
                        );
                        $updatedCount++;

                        continue;
                    }

                    if ($req->status === LetterRequestStatus::WaitingHeadmasterAcc) {
                        $req->srikandi_number = $number;
                        $req->save();
                        LetterStatusLog::query()->create([
                            'letter_request_id' => $req->id,
                            'from_status' => $req->status->value,
                            'to_status' => $req->status->value,
                            'actor_id' => $actor->id,
                            'note' => "Nomor surat SRIKANDI diperbarui menjadi {$number}.",
                            'created_at' => now(),
                        ]);
                        $updatedCount++;

                        continue;
                    }

                    $skippedCount++;
                }

                if ($updatedCount > 0 && $batch->status !== BatchStatus::Completed) {
                    $batch->status = BatchStatus::InProgress;
                    $batch->save();
                }

                return [
                    'updated_count' => $updatedCount,
                    'skipped_count' => $skippedCount,
                ];
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($e instanceof UniqueConstraintViolationException || str_contains(strtoupper($e->getMessage()), 'UNIQUE')) {
                throw ValidationException::withMessages([
                    'numbers' => 'Terjadi konflik nomor surat ganda akibat penyimpanan bersamaan (race condition dicegah oleh constraint UNIQUE). Muat ulang halaman lalu periksa kembali.',
                ]);
            }

            throw $e;
        }
    }

    private function generateBatchCode(ServiceType $serviceType): string
    {
        $prefix = sprintf('BATCH-%s-%s-', strtoupper($serviceType->value), now()->format('Y'));

        do {
            $candidate = $prefix.strtoupper(Str::random(4));
        } while (LetterBatch::query()->where('batch_code', $candidate)->exists());

        return $candidate;
    }

    private function generateTrackingCode(ServiceType $serviceType): string
    {
        $prefix = sprintf('%s-%s-', strtoupper($serviceType->value), now()->format('Y'));

        do {
            $candidate = $prefix.strtoupper(Str::random(6));
        } while (LetterRequest::query()->where('tracking_code', $candidate)->exists());

        return $candidate;
    }
}
