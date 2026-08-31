<?php

namespace App\Modules\PatientManagement\Presentation\Http\Requests;

use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPacientesRequest extends FormRequest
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
            'sort' => ['nullable', Rule::in([
                PacienteListFilters::SORT_NAME,
                PacienteListFilters::SORT_BIRTH_DATE,
                PacienteListFilters::SORT_CREATED_AT,
                PacienteListFilters::SORT_UPDATED_AT,
            ])],
            'direction' => ['nullable', Rule::in([
                PacienteListFilters::DIRECTION_ASC,
                PacienteListFilters::DIRECTION_DESC,
            ])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 15, 25, 50, 100])],
        ];
    }

    public function filters(): PacienteListFilters
    {
        $validated = $this->validated();

        return new PacienteListFilters(
            status: $validated['status'] ?? PacienteListFilters::STATUS_ACTIVE,
            clinicalCase: $validated['has_clinical_case'] ?? PacienteListFilters::CLINICAL_CASE_ALL,
            addressCompleteness: $validated['address_completeness'] ?? PacienteListFilters::ADDRESS_ALL,
            search: $this->nullableTrimmed($validated['search'] ?? null),
            sort: $validated['sort'] ?? PacienteListFilters::SORT_NAME,
            direction: $validated['direction'] ?? PacienteListFilters::DIRECTION_ASC,
        );
    }

    public function page(): int
    {
        return max(1, (int) $this->query('page', 1));
    }

    public function perPage(): int
    {
        $validated = $this->validated();

        return (int) ($validated['per_page'] ?? 15);
    }

    /**
     * @return array{status: string, has_clinical_case: string, address_completeness: string, search: ?string, sort: string, direction: string}
     */
    public function normalizedFiltersForResponse(): array
    {
        $filters = $this->filters();

        return [
            'status' => $filters->status,
            'has_clinical_case' => $filters->clinicalCase,
            'address_completeness' => $filters->addressCompleteness,
            'search' => $filters->search,
            'sort' => $filters->sort,
            'direction' => $filters->direction,
        ];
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
