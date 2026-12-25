<?php

namespace App\Services;

use App\Enums\LetterRequestStatus;
use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LetterArchiveService
{
    public function __construct(
        private readonly LetterStatusTransitionService $transitions,
    ) {}

    public function createOrUpdateMetadata(LetterRequest $request, ?string $archivePdfPath = null): LetterArchive
    {
        $letterNumber = trim((string) $request->srikandi_number);
        if ($letterNumber === '') {
            throw new InvalidArgumentException('Nomor surat SRIKANDI wajib ada sebelum membuat arsip.');
        }

        $payload = [
            'letter_number' => $letterNumber,
            'service_type' => $request->service_type,
            'nisn' => $request->student->nisn,
            'activity_name' => $request->purpose_title,
        ];

        if ($archivePdfPath !== null) {
            $payload['archive_pdf_path'] = $archivePdfPath;
        }

        return LetterArchive::query()->updateOrCreate(
            ['letter_request_id' => $request->id],
            $payload,
        );
    }

    public function recordHandover(
        LetterArchive $archive,
        string $receivedByName,
        ?string $handedOverAt,
        ?UploadedFile $signedPdf,
        User $actor,
    ): LetterArchive {
        return DB::transaction(function () use ($archive, $receivedByName, $handedOverAt, $signedPdf, $actor): LetterArchive {
            /** @var LetterArchive $locked */
            $locked = LetterArchive::query()->lockForUpdate()->with('letterRequest.student')->findOrFail($archive->id);

            $oldPath = $locked->archive_pdf_path;
            $newPath = $oldPath;

            if ($signedPdf instanceof UploadedFile && $signedPdf->isValid()) {
                $safeName = sprintf('archive_%s_%s.pdf', $locked->id, Str::random(12));
                $newPath = $signedPdf->storeAs('archives/'.now()->format('Y/m'), $safeName, 'local');
            }

            $timestamp = $handedOverAt !== null && trim($handedOverAt) !== ''
                ? Carbon::parse($handedOverAt)
                : now();

            $locked->fill([
                'letter_number' => $locked->letter_number,
                'service_type' => $locked->letterRequest->service_type,
                'nisn' => $locked->letterRequest->student->nisn,
                'activity_name' => $locked->letterRequest->purpose_title,
                'archive_pdf_path' => $newPath,
                'received_by_name' => trim($receivedByName),
                'handed_over_at' => $timestamp,
            ]);
            $locked->save();

            if ($oldPath !== null && $newPath !== $oldPath) {
                DB::afterCommit(static function () use ($oldPath): void {
                    Storage::disk('local')->delete($oldPath);
                });
            }

            $letterRequest = $locked->letterRequest;
            if ($letterRequest->status === LetterRequestStatus::ArchivedReadyPrint) {
                $this->transitions->transition(
                    $letterRequest,
                    LetterRequestStatus::Completed,
                    $actor,
                    sprintf('Hard file diserahkan kepada %s pada %s.', trim($receivedByName), $timestamp->format('d/m/Y H:i')),
                    ['completed_at' => $timestamp],
                );
            }

            return $locked->fresh(['letterRequest.student', 'letterRequest.batch']);
        });
    }
}
