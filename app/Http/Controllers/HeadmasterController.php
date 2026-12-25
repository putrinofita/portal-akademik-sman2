<?php

namespace App\Http\Controllers;

use App\Enums\LetterRequestStatus;
use App\Http\Requests\Headmaster\BatchApproveRequest;
use App\Models\LetterRequest;
use App\Services\HeadmasterApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HeadmasterController extends Controller
{
    public function __construct(
        private readonly HeadmasterApprovalService $approvalService,
    ) {}

    public function index(Request $request): View
    {
        $slaHours = (int) config('portal.headmaster_sla_hours', 48);

        $waitingApproval = LetterRequest::query()
            ->with(['student', 'batch'])
            ->where('status', LetterRequestStatus::WaitingHeadmasterAcc->value)
            ->orderBy('srikandi_requested_at')
            ->get();

        $slaBreachedCount = $waitingApproval
            ->filter(fn (LetterRequest $r) => $r->isHeadmasterSlaBreached($slaHours))
            ->count();

        $recentlyApproved = LetterRequest::query()
            ->with(['student', 'batch'])
            ->whereNotNull('headmaster_approved_at')
            ->latest('headmaster_approved_at')
            ->limit(10)
            ->get();

        $unreadReminders = $request->user()
            ->unreadNotifications()
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.headmaster', compact(
            'waitingApproval',
            'slaHours',
            'slaBreachedCount',
            'recentlyApproved',
            'unreadReminders',
        ));
    }

    public function batchApprove(BatchApproveRequest $request): RedirectResponse
    {
        $result = $this->approvalService->batchApprove(
            requestIds: $request->validated('request_ids'),
            actor: $request->user(),
            note: $request->validated('note'),
        );

        if ($result['approved_count'] === 0) {
            return redirect()
                ->route('headmaster.dashboard')
                ->with('warning', 'Tidak ada pengajuan dalam status menunggu ACC yang diproses.');
        }

        return redirect()
            ->route('headmaster.dashboard')
            ->with('success', sprintf(
                'Batch approval berhasil: %d pengajuan disetujui ke tahap Menunggu TTE SRIKANDI (%s), %d dilewati.',
                $result['approved_count'],
                implode(', ', $result['tracking_codes']),
                $result['skipped_count'],
            ));
    }

    public function markRemindersRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('headmaster.dashboard')
            ->with('success', 'Seluruh pengingat SLA telah ditandai sudah dibaca.');
    }
}
