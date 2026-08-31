<?php

namespace App\Modules\Dashboard\Application\DTOs;

use DateTimeImmutable;

readonly class DashboardFiltersDTO
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public string $period,
        public ?string $dentistId = null,
        public ?string $clinicId = null,
        public ?string $treatment = null,
        public ?string $productionStatus = null,
        public ?string $deadlineStatus = null,
        public ?string $productionStageId = null,
        public int $stalledHours = 48,
        public int $rankingLimit = 5,
    ) {}
}
