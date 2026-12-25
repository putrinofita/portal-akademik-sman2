<?php

namespace App\Services;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LetterStatusTransitionService
{
    /**
     * Atomically transition a LetterRequest status and append an audit log entry.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function transition(
        LetterRequest $request,
        LetterRequestStatus $targetStatus,
        ?User $actor = null,
        ?string $note = null,
        array $attributes = [],
    ): LetterRequest {
        return DB::transaction(function () use ($request, $targetStatus, $actor, $note, $attributes) {
            /** @var LetterRequest $locked */
            $locked = LetterRequest::query()->lockForUpdate()->findOrFail($request->getKey());
            $currentStatus = $locked->status;

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new InvalidArgumentException(sprintf(
                    'Transisi status tidak valid dari [%s] ke [%s].',
                    $currentStatus->value,
                    $targetStatus->value,
                ));
            }

            $timestampColumn = $this->timestampColumnFor($targetStatus);
            $payload = array_merge($attributes, [
                'status' => $targetStatus,
            ]);

            if ($timestampColumn !== null && ! array_key_exists($timestampColumn, $payload)) {
                $payload[$timestampColumn] = now();
            }

            $locked->fill($payload);
            $locked->save();

            LetterStatusLog::query()->create([
                'letter_request_id' => $locked->getKey(),
                'from_status' => $currentStatus->value,
                'to_status' => $targetStatus->value,
                'actor_id' => $actor?->getKey(),
                'note' => $note,
                'created_at' => now(),
            ]);

            return $locked->fresh(['student', 'batch', 'statusLogs', 'archive']);
        });
    }

    private function timestampColumnFor(LetterRequestStatus $status): ?string
    {
        return match ($status) {
            LetterRequestStatus::Submitted => 'submitted_at',
            LetterRequestStatus::TuValidated => 'tu_validated_at',
            LetterRequestStatus::WaitingSrikandiNumber => 'srikandi_requested_at',
            LetterRequestStatus::WaitingTte => 'headmaster_approved_at',
            LetterRequestStatus::ArchivedReadyPrint => 'archived_at',
            LetterRequestStatus::Completed => 'completed_at',
            default => null,
        };
    }
}
