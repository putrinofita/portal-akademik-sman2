<?php

namespace App\Http\Requests\Letters;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransitionLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var LetterRequest|null $letterRequest */
        $letterRequest = $this->route('letterRequest');

        if ($user === null || $letterRequest === null) {
            return false;
        }

        $target = LetterRequestStatus::tryFrom((string) $this->input('target_status'));

        if ($target === LetterRequestStatus::WaitingTte) {
            return Gate::forUser($user)->allows('approveByHeadmaster', $letterRequest);
        }

        return Gate::forUser($user)->allows('validateByTu', $letterRequest);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var LetterRequest|null $letterRequest */
        $letterRequest = $this->route('letterRequest');
        $target = $this->input('target_status');

        $rules = [
            'target_status' => ['required', Rule::in(LetterRequestStatus::values())],
            'note' => ['nullable', 'string', 'max:1000'],
            'srikandi_number' => ['nullable', 'string', 'max:100'],
            'received_by_name' => ['nullable', 'string', 'max:255'],
        ];

        if ($target === LetterRequestStatus::WaitingHeadmasterAcc->value) {
            $rules['srikandi_number'] = [
                'required',
                'string',
                'max:100',
                Rule::unique('letter_requests', 'srikandi_number')->ignore($letterRequest?->id),
            ];
        }

        if ($target === LetterRequestStatus::Completed->value) {
            $rules['received_by_name'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_status.required' => 'Status tujuan wajib dipilih.',
            'srikandi_number.required' => 'Nomor surat dari SRIKANDI wajib diisi.',
            'srikandi_number.unique' => 'Nomor surat SRIKANDI tersebut sudah digunakan pada pengajuan lain.',
            'received_by_name.required' => 'Nama penerima serah terima wajib diisi.',
        ];
    }
}
