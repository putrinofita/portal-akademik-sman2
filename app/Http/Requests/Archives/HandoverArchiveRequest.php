<?php

namespace App\Http\Requests\Archives;

use App\Models\LetterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class HandoverArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('validateByTu', LetterRequest::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'received_by_name' => ['required', 'string', 'max:255'],
            'handed_over_at' => ['nullable', 'date'],
            'archive_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'received_by_name.required' => 'Nama penerima serah terima wajib diisi.',
            'archive_pdf.mimes' => 'File scan arsip harus berformat PDF.',
            'archive_pdf.max' => 'Ukuran file scan arsip maksimal 5 MB.',
        ];
    }
}
