<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use Illuminate\Validation\ValidationException;

class BulkUpdateCasosStatusUseCase
{
    public function __construct(
        private CasoRepositoryInterface $casos,
        private EtapaAlinhadoresParesRepositoryInterface $etapas,
        private TransactionManagerInterface $transactions,
    ) {}

    /** @param array<int, string> $ids */
    public function execute(array $ids, bool $active): int
    {
        return $this->transactions->run(function () use ($ids, $active): int {
            $casos = $this->casos->findByIds($ids);

            if (count($casos) !== count(array_unique($ids))) {
                throw ValidationException::withMessages([
                    'ids' => ['Um ou mais casos selecionados nao foram encontrados.'],
                ]);
            }

            $updated = $this->casos->updateActiveByIds($ids, $active);

            if (! $active) {
                foreach ($ids as $id) {
                    $this->etapas->deactivateByCasoId($id);
                }
            }

            return $updated;
        });
    }
}
