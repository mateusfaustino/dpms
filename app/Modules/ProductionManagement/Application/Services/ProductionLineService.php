<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\ProductionManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\ProductionManagement\Application\DTOs\AdvanceProductionLineDTO;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoAlinhadorRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

class ProductionLineService
{
    public function __construct(
        private EtapaProducaoAlinhadorRepositoryInterface $movimentos,
        private EtapaProducaoRepositoryInterface $etapasProducao,
        private EtapaAlinhadoresParesRepositoryInterface $etapasAlinhadores,
        private TransactionManagerInterface $transactions,
    ) {}

    public function start(string $etapaAlinhadorId, DateTimeImmutable $iniciadoEm): void
    {
        $this->transactions->run(function () use ($etapaAlinhadorId, $iniciadoEm): void {
            $etapaAlinhador = $this->availableAlignerStageForUpdate($etapaAlinhadorId);
            
            if ($etapaAlinhador->getDataSaida() !== null) {
                throw ValidationException::withMessages([
                    'iniciado_em' => ['Esta etapa de alinhadores já foi finalizada.'],
                ]);
            }

            if ($this->movimentos->hasHistoryForUpdate($etapaAlinhadorId)) {
                throw ValidationException::withMessages([
                    'iniciado_em' => ['A produção desta etapa já foi iniciada. Atualize a página para continuar.'],
                ]);
            }

            $primeiraEtapa = $this->firstActiveProductionStage();

            $this->movimentos->save(new EtapaProducaoAlinhador(
                etapaAlinhadorId: $etapaAlinhadorId,
                etapaProducaoId: $this->requiredId($primeiraEtapa),
                iniciadoEm: $iniciadoEm,
            ));
        });
    }

    public function advance(AdvanceProductionLineDTO $dto): void
    {
        $this->transactions->run(function () use ($dto): void {
            $this->availableAlignerStageForUpdate($dto->etapaAlinhadorId);
            $current = $this->requiredCurrentMovement($dto->etapaAlinhadorId);
            $visitedStageIds = $this->visitedStageIds($dto->etapaAlinhadorId);
            $next = $this->nextActiveProductionStage(
                $current->getEtapaProducaoId(),
                $visitedStageIds,
            );

            if ($next === null) {
                throw ValidationException::withMessages([
                    'proximo_iniciado_em' => ['Esta já é a última etapa de produção. Conclua a produção.'],
                ]);
            }

            if ($dto->proximoIniciadoEm < $dto->concluidoEm) {
                throw ValidationException::withMessages([
                    'proximo_iniciado_em' => ['O início da próxima etapa não pode ser anterior ao término da etapa atual.'],
                ]);
            }

            $this->concludeCurrent($current, $dto->concluidoEm);
            $this->movimentos->save(new EtapaProducaoAlinhador(
                etapaAlinhadorId: $dto->etapaAlinhadorId,
                etapaProducaoId: $this->requiredId($next),
                iniciadoEm: $dto->proximoIniciadoEm,
            ));
        });
    }

    public function complete(string $etapaAlinhadorId, DateTimeImmutable $concluidoEm): void
    {
        $this->transactions->run(function () use ($etapaAlinhadorId, $concluidoEm): void {
            $this->availableAlignerStageForUpdate($etapaAlinhadorId);
            $current = $this->requiredCurrentMovement($etapaAlinhadorId);
            $visitedStageIds = $this->visitedStageIds($etapaAlinhadorId);

            if ($this->nextActiveProductionStage($current->getEtapaProducaoId(), $visitedStageIds) !== null) {
                throw ValidationException::withMessages([
                    'concluido_em' => ['Ainda existe uma próxima etapa ativa. Avance a produção antes de concluir.'],
                ]);
            }

            $this->concludeCurrent($current, $concluidoEm);
            $this->etapasAlinhadores->registerDataSaida($etapaAlinhadorId, $concluidoEm);
        });
    }

    private function availableAlignerStageForUpdate(string $id): EtapaAlinhadoresPares
    {
        $etapa = $this->etapasAlinhadores->findByIdForUpdate($id);

        if ($etapa === null || ! $etapa->isActive()) {
            throw ValidationException::withMessages([
                'id' => ['A etapa de alinhadores não está disponível para produção.'],
            ]);
        }

        return $etapa;
    }

    private function firstActiveProductionStage(): EtapaProducao
    {
        $etapa = $this->etapasProducao->findAllActiveOrdered()[0] ?? null;

        if ($etapa === null) {
            throw ValidationException::withMessages([
                'iniciado_em' => ['Cadastre e ative ao menos uma etapa de produção antes de iniciar.'],
            ]);
        }

        return $etapa;
    }

    /** @param array<int, string> $visitedStageIds */
    private function nextActiveProductionStage(string $currentId, array $visitedStageIds): ?EtapaProducao
    {
        $orderedStages = $this->etapasProducao->findAllOrdered();
        $currentIndex = null;

        foreach ($orderedStages as $index => $stage) {
            if ($stage->getId() === $currentId) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex === null) {
            throw ValidationException::withMessages([
                'id' => ['A etapa de produção atual não foi encontrada.'],
            ]);
        }

        for ($index = $currentIndex + 1, $count = count($orderedStages); $index < $count; $index++) {
            if (
                $orderedStages[$index]->isActive()
                && ! in_array($orderedStages[$index]->getId(), $visitedStageIds, true)
            ) {
                return $orderedStages[$index];
            }
        }

        return null;
    }

    /** @return array<int, string> */
    private function visitedStageIds(string $etapaAlinhadorId): array
    {
        return array_values(array_map(
            static fn (EtapaProducaoAlinhador $movement): string => $movement->getEtapaProducaoId(),
            $this->movimentos->findHistory($etapaAlinhadorId),
        ));
    }

    private function requiredCurrentMovement(string $etapaAlinhadorId): EtapaProducaoAlinhador
    {
        $current = $this->movimentos->findCurrentForUpdate($etapaAlinhadorId);

        if ($current === null) {
            throw ValidationException::withMessages([
                'id' => ['Não há uma etapa de produção em andamento. Atualize a página e tente novamente.'],
            ]);
        }

        return $current;
    }

    private function concludeCurrent(EtapaProducaoAlinhador $current, DateTimeImmutable $concluidoEm): void
    {
        try {
            $this->movimentos->update($current->concluir($concluidoEm));
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'concluido_em' => [$exception->getMessage()],
            ]);
        }
    }

    private function requiredId(EtapaProducao $etapa): string
    {
        return $etapa->getId() ?? throw new DomainException('Etapa de produção sem identificação.');
    }
}
