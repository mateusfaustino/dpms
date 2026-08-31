<?php

namespace App\Modules\Dashboard\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\Dashboard\Application\DTOs\DashboardFiltersDTO;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use DateTimeImmutable;

class CalculateProductionDeliveryForecastService
{
    /**
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<int, EtapaProducao>  $productionStages
     */
    public function execute(
        array $records,
        array $productionStages,
        DashboardFiltersDTO $filters,
        DateTimeImmutable $now,
    ): array {
        $activeStages = array_values(array_filter(
            $productionStages,
            static fn (EtapaProducao $stage): bool => $stage->isActive() && $stage->getId() !== null,
        ));
        $historicalDurations = $this->historicalDurationsByStage($records);
        $allDurations = array_merge([], ...array_values($historicalDurations));
        sort($allDurations);
        $fallbackSeconds = $this->percentile($allDurations, 50) ?: 24 * 3600;
        $durationByStage = [];
        $samplesByStage = [];

        foreach ($activeStages as $stage) {
            $stageId = (string) $stage->getId();
            $samples = $historicalDurations[$stageId] ?? [];
            $durationByStage[$stageId] = $samples === []
                ? $fallbackSeconds
                : (int) round($this->average($samples));
            $samplesByStage[$stageId] = count($samples);
        }

        $items = [];
        foreach ($records as $record) {
            if ($record['completed']) {
                continue;
            }

            $item = $this->forecastItem(
                $record,
                $activeStages,
                $durationByStage,
                $samplesByStage,
                $now,
            );
            if ($item !== null) {
                $items[] = $item;
            }
        }

        usort($items, static function (array $left, array $right): int {
            return [$left['probability'], $left['estimatedAt']]
                <=> [$right['probability'], $right['estimatedAt']];
        });

        $today = $now->setTime(0, 0);
        $tomorrow = $today->modify('+1 day');
        $sevenDays = $today->modify('+7 days')->setTime(23, 59, 59);
        $probabilities = array_column($items, 'probability');

        return [
            'today' => count(array_filter(
                $items,
                fn (array $item): bool => $this->sameDay(
                    new DateTimeImmutable($item['estimatedAt']),
                    $today,
                ),
            )),
            'tomorrow' => count(array_filter(
                $items,
                fn (array $item): bool => $this->sameDay(
                    new DateTimeImmutable($item['estimatedAt']),
                    $tomorrow,
                ),
            )),
            'nextSevenDays' => count(array_filter(
                $items,
                static fn (array $item): bool => new DateTimeImmutable($item['estimatedAt']) >= $today
                    && new DateTimeImmutable($item['estimatedAt']) <= $sevenDays,
            )),
            'atRisk' => count(array_filter(
                $items,
                static fn (array $item): bool => $item['atRisk'],
            )),
            'averageProbability' => $probabilities === []
                ? 0
                : round(array_sum($probabilities) / count($probabilities), 1),
            'items' => array_slice($items, 0, max(5, $filters->rankingLimit)),
            'method' => [
                'fallbackHours' => round($fallbackSeconds / 3600, 1),
                'historicalSamples' => count($allDurations),
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array<string, array<int, int>>
     */
    private function historicalDurationsByStage(array $records): array
    {
        $durations = [];
        foreach ($records as $record) {
            foreach ($record['history'] as $movement) {
                if ($movement->getConcluidoEm() === null) {
                    continue;
                }

                $durations[$movement->getEtapaProducaoId()][] =
                    $movement->getConcluidoEm()->getTimestamp()
                    - $movement->getIniciadoEm()->getTimestamp();
            }
        }

        return $durations;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<int, EtapaProducao>  $activeStages
     * @param  array<string, int>  $durationByStage
     * @param  array<string, int>  $samplesByStage
     * @return array<string, mixed>|null
     */
    private function forecastItem(
        array $record,
        array $activeStages,
        array $durationByStage,
        array $samplesByStage,
        DateTimeImmutable $now,
    ): ?array {
        /** @var EtapaAlinhadoresPares $alignerStage */
        $alignerStage = $record['stage'];
        /** @var EtapaProducaoAlinhador|null $current */
        $current = $record['current'];
        $remainingSeconds = 0;
        $remainingStages = 0;
        $observedStages = 0;
        $totalSamples = 0;
        $currentFound = $current === null;
        $currentStageName = 'Não iniciada';

        foreach ($activeStages as $productionStage) {
            $stageId = (string) $productionStage->getId();
            if (! $currentFound && $current?->getEtapaProducaoId() === $stageId) {
                $currentFound = true;
                $currentStageName = $productionStage->getNome();
                $elapsed = max(
                    0,
                    $now->getTimestamp() - $current->getIniciadoEm()->getTimestamp(),
                );
                $remainingSeconds += max(0, $durationByStage[$stageId] - $elapsed);
            } elseif ($currentFound) {
                $remainingSeconds += $durationByStage[$stageId];
            } else {
                continue;
            }

            $remainingStages++;
            $samples = $samplesByStage[$stageId] ?? 0;
            $totalSamples += $samples;
            if ($samples > 0) {
                $observedStages++;
            }
        }

        if ($remainingStages === 0) {
            return null;
        }

        $estimatedAt = $this->roundUpToHour(
            $now->modify("+{$remainingSeconds} seconds"),
        );
        $deadline = $alignerStage->getPrazoSaida()->setTime(23, 59, 59);
        $coverage = $observedStages / $remainingStages;
        $sampleStrength = min(1, $totalSamples / max(1, $remainingStages * 5));
        $confidenceScore = ($coverage + $sampleStrength) / 2;
        $uncertainty = max(
            12 * 3600,
            $remainingSeconds * (0.4 - 0.2 * $confidenceScore),
        );
        $bufferSeconds = $deadline->getTimestamp() - $estimatedAt->getTimestamp();
        $probability = (int) round(max(
            5,
            min(95, 50 + ($bufferSeconds / $uncertainty) * 20),
        ));
        $differenceDays = (int) $deadline->setTime(0, 0)
            ->diff($estimatedAt->setTime(0, 0))
            ->format('%r%a');

        return [
            'id' => $alignerStage->getId(),
            'caseId' => $record['case']->getId(),
            'patient' => $record['patient']?->getNome() ?? 'Paciente não disponível',
            'alignerStage' => $alignerStage->getEtapa(),
            'currentStage' => $currentStageName,
            'deadline' => $alignerStage->getPrazoSaida()->format('Y-m-d'),
            'estimatedAt' => $estimatedAt->format(DATE_ATOM),
            'differenceDays' => $differenceDays,
            'probability' => $probability,
            'atRisk' => $probability < 70,
            'confidence' => match (true) {
                $confidenceScore >= 0.75 => 'high',
                $confidenceScore >= 0.4 => 'medium',
                default => 'low',
            },
        ];
    }

    /** @param array<int, int> $values */
    private function average(array $values): float
    {
        return $values === [] ? 0 : array_sum($values) / count($values);
    }

    /** @param array<int, int> $values */
    private function percentile(array $values, int $percentile): int
    {
        if ($values === []) {
            return 0;
        }

        $index = (int) ceil($percentile / 100 * count($values)) - 1;

        return $values[max(0, min($index, count($values) - 1))];
    }

    private function sameDay(DateTimeImmutable $left, DateTimeImmutable $right): bool
    {
        return $left->format('Y-m-d') === $right->format('Y-m-d');
    }

    private function roundUpToHour(DateTimeImmutable $value): DateTimeImmutable
    {
        if ($value->format('i:s') === '00:00') {
            return $value;
        }

        $nextHour = $value->modify('+1 hour');

        return $nextHour->setTime((int) $nextHour->format('H'), 0);
    }
}
