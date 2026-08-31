<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\ProductionManagement\Application\DTOs\SaveEtapaProducaoDTO;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;

class CreateEtapaProducaoUseCase
{
    public function __construct(private EtapaProducaoRepositoryInterface $repository) {}

    public function execute(SaveEtapaProducaoDTO $dto): EtapaProducao
    {
        return $this->repository->save(new EtapaProducao($dto->nome, $this->repository->nextIndex()));
    }
}
