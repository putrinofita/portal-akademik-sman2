<?php

namespace App\Http\Controllers;

use App\Http\Requests\Skl\UpsertSklRecordRequest;
use App\Models\LetterArchive;
use App\Models\SklRecord;
use App\Models\Student;
use App\Services\SklFoundationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SklController extends Controller
{
    public function __construct(
        private readonly SklFoundationService $sklService,
    ) {}

    public function index(): View
    {
        $students = Student::query()
            ->with(['sklRecord.numberChecker', 'sklRecord.updater'])
            ->orderByRaw("CASE WHEN status = 'graduated' THEN 0 ELSE 1 END")
            ->orderBy('rombel')
            ->orderBy('full_name')
            ->get();

        $summary = [
            'total_students' => $students->count(),
            'census_complete' => SklRecord::query()->where('census_status', 'complete')->count(),
            'identity_mismatch' => SklRecord::query()->where('has_identity_mismatch', true)->count(),
            'print_ready' => SklRecord::query()->where('is_print_ready', true)->count(),
            'dkn_recorded' => SklRecord::query()->whereNotNull('dkn_average')->count(),
        ];

        $recentArchives = LetterArchive::query()
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'letter_number', 'service_type', 'nisn', 'created_at']);

        $checkedSklNumbers = SklRecord::query()
            ->with(['student:id,full_name,nisn', 'numberChecker:id,name'])
            ->whereNotNull('proposed_skl_number')
            ->latest('number_checked_at')
            ->limit(10)
            ->get();

        $identitySources = SklFoundationService::IDENTITY_SOURCES;

        return view('skl.index', compact(
            'students',
            'summary',
            'recentArchives',
            'checkedSklNumbers',
            'identitySources',
        ));
    }

    public function upsert(UpsertSklRecordRequest $request, Student $student): RedirectResponse
    {
        $record = $this->sklService->upsertDraft(
            student: $student,
            data: $request->validated(),
            actor: $request->user(),
        );

        return redirect()
            ->route('skl.index')
            ->with('success', sprintf(
                'Draf SKL untuk %s berhasil diperbarui (sensus: %s, siap cetak: %s).',
                $student->full_name,
                $record->census_status,
                $record->is_print_ready ? 'Ya' : 'Belum',
            ));
    }
}
