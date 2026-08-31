<?php

namespace App\Modules\DentistManagement\Presentation\Http\Requests;

use App\Modules\DentistManagement\Domain\ValueObjects\DentistaListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDentistasRequest extends FormRequest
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 15, 25, 50, 100])],
        ];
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

    public function page(): int
    {
        return max(1, (int) $this->query('page', 1));
    }

    public function perPage(): int
    {
        $validated = $this->validated();

        return (int) ($validated['per_page'] ?? 15);
    }

    public function normalizedFiltersForResponse(): array
    {
        $filters = $this->filters();

        return [
            'status' => $filters->status,
            'has_clinic' => $filters->clinic,
            'search' => $filters->search,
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
