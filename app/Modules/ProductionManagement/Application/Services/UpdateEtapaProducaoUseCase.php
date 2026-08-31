<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\ProductionManagement\Application\DTOs\SaveEtapaProducaoDTO;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use Illuminate\Validation\ValidationException;

class UpdateEtapaProducaoUseCase
{
    public function __construct(private EtapaProducaoRepositoryInterface $repository) {}

    public function execute(string $id, SaveEtapaProducaoDTO $dto): void
    {
        $etapa = $this->repository->findById($id);
        if ($etapa === null) {
            throw ValidationException::withMessages(['id' => 'Etapa de produção não encontrada.']);
        }

        $this->repository->update($etapa->rename($dto->nome));
    }
}
