<?php

namespace App\Modules\CaseManagement\Presentation\Http\Requests;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportCasosRequest extends FormRequest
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
            'ids' => ['nullable', 'array', 'max:100'],
            'ids.*' => ['uuid', 'distinct'],
        ];
    }

    public function exportFormat(): string
    {
        return $this->validated('format');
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
