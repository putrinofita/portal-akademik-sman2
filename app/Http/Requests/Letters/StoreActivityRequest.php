<?php

namespace App\Http\Requests\Letters;

use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\LetterRequest;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', LetterRequest::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $rules = [
            'purpose_title' => ['required', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'destination_party' => ['nullable', 'string', 'max:255'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];

        if ($this->user()?->hasRole(UserRole::Tu, UserRole::Admin)) {
            $rules['student_id'] = ['required', 'integer', 'exists:students,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Pilih siswa terlebih dahulu.',
            'student_id.exists' => 'Data siswa tidak ditemukan.',
            'purpose_title.required' => 'Nama kegiatan / keperluan wajib diisi.',
            'documents.*.mimes' => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'documents.*.max' => 'Ukuran setiap lampiran maksimal 2 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $student = $this->resolveStudent();

                if ($student === null) {
                    $validator->errors()->add('student_id', 'Akun Anda belum tertaut ke master data siswa.');

                    return;
                }

                if (! $student->canApplyForService(ServiceType::Activity)) {
                    $validator->errors()->add(
                        'student_id',
                        $student->eligibilityMessage(ServiceType::Activity)
                        ?? 'Siswa tidak aktif dan diblokir untuk pengajuan SKSA Kegiatan.',
                    );
                }
            },
        ];
    }

    public function resolveStudent(): ?Student
    {
        $user = $this->user();

        if ($user === null) {
            return null;
        }

        // Prevent student role from spoofing another student's ID
        if ($user->hasRole(UserRole::Student)) {
            return $user->student;
        }

        $studentId = $this->integer('student_id');

        return $studentId > 0 ? Student::query()->find($studentId) : null;
    }
}
