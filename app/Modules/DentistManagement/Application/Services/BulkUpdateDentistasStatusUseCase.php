<?php

namespace App\Modules\DentistManagement\Application\Services;

use App\Modules\DentistManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use Illuminate\Validation\ValidationException;

class BulkUpdateDentistasStatusUseCase
{
    public function __construct(
        private DentistaRepositoryInterface $dentistas,
        private ContatoDentistaRepositoryInterface $contatos,
        private TransactionManagerInterface $transactions,
    ) {}

    /** @param array<int, string> $ids */
    public function execute(array $ids, bool $active): int
    {
        return $this->transactions->run(function () use ($ids, $active): int {
            $dentistas = $this->dentistas->findByIds($ids);

            if (count($dentistas) !== count(array_unique($ids))) {
                throw ValidationException::withMessages([
                    'ids' => ['Um ou mais dentistas selecionados nao foram encontrados.'],
                ]);
            }

            $updated = $this->dentistas->updateActiveByIds($ids, $active);

            if (! $active) {
                foreach ($ids as $id) {
                    $this->contatos->deactivateByDentistaId($id);
                }
            }

            return $updated;
        });
    }
}
