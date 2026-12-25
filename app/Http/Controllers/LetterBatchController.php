<?php

namespace App\Http\Controllers;

use App\Enums\LetterRequestStatus;
use App\Http\Requests\Batches\RecordSrikandiNumbersRequest;
use App\Http\Requests\Batches\StoreBatchRequest;
use App\Models\LetterBatch;
use App\Models\Student;
use App\Services\CollectiveBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterBatchController extends Controller
{
    public function __construct(
        private readonly CollectiveBatchService $batchService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', LetterBatch::class);

        $batches = LetterBatch::query()
            ->with('creator')
            ->withCount([
                'requests',
                'requests as eligible_count' => fn ($q) => $q->where('status', '!=', LetterRequestStatus::ExcludedInactive->value),
                'requests as excluded_count' => fn ($q) => $q->where('status', LetterRequestStatus::ExcludedInactive->value),
                'requests as numbered_count' => fn ($q) => $q->whereNotNull('srikandi_number'),
            ])
            ->latest('id')
            ->paginate(15);

        return view('batches.index', compact('batches'));
    }

    public function create(): View
    {
        Gate::authorize('manage', LetterBatch::class);

        $students = Student::query()
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('rombel')
            ->orderBy('full_name')
            ->get();

        return view('batches.create', compact('students'));
    }

    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $result = $this->batchService->createBatch(
            data: $request->validated(),
            studentIds: $request->validated('student_ids'),
            actor: $request->user(),
        );

        /** @var LetterBatch $batch */
        $batch = $result['batch'];

        $message = sprintf(
            'Batch %s berhasil dibuat: %d siswa aktif masuk antrean, %d siswa otomatis dikecualikan (excluded_inactive).',
            $batch->batch_code,
            $result['included_count'],
            $result['excluded_count'],
        );

        $flashKey = $result['excluded_count'] > 0 ? 'warning' : 'success';

        return redirect()
            ->route('batches.show', $batch)
            ->with($flashKey, $message);
    }

    public function show(LetterBatch $batch): View
    {
        Gate::authorize('view', $batch);

        $batch->load(['creator', 'requests.student', 'requests.statusLogs']);

        $eligibleRequests = $batch->requests
            ->where('status', '!=', LetterRequestStatus::ExcludedInactive)
            ->sortBy(fn ($r) => ($r->student->rombel ?? '').'|'.($r->student->full_name ?? ''))
            ->values();

        $excludedRequests = $batch->requests
            ->where('status', LetterRequestStatus::ExcludedInactive)
            ->sortBy(fn ($r) => ($r->student->rombel ?? '').'|'.($r->student->full_name ?? ''))
            ->values();

        return view('batches.show', compact('batch', 'eligibleRequests', 'excludedRequests'));
    }

    public function export(LetterBatch $batch, string $format): StreamedResponse|RedirectResponse
    {
        Gate::authorize('manage', $batch);

        if (! in_array($format, ['csv', 'xlsx'], true)) {
            abort(404, 'Format ekspor tidak didukung.');
        }

        try {
            $exported = $this->batchService->exportBatch($batch, $format, request()->user());
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('batches.show', $batch)
                ->with('error', $e->getMessage());
        }

        return Storage::disk('local')->download(
            $exported['relative_path'],
            $exported['filename'],
            [
                'Content-Type' => $exported['content_type'],
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function storeSrikandiNumbers(RecordSrikandiNumbersRequest $request, LetterBatch $batch): RedirectResponse
    {
        $result = $this->batchService->recordSrikandiNumbers(
            batch: $batch,
            numbersByRequestId: $request->validated('numbers'),
            actor: $request->user(),
        );

        return redirect()
            ->route('batches.show', $batch)
            ->with('success', sprintf(
                'Pencatatan nomor surat selesai: %d item diperbarui, %d item dilewati.',
                $result['updated_count'],
                $result['skipped_count'],
            ));
    }
}
