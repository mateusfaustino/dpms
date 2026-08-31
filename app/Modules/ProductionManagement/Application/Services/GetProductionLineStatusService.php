<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoAlinhadorRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use DateTimeImmutable;

class GetProductionLineStatusService
{
    public function __construct(
        private EtapaProducaoAlinhadorRepositoryInterface $movimentos,
        private EtapaProducaoRepositoryInterface $etapasProducao,
    ) {}

    /**
     * @param  array<int, EtapaAlinhadoresPares>  $etapasAlinhadores
     * @return array<string, array<string, mixed>>
     */
    public function execute(array $etapasAlinhadores, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable;
        $ids = array_values(array_filter(array_map(
            static fn (EtapaAlinhadoresPares $etapa): ?string => $etapa->getId(),
            $etapasAlinhadores,
        )));
        $movimentos = $this->movimentos->findByEtapaAlinhadorIds($ids);
        $productionStages = $this->etapasProducao->findAllOrdered();
        $productionStagesById = [];

        foreach ($productionStages as $stage) {
            if ($stage->getId() !== null) {
                $productionStagesById[$stage->getId()] = $stage;
            }
        }

        $movimentosByAlignerStage = [];
        foreach ($movimentos as $movimento) {
            $movimentosByAlignerStage[$movimento->getEtapaAlinhadorId()][] = $movimento;
        }

        $result = [];
        foreach ($etapasAlinhadores as $etapaAlinhador) {
            $id = $etapaAlinhador->getId();
            if ($id === null) {
                continue;
            }

            $history = $movimentosByAlignerStage[$id] ?? [];
            $current = $this->currentMovement($history);
            $dataSaida = $etapaAlinhador->getDataSaida();
            $completed = $dataSaida !== null || ($history !== [] && $current === null);
            $completedAt = $completed ? ($dataSaida ?? $this->lastCompletion($history)) : null;
            $visitedStageIds = array_map(
                static fn (EtapaProducaoAlinhador $movement): string => $movement->getEtapaProducaoId(),
                $history,
            );
            $next = $completed
                ? null
                : (
                    $current === null
                    ? $this->firstActiveStage($productionStages)
                    : $this->nextActiveStage(
                        $productionStages,
                        $current->getEtapaProducaoId(),
                        $visitedStageIds,
                    )
                );

            $result[$id] = [
                'status' => $this->status($etapaAlinhador, $current, $completed, $now),
                'completed_at' => $completedAt?->format(DATE_ATOM),
                'current_stage' => $completed || $current === null
                    ? null
                    : $this->productionStageData($productionStagesById[$current->getEtapaProducaoId()] ?? null),
                'next_stage' => $this->productionStageData($next),
                'history' => array_map(
                    fn (EtapaProducaoAlinhador $item): array => [
                        'id' => $item->getId(),
                        'production_stage' => $this->productionStageData(
                            $productionStagesById[$item->getEtapaProducaoId()] ?? null,
                        ),
                        'iniciado_em' => $item->getIniciadoEm()->format(DATE_ATOM),
                        'concluido_em' => $item->getConcluidoEm()?->format(DATE_ATOM),
                    ],
                    $history,
                ),
                'can_start' => $etapaAlinhador->isActive()
                    && ! $completed
                    && $history === []
                    && $this->hasActiveStage($productionStages),
                'can_advance' => $etapaAlinhador->isActive()
                    && ! $completed
                    && $current !== null
                    && $next !== null,
                'can_complete' => $etapaAlinhador->isActive()
                    && ! $completed
                    && $current !== null
                    && $next === null,
            ];
        }

        return $result;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function currentMovement(array $history): ?EtapaProducaoAlinhador
    {
        $current = null;

        foreach ($history as $movimento) {
            if (
                $movimento->getConcluidoEm() === null
                && (
                    $current === null
                    || $movimento->getIniciadoEm() >= $current->getIniciadoEm()
                )
            ) {
                $current = $movimento;
            }
        }

        return $current;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function lastCompletion(array $history): ?DateTimeImmutable
    {
        $lastCompletion = null;

        foreach ($history as $movement) {
            $completedAt = $movement->getConcluidoEm();

            if (
                $completedAt !== null
                && ($lastCompletion === null || $completedAt > $lastCompletion)
            ) {
                $lastCompletion = $completedAt;
            }
        }

        return $lastCompletion;
    }

    /** @param array<int, EtapaProducao> $stages */
    private function firstActiveStage(array $stages): ?EtapaProducao
    {
        foreach ($stages as $stage) {
            if ($stage->isActive()) {
                return $stage;
            }
        }

        return null;
    }

    /**
     * @param  array<int, EtapaProducao>  $stages
     * @param  array<int, string>  $visitedStageIds
     */
    private function nextActiveStage(array $stages, string $currentId, array $visitedStageIds): ?EtapaProducao
    {
        $found = false;

        foreach ($stages as $stage) {
            if (
                $found
                && $stage->isActive()
                && ! in_array($stage->getId(), $visitedStageIds, true)
            ) {
                return $stage;
            }

            if ($stage->getId() === $currentId) {
                $found = true;
            }
        }

        return null;
    }

    private function status(
        EtapaAlinhadoresPares $etapa,
        ?EtapaProducaoAlinhador $current,
        bool $completed,
        DateTimeImmutable $now,
    ): string {
        if ($completed) {
            return 'completed';
        }

        $today = $now->setTime(0, 0);
        $deadline = $etapa->getPrazoSaida()->setTime(0, 0);

        if ($deadline < $today) {
            return 'overdue';
        }

        if ($current !== null) {
            return 'in_production';
        }

        if ($deadline <= $today->modify('+7 days')) {
            return 'due_soon';
        }

        return 'pending';
    }

    /** @return array<string, mixed>|null */
    private function productionStageData(?EtapaProducao $stage): ?array
    {
        if ($stage === null) {
            return null;
        }

        return [
            'id' => $stage->getId(),
            'nome' => $stage->getNome(),
            'indice_etapa' => $stage->getIndiceEtapa(),
            'active' => $stage->isActive(),
        ];
    }

    /** @param array<int, EtapaProducao> $stages */
    private function hasActiveStage(array $stages): bool
    {
        foreach ($stages as $stage) {
            if ($stage->isActive()) {
                return true;
            }
        }

        return false;
    }
}
