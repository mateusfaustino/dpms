<?php

namespace App\Modules\CaseManagement\Application\DTOs;

use DateTimeImmutable;

readonly class EtapaAlinhadoresParesDTO
{
    public function __construct(
        public int $etapa,
        public DateTimeImmutable $prazoSaida,
        public ?DateTimeImmutable $dataSaida = null,
    ) {}
}
