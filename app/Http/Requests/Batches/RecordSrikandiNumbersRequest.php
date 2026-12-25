<?php

namespace App\Http\Requests\Batches;

use App\Models\LetterBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RecordSrikandiNumbersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('manage', LetterBatch::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'numbers' => ['required', 'array'],
            'numbers.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'numbers.required' => 'Isikan minimal satu nomor surat SRIKANDI.',
            'numbers.*.max' => 'Nomor surat SRIKANDI maksimal 100 karakter.',
        ];
    }
}
