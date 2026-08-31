<?php

namespace App\Modules\DentistManagement\Application\Services;

use App\Modules\DentistManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use Illuminate\Validation\ValidationException;

class DeactivateDentistaUseCase
{
    public function __construct(private DentistaRepositoryInterface $dentistas, private ContatoDentistaRepositoryInterface $contatos, private TransactionManagerInterface $transactions) {}

    public function execute(string $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $dentista = $this->dentistas->findById($id);
            if ($dentista === null) {
                throw ValidationException::withMessages(['id' => ['Dentista não encontrado.']]);
            }
            if (! $dentista->isActive()) {
                throw ValidationException::withMessages(['id' => ['Este dentista já está desativado.']]);
            }
            $this->dentistas->update($dentista->deactivate());
            $this->contatos->deactivateByDentistaId($id);
        });
    }
}
