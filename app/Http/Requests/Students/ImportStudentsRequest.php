<?php

namespace App\Http\Requests\Students;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('import', Student::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $allowDemo = (bool) config('portal.demo_mode') && $this->boolean('use_demo_sample');

        if ($allowDemo) {
            return [
                'use_demo_sample' => ['required', 'boolean'],
            ];
        }

        return [
            'file' => [
                'required',
                'file',
                'max:5120',
                'mimes:csv,txt,xlsx',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file CSV atau XLSX terlebih dahulu.',
            'file.file' => 'Unggahan harus berupa file yang valid.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.mimes' => 'Format file harus CSV atau XLSX.',
        ];
    }

    public function shouldUseDemoSample(): bool
    {
        return (bool) config('portal.demo_mode') && $this->boolean('use_demo_sample');
    }
}
