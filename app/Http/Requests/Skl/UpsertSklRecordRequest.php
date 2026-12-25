<?php

namespace App\Http\Requests\Skl;

use App\Enums\UserRole;
use App\Services\SklFoundationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSklRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(
            UserRole::Curriculum,
            UserRole::Tu,
            UserRole::Operator,
            UserRole::Admin,
        ) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'school_year' => ['required', 'string', 'max:20'],
            'has_kk' => ['nullable', 'boolean'],
            'has_ktp_parent' => ['nullable', 'boolean'],
            'has_diploma_smp' => ['nullable', 'boolean'],
            'has_rapor' => ['nullable', 'boolean'],
            'has_identity_mismatch' => ['nullable', 'boolean'],
            'mismatch_sources' => ['nullable', 'array'],
            'mismatch_sources.*' => [Rule::in(array_keys(SklFoundationService::IDENTITY_SOURCES))],
            'mismatch_note' => ['nullable', 'string', 'max:1000'],
            'dkn_average' => ['nullable', 'numeric', 'between:0,100'],
            'dkn_status' => ['nullable', Rule::in(['draft', 'verified'])],
            'proposed_skl_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
