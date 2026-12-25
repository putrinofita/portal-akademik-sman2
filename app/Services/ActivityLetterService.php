<?php

namespace App\Services;

use App\Enums\LetterRequestStatus;
use App\Enums\ServiceType;
use App\Models\LetterArchive;
use App\Models\LetterAttachment;
use App\Models\LetterRequest;
use App\Models\LetterStatusLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ActivityLetterService
{
    public function __construct(
        private readonly LetterStatusTransitionService $transitions,
    ) {}

    /**
     * @return array<string, string>
     */
    public function requiredDocuments(): array
    {
        return (array) config('portal.activity_required_documents', []);
    }

    /**
     * Return [doc_type => label] for required documents not yet uploaded on this request.
     *
     * @return array<string, string>
     */
    public function missingDocuments(LetterRequest $request): array
    {
        $uploadedTypes = $request->attachments()->pluck('doc_type')->all();
        $missing = [];

        foreach ($this->requiredDocuments() as $docType => $label) {
            if (! in_array($docType, $uploadedTypes, true)) {
                $missing[$docType] = $label;
            }
        }

        return $missing;
    }

    /**
     * Create an SKSA Kegiatan request, store uploaded files on private local disk,
     * and either submit or reject as incomplete with status log audit trail.
     *
     * @param  array{purpose_title: string, event_date?: string|null, destination_party?: string|null}  $data
     * @param  array<string, UploadedFile|null>  $uploadedFiles
     * @return array{request: LetterRequest, submitted: bool, missing: array<string, string>}
     */
    public function createOrSubmit(Student $student, array $data, array $uploadedFiles, User $actor): array
    {
        if (! $student->canApplyForService(ServiceType::Activity)) {
            throw new InvalidArgumentException(
                $student->eligibilityMessage(ServiceType::Activity)
                ?? 'Status siswa tidak memenuhi syarat pengajuan SKSA Kegiatan.',
            );
        }

        return DB::transaction(function () use ($student, $data, $uploadedFiles, $actor): array {
            $trackingCode = $this->generateTrackingCode();

            $request = LetterRequest::query()->create([
                'tracking_code' => $trackingCode,
                'service_type' => ServiceType::Activity,
                'student_id' => $student->id,
                'batch_id' => null,
                'purpose_title' => trim($data['purpose_title']),
                'event_date' => $data['event_date'] ?? null,
                'destination_party' => isset($data['destination_party']) && trim((string) $data['destination_party']) !== ''
                    ? trim((string) $data['destination_party'])
                    : null,
                'status' => LetterRequestStatus::Draft,
            ]);

            LetterStatusLog::query()->create([
                'letter_request_id' => $request->id,
                'from_status' => null,
                'to_status' => LetterRequestStatus::Draft->value,
                'actor_id' => $actor->id,
                'note' => 'Draf pengajuan SKSA Kegiatan dibuat.',
                'created_at' => now(),
            ]);

            $this->storeAttachments($request, $uploadedFiles);
            $missing = $this->missingDocuments($request);

            if ($missing !== []) {
                $note = 'Pengiriman ditolak otomatis karena dokumen wajib belum lengkap: '.implode(', ', array_values($missing)).'.';
                $updated = $this->transitions->transition(
                    $request,
                    LetterRequestStatus::RejectedIncomplete,
                    $actor,
                    $note,
                );

                return [
                    'request' => $updated,
                    'submitted' => false,
                    'missing' => $missing,
                ];
            }

            $updated = $this->transitions->transition(
                $request,
                LetterRequestStatus::Submitted,
                $actor,
                'Pengajuan dikirim lengkap dengan seluruh dokumen wajib.',
            );

            return [
                'request' => $updated,
                'submitted' => true,
                'missing' => [],
            ];
        });
    }

    /**
     * Rework loop for a rejected_incomplete or draft SKSA Kegiatan request.
     *
     * @param  array{purpose_title: string, event_date?: string|null, destination_party?: string|null}  $data
     * @param  array<string, UploadedFile|null>  $uploadedFiles
     * @return array{request: LetterRequest, submitted: bool, missing: array<string, string>}
     */
    public function resubmit(LetterRequest $request, array $data, array $uploadedFiles, User $actor): array
    {
        if (! in_array($request->status, [LetterRequestStatus::Draft, LetterRequestStatus::RejectedIncomplete], true)) {
            throw new InvalidArgumentException('Pengajuan pada status ini tidak dapat dikirim ulang.');
        }

        $student = $request->student;
        if ($student === null || ! $student->canApplyForService(ServiceType::Activity)) {
            throw new InvalidArgumentException(
                $student?->eligibilityMessage(ServiceType::Activity)
                ?? 'Status siswa tidak memenuhi syarat pengajuan SKSA Kegiatan.',
            );
        }

        return DB::transaction(function () use ($request, $data, $uploadedFiles, $actor): array {
            $request->fill([
                'purpose_title' => trim($data['purpose_title']),
                'event_date' => $data['event_date'] ?? null,
                'destination_party' => isset($data['destination_party']) && trim((string) $data['destination_party']) !== ''
                    ? trim((string) $data['destination_party'])
                    : null,
            ]);
            $request->save();

            $this->storeAttachments($request, $uploadedFiles);
            $missing = $this->missingDocuments($request);

            if ($missing !== []) {
                $note = 'Perbaikan dikirim namun dokumen wajib masih kurang: '.implode(', ', array_values($missing)).'.';
                $updated = $this->transitions->transition(
                    $request,
                    LetterRequestStatus::RejectedIncomplete,
                    $actor,
                    $note,
                );

                return [
                    'request' => $updated,
                    'submitted' => false,
                    'missing' => $missing,
                ];
            }

            $updated = $this->transitions->transition(
                $request,
                LetterRequestStatus::Submitted,
                $actor,
                'Perbaikan dokumen lengkap dan pengajuan dikirim ulang ke antrean TU.',
            );

            return [
                'request' => $updated,
                'submitted' => true,
                'missing' => [],
            ];
        });
    }

    /**
     * Advance workflow state across internal & external SRIKANDI stages with audit logging.
     */
    public function advanceWorkflow(
        LetterRequest $request,
        LetterRequestStatus $targetStatus,
        User $actor,
        ?string $note = null,
        ?string $srikandiNumber = null,
        ?string $receivedByName = null,
    ): LetterRequest {
        try {
            return DB::transaction(function () use ($request, $targetStatus, $actor, $note, $srikandiNumber, $receivedByName): LetterRequest {
                $attributes = [];
                $defaultNote = match ($targetStatus) {
                    LetterRequestStatus::TuValidated => 'Berkas telah diverifikasi lengkap oleh petugas TU.',
                    LetterRequestStatus::RejectedIncomplete => 'Dikembalikan oleh TU untuk perbaikan berkas.',
                    LetterRequestStatus::WaitingSrikandiNumber => 'Diajukan untuk penomoran manual di SRIKANDI (eksternal).',
                    LetterRequestStatus::WaitingHeadmasterAcc => 'Nomor surat dari SRIKANDI telah dicatat, menunggu ACC Kepala Sekolah.',
                    LetterRequestStatus::WaitingTte => 'Disetujui Kepala Sekolah, menunggu TTE manual di SRIKANDI (eksternal).',
                    LetterRequestStatus::ArchivedReadyPrint => 'TTE selesai di SRIKANDI, diarsipkan otomatis dan siap cetak.',
                    LetterRequestStatus::Completed => 'Dokumen hard file telah diserahkan.',
                    LetterRequestStatus::ExcludedInactive => 'Dikecualikan karena status siswa tidak aktif.',
                    default => null,
                };

                if ($targetStatus === LetterRequestStatus::WaitingHeadmasterAcc) {
                    $cleanNumber = trim((string) $srikandiNumber);
                    if ($cleanNumber === '') {
                        throw new InvalidArgumentException('Nomor surat dari SRIKANDI wajib diisi sebelum masuk antrean ACC Kepala Sekolah.');
                    }
                    $attributes['srikandi_number'] = $cleanNumber;
                }

                if ($targetStatus === LetterRequestStatus::Completed) {
                    $cleanReceiver = trim((string) $receivedByName);
                    if ($cleanReceiver === '') {
                        throw new InvalidArgumentException('Nama penerima serah terima wajib diisi untuk menyelesaikan pengajuan.');
                    }
                }

                $updated = $this->transitions->transition(
                    $request,
                    $targetStatus,
                    $actor,
                    $note !== null && trim($note) !== '' ? trim($note) : $defaultNote,
                    $attributes,
                );

                if ($targetStatus === LetterRequestStatus::TuValidated) {
                    $updated->attachments()
                        ->whereNull('verified_at')
                        ->update([
                            'verified_by' => $actor->id,
                            'verified_at' => now(),
                        ]);
                }

                if ($targetStatus === LetterRequestStatus::ArchivedReadyPrint) {
                    $letterNumber = $updated->srikandi_number;
                    if ($letterNumber === null || trim($letterNumber) === '') {
                        throw new InvalidArgumentException('Tidak dapat mengarsipkan pengajuan tanpa nomor surat SRIKANDI.');
                    }

                    LetterArchive::query()->updateOrCreate(
                        ['letter_request_id' => $updated->id],
                        [
                            'letter_number' => $letterNumber,
                            'service_type' => $updated->service_type,
                            'nisn' => $updated->student->nisn,
                            'activity_name' => $updated->purpose_title,
                        ],
                    );
                }

                if ($targetStatus === LetterRequestStatus::Completed && $updated->archive !== null) {
                    $updated->archive->fill([
                        'received_by_name' => trim((string) $receivedByName),
                        'handed_over_at' => now(),
                    ]);
                    $updated->archive->save();
                }

                return $updated->fresh(['student', 'batch', 'attachments.verifier', 'statusLogs.actor', 'archive']);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($e instanceof UniqueConstraintViolationException || str_contains(strtoupper($e->getMessage()), 'UNIQUE')) {
                throw ValidationException::withMessages([
                    'srikandi_number' => 'Nomor surat SRIKANDI sudah digunakan oleh pengajuan lain (deteksi anti-duplikasi konkuren).',
                ]);
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, UploadedFile|null>  $uploadedFiles
     */
    private function storeAttachments(LetterRequest $request, array $uploadedFiles): void
    {
        $allowedDocTypes = array_keys($this->requiredDocuments());

        foreach ($uploadedFiles as $docType => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            if (! in_array($docType, $allowedDocTypes, true)) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
            $safeName = sprintf('%s_%s.%s', $docType, Str::random(16), $extension);
            $directory = 'requests/'.$request->tracking_code;
            $storedPath = $file->storeAs($directory, $safeName, 'local');

            $existing = $request->attachments()->where('doc_type', $docType)->first();
            $oldPath = $existing?->path;
            $oldDisk = $existing?->disk ?? 'local';

            $payload = [
                'letter_request_id' => $request->id,
                'doc_type' => $docType,
                'disk' => 'local',
                'path' => $storedPath,
                'original_name' => basename($file->getClientOriginalName()),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $file->getSize(),
                'verified_by' => null,
                'verified_at' => null,
            ];

            if ($existing !== null) {
                $existing->fill($payload);
                $existing->save();

                if ($oldPath !== null && $oldPath !== $storedPath) {
                    DB::afterCommit(static function () use ($oldDisk, $oldPath): void {
                        Storage::disk($oldDisk)->delete($oldPath);
                    });
                }
            } else {
                LetterAttachment::query()->create($payload);
            }
        }
    }

    private function generateTrackingCode(): string
    {
        $year = now()->format('Y');
        $prefix = "SKSA-{$year}-";

        do {
            $candidate = $prefix.strtoupper(Str::random(6));
        } while (LetterRequest::query()->where('tracking_code', $candidate)->exists());

        return $candidate;
    }
}
