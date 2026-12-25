<?php

namespace App\Http\Requests\Batches;

use App\Enums\ServiceType;
use App\Models\LetterBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('manage', LetterBatch::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'service_type' => ['required', Rule::in(ServiceType::collectiveValues())],
            'period_label' => ['required', 'string', 'max:120'],
            'deadline_at' => ['nullable', 'date'],
            'destination_party' => ['nullable', 'string', 'max:255'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'exists:students,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_type.required' => 'Pilih jenis layanan batch (PKH atau PIP).',
            'service_type.in' => 'Jenis layanan batch harus PKH atau PIP.',
            'period_label.required' => 'Periode / jadwal batch wajib diisi.',
            'student_ids.required' => 'Pilih minimal satu siswa untuk dimasukkan ke batch.',
            'student_ids.min' => 'Pilih minimal satu siswa untuk dimasukkan ke batch.',
        ];
    }
}
