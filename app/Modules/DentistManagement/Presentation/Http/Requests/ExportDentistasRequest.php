<?php

namespace App\Modules\DentistManagement\Presentation\Http\Requests;

use App\Modules\DentistManagement\Domain\ValueObjects\DentistaListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportDentistasRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $search = $this->query('search');

        if (is_string($search)) {
            $this->merge(['search' => $this->nullableTrimmed($search)]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in(['csv', 'xlsx'])],
            'status' => ['nullable', Rule::in([
                DentistaListFilters::STATUS_ALL,
                DentistaListFilters::STATUS_ACTIVE,
                DentistaListFilters::STATUS_INACTIVE,
            ])],
            'has_clinic' => ['nullable', Rule::in([
                DentistaListFilters::CLINIC_ALL,
                DentistaListFilters::CLINIC_YES,
                DentistaListFilters::CLINIC_NO,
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

    public function filters(): DentistaListFilters
    {
        $validated = $this->validated();

        return new DentistaListFilters(
            status: $validated['status'] ?? DentistaListFilters::STATUS_ACTIVE,
            clinic: $validated['has_clinic'] ?? DentistaListFilters::CLINIC_ALL,
            search: $this->nullableTrimmed($validated['search'] ?? null),
        );
    }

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
