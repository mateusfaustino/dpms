<?php

namespace App\Modules\PatientManagement\Presentation\Http\Requests;

use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportPacientesRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $search = $this->query('search');

        if (is_string($search)) {
            $this->merge([
                'search' => $this->nullableTrimmed($search),
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx'])],
            'status' => ['nullable', Rule::in([
                PacienteListFilters::STATUS_ALL,
                PacienteListFilters::STATUS_ACTIVE,
                PacienteListFilters::STATUS_INACTIVE,
            ])],
            'has_clinical_case' => ['nullable', Rule::in([
                PacienteListFilters::CLINICAL_CASE_ALL,
                PacienteListFilters::CLINICAL_CASE_YES,
                PacienteListFilters::CLINICAL_CASE_NO,
            ])],
            'address_completeness' => ['nullable', Rule::in([
                PacienteListFilters::ADDRESS_ALL,
                PacienteListFilters::ADDRESS_COMPLETE,
                PacienteListFilters::ADDRESS_INCOMPLETE,
            ])],
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
            'ids' => ['nullable', 'array', 'max:100'],
            'ids.*' => ['uuid', 'distinct'],
        ];
    }

    public function exportFormat(): string
    {
        return $this->validated('format');
    }

    public function filters(): PacienteListFilters
    {
        $validated = $this->validated();

        return new PacienteListFilters(
            status: $validated['status'] ?? PacienteListFilters::STATUS_ACTIVE,
            clinicalCase: $validated['has_clinical_case'] ?? PacienteListFilters::CLINICAL_CASE_ALL,
            addressCompleteness: $validated['address_completeness'] ?? PacienteListFilters::ADDRESS_ALL,
            search: $this->nullableTrimmed($validated['search'] ?? null),
        );
    }

    /**
     * @return array<int, string>|null
     */
    public function selectedIds(): ?array
    {
        $ids = $this->validated('ids');

        return $ids === null ? null : array_values($ids);
    }

    private function nullableTrimmed(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
