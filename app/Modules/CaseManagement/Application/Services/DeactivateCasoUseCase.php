<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use DomainException;
use Illuminate\Validation\ValidationException;

class DeactivateCasoUseCase
{
    public function __construct(
        private CasoRepositoryInterface $casos,
        private EtapaAlinhadoresParesRepositoryInterface $etapas,
        private TransactionManagerInterface $transactions,
    ) {}

    public function execute(string $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $caso = $this->casos->findById($id);
            if ($caso === null) {
                throw ValidationException::withMessages(['id' => ['Caso clínico não encontrado.']]);
            }

            try {
                $this->casos->update($caso->deactivate());
            } catch (DomainException $exception) {
                throw ValidationException::withMessages(['id' => [$exception->getMessage()]]);
            }
            $this->etapas->deactivateByCasoId($id);
        });
    }
}
