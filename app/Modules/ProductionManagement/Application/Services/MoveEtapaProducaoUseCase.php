<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use Illuminate\Validation\ValidationException;

class MoveEtapaProducaoUseCase
{
    public function __construct(private EtapaProducaoRepositoryInterface $repository) {}

    public function execute(string $id, string $direction): void
    {
        $etapas = $this->repository->findAllOrdered();
        $position = array_search($id, array_map(static fn ($etapa) => $etapa->getId(), $etapas), true);

        if ($position === false) {
            throw ValidationException::withMessages(['id' => 'Etapa de produção não encontrada.']);
        }

        $target = $direction === 'up' ? $position - 1 : $position + 1;
        if (! isset($etapas[$target])) {
            throw ValidationException::withMessages(['direction' => 'A etapa já está no limite dessa ordem.']);
        }

        [$etapas[$position], $etapas[$target]] = [$etapas[$target], $etapas[$position]];
        foreach ($etapas as $index => $etapa) {
            $etapa->reorder($index + 1);
        }

        $this->repository->updateOrder($etapas);
    }
}
