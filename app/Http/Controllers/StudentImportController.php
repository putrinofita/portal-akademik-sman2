<?php

namespace App\Http\Controllers;

use App\Http\Requests\Students\ImportStudentsRequest;
use App\Models\Student;
use App\Models\StudentImportLog;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentImportController extends Controller
{
    public function __construct(
        private readonly StudentImportService $importService,
    ) {}

    public function create(): View
    {
        Gate::authorize('import', Student::class);

        $logs = StudentImportLog::query()
            ->with('importer')
            ->latest('id')
            ->paginate(10);

        $requiredHeaders = StudentImportService::REQUIRED_HEADERS;
        $demoSampleAvailable = (bool) config('portal.demo_mode') && is_file(storage_path('app/demo/students_sample.csv'));

        return view('students.import', compact('logs', 'requiredHeaders', 'demoSampleAvailable'));
    }

    public function store(ImportStudentsRequest $request): RedirectResponse
    {
        $log = $request->shouldUseDemoSample()
            ? $this->importService->importFromDemoSample($request->user())
            : $this->importService->importFromUploadedFile($request->file('file'), $request->user());

        $message = sprintf(
            'Impor %s selesai (%s): %d baru, %d diperbarui, %d gagal dari %d baris.',
            $log->source_name,
            $log->statusLabel(),
            $log->inserted_count,
            $log->updated_count,
            $log->failed_count,
            $log->total_rows,
        );

        $flashKey = $log->status === 'failed' ? 'error' : ($log->failed_count > 0 ? 'warning' : 'success');

        return redirect()
            ->route('students.imports.show', $log)
            ->with($flashKey, $message);
    }

    public function show(StudentImportLog $importLog): View
    {
        Gate::authorize('import', Student::class);

        $importLog->load('importer');

        return view('students.import-show', compact('importLog'));
    }

    public function downloadSample(): BinaryFileResponse
    {
        Gate::authorize('import', Student::class);

        abort_unless((bool) config('portal.demo_mode'), 404);

        $path = storage_path('app/demo/students_sample.csv');
        abort_unless(is_file($path), 404, 'File sampel CSV tidak ditemukan.');

        return response()->download($path, 'students_sample.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
