<?php

namespace App\Modules\CaseManagement\Presentation\Http\Requests;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCasosRequest extends FormRequest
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
                CasoListFilters::STATUS_ALL,
                CasoListFilters::STATUS_ACTIVE,
                CasoListFilters::STATUS_INACTIVE,
            ])],
            'due' => ['nullable', Rule::in([
                CasoListFilters::DUE_ALL,
                CasoListFilters::DUE_OVERDUE,
                CasoListFilters::DUE_UPCOMING,
                CasoListFilters::DUE_NO_DATE,
            ])],
            'payment' => ['nullable', Rule::in(array_map(
                static fn (FormaPagamento $item): string => $item->value,
                FormaPagamento::cases(),
            ))],
            'search' => ['nullable', 'string', 'min:2', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 15, 25, 50, 100])],
        ];
    }

    public function filters(): CasoListFilters
    {
        $validated = $this->validated();

        return new CasoListFilters(
            status: $validated['status'] ?? CasoListFilters::STATUS_ACTIVE,
            due: $validated['due'] ?? CasoListFilters::DUE_ALL,
            payment: $validated['payment'] ?? null,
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
            'due' => $filters->due,
            'payment' => $filters->payment,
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
