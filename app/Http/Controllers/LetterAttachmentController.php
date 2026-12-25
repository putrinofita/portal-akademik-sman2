<?php

namespace App\Http\Controllers;

use App\Models\LetterAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterAttachmentController extends Controller
{
    public function download(LetterAttachment $attachment): StreamedResponse
    {
        Gate::authorize('download', $attachment);
        abort_unless($attachment->disk === 'local', 403, 'Akses penyimpanan tidak diizinkan.');

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404, 'File lampiran tidak ditemukan.');

        $downloadName = str_replace(['"', "\r", "\n"], '', basename($attachment->original_name));

        return $disk->download($attachment->path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
