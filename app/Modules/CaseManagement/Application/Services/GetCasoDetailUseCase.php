<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use Illuminate\Validation\ValidationException;

class GetCasoDetailUseCase
{
    public function __construct(
        private CasoRepositoryInterface $casos,
        private EtapaAlinhadoresParesRepositoryInterface $etapas,
    ) {}

    public function execute(string $id): array
    {
        $caso = $this->casos->findById($id);
        if ($caso === null) {
            throw ValidationException::withMessages(['id' => ['Caso clínico não encontrado.']]);
        }

        return ['caso' => $caso, 'etapas' => $this->etapas->findByCasoId($id)];
    }
}
