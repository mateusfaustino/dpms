<?php

namespace App\Modules\ProductionManagement\Application\DTOs;

use DateTimeImmutable;

readonly class AdvanceProductionLineDTO
{
    public function __construct(
        public string $etapaAlinhadorId,
        public DateTimeImmutable $concluidoEm,
        public DateTimeImmutable $proximoIniciadoEm,
    ) {}
}
