<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Http\Requests\Archives\HandoverArchiveRequest;
use App\Models\LetterArchive;
use App\Models\LetterRequest;
use App\Services\LetterArchiveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterArchiveController extends Controller
{
    public function __construct(
        private readonly LetterArchiveService $archiveService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LetterRequest::class);

        $search = $request->string('q')->trim()->toString();
        $serviceType = $request->string('service_type')->trim()->toString();
        $handover = $request->string('handover')->trim()->toString();

        $archives = LetterArchive::query()
            ->with(['letterRequest.student', 'letterRequest.batch'])
            ->when(
                ServiceType::tryFrom($serviceType) !== null,
                fn ($q) => $q->where('service_type', $serviceType),
            )
            ->when($handover === 'pending', fn ($q) => $q->whereNull('handed_over_at'))
            ->when($handover === 'completed', fn ($q) => $q->whereNotNull('handed_over_at'))
            ->when($search !== '', function ($q) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $pattern = "%{$escaped}%";
                $q->where(function ($nested) use ($pattern): void {
                    $nested->where('letter_number', 'like', $pattern)
                        ->orWhere('nisn', 'like', $pattern)
                        ->orWhere('activity_name', 'like', $pattern)
                        ->orWhere('received_by_name', 'like', $pattern);
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $serviceTypes = ServiceType::cases();

        return view('archives.index', compact('archives', 'serviceTypes', 'search', 'serviceType', 'handover'));
    }

    public function show(LetterArchive $archive): View
    {
        Gate::authorize('viewAny', LetterRequest::class);

        $archive->load(['letterRequest.student', 'letterRequest.batch', 'letterRequest.statusLogs.actor']);

        return view('archives.show', compact('archive'));
    }

    public function print(LetterArchive $archive): View
    {
        Gate::authorize('viewAny', LetterRequest::class);

        $archive->load(['letterRequest.student', 'letterRequest.batch']);

        return view('archives.print', compact('archive'));
    }

    public function handover(HandoverArchiveRequest $request, LetterArchive $archive): RedirectResponse
    {
        $updated = $this->archiveService->recordHandover(
            archive: $archive,
            receivedByName: $request->validated('received_by_name'),
            handedOverAt: $request->validated('handed_over_at'),
            signedPdf: $request->file('archive_pdf'),
            actor: $request->user(),
        );

        return redirect()
            ->route('archives.show', $updated)
            ->with('success', sprintf(
                'Serah terima dokumen %s berhasil dicatat untuk penerima: %s.',
                $updated->letter_number,
                $updated->received_by_name,
            ));
    }

    public function downloadPdf(LetterArchive $archive): StreamedResponse
    {
        Gate::authorize('viewAny', LetterRequest::class);

        abort_unless($archive->archive_pdf_path !== null, 404, 'File scan arsip PDF belum diunggah.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($archive->archive_pdf_path), 404, 'File scan arsip PDF tidak ditemukan.');

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $archive->letter_number).'.pdf';

        return $disk->download($archive->archive_pdf_path, $safeName, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
