<?php

namespace App\Http\Controllers;

use App\Enums\LetterRequestStatus;
use App\Enums\UserRole;
use App\Http\Requests\Letters\ResubmitActivityRequest;
use App\Http\Requests\Letters\StoreActivityRequest;
use App\Http\Requests\Letters\TransitionLetterRequest;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Services\ActivityLetterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class LetterRequestController extends Controller
{
    public function __construct(
        private readonly ActivityLetterService $activityService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->trim()->toString();
        $scopeFilter = $request->string('scope')->trim()->toString();

        $requests = LetterRequest::query()
            ->with(['student', 'batch', 'archive'])
            ->when(
                $user->hasRole(UserRole::Student),
                fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('user_id', $user->id)),
            )
            ->when(
                LetterRequestStatus::tryFrom($statusFilter) !== null,
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->when($scopeFilter === 'external', function ($q): void {
                $q->whereIn('status', [
                    LetterRequestStatus::WaitingSrikandiNumber->value,
                    LetterRequestStatus::WaitingTte->value,
                ]);
            })
            ->when($scopeFilter === 'internal', function ($q): void {
                $q->whereNotIn('status', [
                    LetterRequestStatus::WaitingSrikandiNumber->value,
                    LetterRequestStatus::WaitingTte->value,
                    LetterRequestStatus::ExcludedInactive->value,
                ]);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statuses = LetterRequestStatus::cases();

        return view('letters.index', compact('requests', 'statuses', 'statusFilter', 'scopeFilter'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LetterRequest::class);

        $user = $request->user();
        $student = $user->hasRole(UserRole::Student) ? $user->student : null;
        $activeStudents = $user->hasRole(UserRole::Tu, UserRole::Admin)
            ? Student::query()->active()->orderBy('full_name')->get()
            : collect();
        $requiredDocuments = $this->activityService->requiredDocuments();

        return view('letters.activity-create', compact('student', 'activeStudents', 'requiredDocuments'));
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $student = $request->resolveStudent();
        abort_if($student === null, 422, 'Data siswa tidak ditemukan.');

        $result = $this->activityService->createOrSubmit(
            student: $student,
            data: $request->validated(),
            uploadedFiles: (array) $request->file('documents', []),
            actor: $request->user(),
        );

        /** @var LetterRequest $letterRequest */
        $letterRequest = $result['request'];

        if (! $result['submitted']) {
            return redirect()
                ->route('letters.show', $letterRequest)
                ->with('missing_documents', array_values($result['missing']))
                ->with('error', 'Pengajuan ditolak sementara (rejected_incomplete) karena dokumen wajib belum lengkap. Lengkapi berkas di bawah lalu kirim ulang.');
        }

        return redirect()
            ->route('letters.show', $letterRequest)
            ->with('success', 'Pengajuan SKSA Kegiatan berhasil dikirim ke antrean verifikasi TU.');
    }

    public function show(LetterRequest $letterRequest): View
    {
        Gate::authorize('view', $letterRequest);

        $letterRequest->load(['student', 'batch', 'attachments.verifier', 'statusLogs.actor', 'archive']);
        $requiredDocuments = $this->activityService->requiredDocuments();
        $missingDocuments = $this->activityService->missingDocuments($letterRequest);
        $attachmentsByType = $letterRequest->attachments->keyBy('doc_type');

        $timelineSteps = [
            ['status' => LetterRequestStatus::Submitted, 'label' => 'Diajukan Siswa'],
            ['status' => LetterRequestStatus::TuValidated, 'label' => 'Tervalidasi TU'],
            ['status' => LetterRequestStatus::WaitingSrikandiNumber, 'label' => 'Menunggu Nomor SRIKANDI'],
            ['status' => LetterRequestStatus::WaitingHeadmasterAcc, 'label' => 'Menunggu ACC Kepala Sekolah'],
            ['status' => LetterRequestStatus::WaitingTte, 'label' => 'Menunggu TTE SRIKANDI'],
            ['status' => LetterRequestStatus::ArchivedReadyPrint, 'label' => 'Diarsipkan & Siap Cetak'],
            ['status' => LetterRequestStatus::Completed, 'label' => 'Selesai / Diserahkan'],
        ];

        return view('letters.show', compact(
            'letterRequest',
            'requiredDocuments',
            'missingDocuments',
            'attachmentsByType',
            'timelineSteps',
        ));
    }

    public function edit(LetterRequest $letterRequest): View
    {
        Gate::authorize('resubmit', $letterRequest);

        $letterRequest->load(['student', 'attachments']);
        $requiredDocuments = $this->activityService->requiredDocuments();
        $missingDocuments = $this->activityService->missingDocuments($letterRequest);
        $attachmentsByType = $letterRequest->attachments->keyBy('doc_type');

        return view('letters.activity-edit', compact(
            'letterRequest',
            'requiredDocuments',
            'missingDocuments',
            'attachmentsByType',
        ));
    }

    public function update(ResubmitActivityRequest $request, LetterRequest $letterRequest): RedirectResponse
    {
        $result = $this->activityService->resubmit(
            request: $letterRequest,
            data: $request->validated(),
            uploadedFiles: (array) $request->file('documents', []),
            actor: $request->user(),
        );

        /** @var LetterRequest $updated */
        $updated = $result['request'];

        if (! $result['submitted']) {
            return redirect()
                ->route('letters.show', $updated)
                ->with('missing_documents', array_values($result['missing']))
                ->with('error', 'Dokumen wajib masih belum lengkap. Pengajuan tetap berstatus rejected_incomplete.');
        }

        return redirect()
            ->route('letters.show', $updated)
            ->with('success', 'Perbaikan dokumen lengkap. Pengajuan berhasil dikirim ulang ke antrean TU.');
    }

    public function transition(TransitionLetterRequest $request, LetterRequest $letterRequest): RedirectResponse
    {
        $target = LetterRequestStatus::from($request->validated('target_status'));

        try {
            $this->activityService->advanceWorkflow(
                request: $letterRequest,
                targetStatus: $target,
                actor: $request->user(),
                note: $request->validated('note'),
                srikandiNumber: $request->validated('srikandi_number'),
                receivedByName: $request->validated('received_by_name'),
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('letters.show', $letterRequest)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('letters.show', $letterRequest)
            ->with('success', sprintf('Status berhasil diperbarui menjadi: %s (%s).', $target->label(), $target->scopeLabel()));
    }
}
