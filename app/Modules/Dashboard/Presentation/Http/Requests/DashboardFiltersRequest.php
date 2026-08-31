<?php

namespace App\Modules\Dashboard\Presentation\Http\Requests;

use App\Modules\Dashboard\Application\DTOs\DashboardFiltersDTO;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardFiltersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['today', '7_days', 'current_month', 'previous_month', 'custom'])],
            'start' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'end' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:start'],
            'dentist_id' => ['nullable', 'uuid'],
            'clinic_id' => ['nullable', 'uuid'],
            'treatment' => ['nullable', 'string', 'max:120'],
            'production_status' => ['nullable', Rule::in(['not_started', 'in_production', 'completed'])],
            'deadline_status' => ['nullable', Rule::in(['overdue', 'due_soon', 'on_time'])],
            'production_stage_id' => ['nullable', 'uuid'],
            'stalled_hours' => ['nullable', 'integer', Rule::in([24, 48, 72])],
            'ranking_limit' => ['nullable', 'integer', Rule::in([5, 10, 20])],
        ];
    }

    public function toDTO(): DashboardFiltersDTO
    {
        $timezone = new DateTimeZone((string) config('app.business_timezone'));
        $now = new DateTimeImmutable('now', $timezone);
        $period = $this->validated('period') ?? 'current_month';
        [$start, $end] = match ($period) {
            'today' => [$now->setTime(0, 0), $now->setTime(23, 59, 59)],
            '7_days' => [$now->modify('-6 days')->setTime(0, 0), $now->setTime(23, 59, 59)],
            'previous_month' => [
                $now->modify('first day of previous month')->setTime(0, 0),
                $now->modify('last day of previous month')->setTime(23, 59, 59),
            ],
            'custom' => [
                new DateTimeImmutable($this->validated('start').' 00:00:00', $timezone),
                new DateTimeImmutable($this->validated('end').' 23:59:59', $timezone),
            ],
            default => [
                $now->modify('first day of this month')->setTime(0, 0),
                $now->setTime(23, 59, 59),
            ],
        };

        return new DashboardFiltersDTO(
            start: $start,
            end: $end,
            period: $period,
            dentistId: $this->nullableString('dentist_id'),
            clinicId: $this->nullableString('clinic_id'),
            treatment: $this->nullableString('treatment'),
            productionStatus: $this->nullableString('production_status'),
            deadlineStatus: $this->nullableString('deadline_status'),
            productionStageId: $this->nullableString('production_stage_id'),
            stalledHours: (int) ($this->validated('stalled_hours') ?? 48),
            rankingLimit: (int) ($this->validated('ranking_limit') ?? 5),
        );
    }

    private function nullableString(string $key): ?string
    {
        $value = $this->validated($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
