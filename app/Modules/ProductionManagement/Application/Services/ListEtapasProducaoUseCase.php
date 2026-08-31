<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;

class ListEtapasProducaoUseCase
{
    public function __construct(private EtapaProducaoRepositoryInterface $repository) {}

    public function execute(): array
    {
        return $this->repository->findAllOrdered();
    }
}
