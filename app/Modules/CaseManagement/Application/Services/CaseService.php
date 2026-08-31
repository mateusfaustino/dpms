<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\CaseManagement\Application\DTOs\SaveCasoDTO;
use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;

class CaseService
{
    public function __construct(
        private CasoRepositoryInterface $casos,
        private EtapaAlinhadoresParesRepositoryInterface $etapas,
        private DentistaRepositoryInterface $dentistas,
        private PacienteRepositoryInterface $pacientes,
        private TransactionManagerInterface $transactions,
    ) {}

    public function create(SaveCasoDTO $dto): Caso
    {
        return $this->transactions->run(function () use ($dto): Caso {
            $this->ensureReferencesAreAvailable($dto);
            $caso = $this->casos->save($this->newCaso($dto));
            $this->etapas->replaceForCaso($caso->getId(), $this->newEtapas($caso->getId(), $dto));

            return $caso;
        });
    }

    public function update(SaveCasoDTO $dto): Caso
    {
        return $this->transactions->run(function () use ($dto): Caso {
            $caso = $dto->id === null ? null : $this->casos->findById($dto->id);
            if ($caso === null) {
                throw ValidationException::withMessages(['id' => ['Caso clínico não encontrado.']]);
            }

            $this->ensureReferencesAreAvailable($dto);
            $caso->update(
                $dto->dentistaId, $dto->tratamento, $dto->pacienteId, $dto->valor,
                $dto->formaPagamento, $dto->prazoEntrega, $dto->notaFiscal, $dto->observacoes,
            );
            $saved = $this->casos->update($caso);
            $this->etapas->replaceForCaso($caso->getId(), $this->newEtapas($caso->getId(), $dto));

            return $saved;
        });
    }

    private function ensureReferencesAreAvailable(SaveCasoDTO $dto): void
    {
        $dentista = $this->dentistas->findById($dto->dentistaId);
        if ($dentista === null || ! $dentista->isActive()) {
            throw ValidationException::withMessages(['dentista_id' => ['O dentista selecionado não está disponível.']]);
        }

        $paciente = $this->pacientes->findById($dto->pacienteId);
        if ($paciente === null || ! $paciente->isActive()) {
            throw ValidationException::withMessages(['paciente_id' => ['O paciente selecionado não está disponível.']]);
        }
    }

    private function newCaso(SaveCasoDTO $dto): Caso
    {
        return new Caso(
            $dto->dentistaId, $dto->tratamento, $dto->pacienteId, $dto->valor,
            $dto->formaPagamento, $dto->prazoEntrega, $dto->notaFiscal, $dto->observacoes,
        );
    }

    /** @return array<int, EtapaAlinhadoresPares> */
    private function newEtapas(string $casoId, SaveCasoDTO $dto): array
    {
        return array_map(
            static fn ($item): EtapaAlinhadoresPares => new EtapaAlinhadoresPares(
                $item->etapa, $casoId, $item->prazoSaida, $item->dataSaida,
            ),
            $dto->etapas,
        );
    }
}
