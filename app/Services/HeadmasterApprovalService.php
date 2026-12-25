<?php

namespace App\Services;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HeadmasterApprovalService
{
    public function __construct(
        private readonly LetterStatusTransitionService $transitions,
    ) {}

    /**
     * Batch approve waiting_headmaster_acc requests inside a single DB transaction.
     *
     * @param  list<int>  $requestIds
     * @return array{approved_count: int, skipped_count: int, tracking_codes: list<string>}
     */
    public function batchApprove(array $requestIds, User $actor, ?string $note = null): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $requestIds)));
        $auditNote = $note !== null && trim($note) !== ''
            ? trim($note)
            : 'Disetujui secara kolektif (batch approval) oleh Kepala Sekolah; menunggu TTE manual di SRIKANDI.';

        return DB::transaction(function () use ($uniqueIds, $actor, $auditNote): array {
            $requests = LetterRequest::query()
                ->whereIn('id', $uniqueIds)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $approved = 0;
            $skipped = 0;
            $codes = [];

            foreach ($requests as $req) {
                if ($req->status !== LetterRequestStatus::WaitingHeadmasterAcc) {
                    $skipped++;

                    continue;
                }

                $this->transitions->transition(
                    $req,
                    LetterRequestStatus::WaitingTte,
                    $actor,
                    $auditNote,
                );

                $approved++;
                $codes[] = $req->tracking_code;
            }

            return [
                'approved_count' => $approved,
                'skipped_count' => $skipped,
                'tracking_codes' => $codes,
            ];
        });
    }
}
