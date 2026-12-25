<?php

namespace App\Http\Requests\Letters;

use App\Enums\ServiceType;
use App\Models\LetterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ResubmitActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var LetterRequest|null $letterRequest */
        $letterRequest = $this->route('letterRequest');

        return $user !== null
            && $letterRequest !== null
            && Gate::forUser($user)->allows('resubmit', $letterRequest);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'purpose_title' => ['required', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'destination_party' => ['nullable', 'string', 'max:255'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purpose_title.required' => 'Nama kegiatan / keperluan wajib diisi.',
            'documents.*.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'documents.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var LetterRequest|null $letterRequest */
                $letterRequest = $this->route('letterRequest');
                $student = $letterRequest?->student;

                if ($student === null || ! $student->canApplyForService(ServiceType::Activity)) {
                    $validator->errors()->add(
                        'purpose_title',
                        $student?->eligibilityMessage(ServiceType::Activity)
                        ?? 'Status siswa tidak memenuhi syarat pengajuan SKSA Kegiatan.',
                    );
                }
            },
        ];
    }
}
