<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use DomainException;
use Illuminate\Validation\ValidationException;

class DeactivateEtapaProducaoUseCase
{
    public function __construct(private EtapaProducaoRepositoryInterface $repository) {}

    public function execute(string $id): void
    {
        $etapa = $this->repository->findById($id);
        if ($etapa === null) {
            throw ValidationException::withMessages(['id' => 'Etapa de produção não encontrada.']);
        }

        try {
            $this->repository->update($etapa->deactivate());
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['id' => $exception->getMessage()]);
        }
    }
}
