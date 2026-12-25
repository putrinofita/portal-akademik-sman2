<?php

namespace App\Http\Requests\Headmaster;

use App\Models\LetterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class BatchApproveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('approveByHeadmaster', LetterRequest::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'request_ids' => ['required', 'array', 'min:1'],
            'request_ids.*' => ['required', 'integer', 'exists:letter_requests,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request_ids.required' => 'Pilih minimal satu pengajuan untuk di-ACC.',
            'request_ids.min' => 'Pilih minimal satu pengajuan untuk di-ACC.',
        ];
    }
}
