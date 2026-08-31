<?php

namespace App\Modules\ProductionManagement\Application\DTOs;

readonly class SaveEtapaProducaoDTO
{
    public function __construct(public string $nome) {}
}
