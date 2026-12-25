<?php

namespace App\Http\Requests\Students;

use App\Enums\ServiceType;
use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SearchStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('viewAny', Student::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StudentStatus::values())],
            'service_type' => ['nullable', Rule::in(ServiceType::values())],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
