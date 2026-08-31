<?php

namespace App\Modules\Dashboard\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\Dashboard\Application\DTOs\DashboardFiltersDTO;
use App\Modules\DentistManagement\Domain\Entities\Clinica;
use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoAlinhadorRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use DateTimeZone;

class GetProductionDashboardService
{
    public function __construct(
        private CasoRepositoryInterface $cases,
        private EtapaAlinhadoresParesRepositoryInterface $alignerStages,
        private EtapaProducaoAlinhadorRepositoryInterface $movements,
        private EtapaProducaoRepositoryInterface $productionStages,
        private PacienteRepositoryInterface $patients,
        private DentistaRepositoryInterface $dentists,
        private ClinicaRepositoryInterface $clinics,
        private CalculateProductionDeliveryForecastService $deliveryForecast,
    ) {}

    /** @return array<string, mixed> */
    public function execute(DashboardFiltersDTO $filters): array
    {
        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone((string) config('app.business_timezone')),
        );
        $cases = $this->casesById();
        $stages = array_values(array_filter(
            $this->alignerStages->findAllActive(),
            static fn (EtapaAlinhadoresPares $stage): bool => isset($cases[$stage->getCasoId()]),
        ));
        $patients = $this->patients->findByIds(array_values(array_unique(array_map(
            static fn (Caso $case): string => $case->getPacienteId(),
            $cases,
        ))));
        $dentists = $this->dentists->findByIds(array_values(array_unique(array_map(
            static fn (Caso $case): string => $case->getDentistaId(),
            $cases,
        ))));
        $clinics = $this->clinics->findByIds(array_values(array_unique(array_filter(array_map(
            static fn (Dentista $dentist): ?string => $dentist->getClinicaId(),
            $dentists,
        )))));
        $productionStages = $this->productionStages->findAllOrdered();
        $productionStagesById = [];
        foreach ($productionStages as $stage) {
            if ($stage->getId() !== null) {
                $productionStagesById[$stage->getId()] = $stage;
            }
        }

        $movements = $this->movements->findByEtapaAlinhadorIds(array_values(array_filter(array_map(
            static fn (EtapaAlinhadoresPares $stage): ?string => $stage->getId(),
            $stages,
        ))));
        $movementsByAligner = [];
        foreach ($movements as $movement) {
            $movementsByAligner[$movement->getEtapaAlinhadorId()][] = $movement;
        }

        $records = [];
        foreach ($stages as $stage) {
            $id = $stage->getId();
            $case = $cases[$stage->getCasoId()] ?? null;
            if ($id === null || $case === null) {
                continue;
            }

            $dentist = $dentists[$case->getDentistaId()] ?? null;
            $clinicId = $dentist?->getClinicaId();
            $history = $movementsByAligner[$id] ?? [];
            $current = $this->currentMovement($history);
            $dataSaida = $stage->getDataSaida();
            $completed = $dataSaida !== null || ($history !== [] && $current === null);
            $record = [
                'stage' => $stage,
                'case' => $case,
                'patient' => $patients[$case->getPacienteId()] ?? null,
                'dentist' => $dentist,
                'clinic' => $clinicId === null ? null : ($clinics[$clinicId] ?? null),
                'history' => $history,
                'current' => $completed ? null : $current,
                'completed' => $completed,
                'completed_at' => $dataSaida ?? $this->lastCompletion($history),
                'deadline_status' => $this->deadlineStatus($stage, $completed, $now),
            ];

            if ($this->matchesFilters($record, $filters)) {
                $records[] = $record;
            }
        }

        return [
            'summary' => $this->summary($records, $filters, $now),
            'stageMetrics' => $this->stageMetrics($records, $productionStages, $filters, $now),
            'delivery' => $this->deliveryMetrics($records, $filters),
            'attention' => $this->attentionLists($records, $filters, $productionStagesById, $now),
            'forecast' => $this->deliveryForecast->execute(
                $records,
                $productionStages,
                $filters,
                $now,
            ),
            'flow' => $this->flowMetrics($records, $filters),
            'financial' => $this->financialMetrics($records, $filters),
            'options' => [
                'dentists' => $this->options($dentists),
                'clinics' => $this->options($clinics),
                'treatments' => array_values(array_unique(array_map(
                    static fn (Caso $case): string => $case->getTratamento(),
                    $cases,
                ))),
                'productionStages' => array_map(
                    static fn (EtapaProducao $stage): array => [
                        'id' => $stage->getId(),
                        'name' => $stage->getNome(),
                    ],
                    $productionStages,
                ),
            ],
            'period' => [
                'start' => $filters->start->format('Y-m-d'),
                'end' => $filters->end->format('Y-m-d'),
            ],
        ];
    }

    /** @return array<string, Caso> */
    private function casesById(): array
    {
        $result = [];
        foreach ($this->cases->findAllActive() as $case) {
            if ($case->getId() !== null) {
                $result[$case->getId()] = $case;
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $record */
    private function matchesFilters(array $record, DashboardFiltersDTO $filters): bool
    {
        /** @var Caso $case */
        $case = $record['case'];
        /** @var Dentista|null $dentist */
        $dentist = $record['dentist'];
        /** @var EtapaProducaoAlinhador|null $current */
        $current = $record['current'];
        $productionStatus = $record['completed']
            ? 'completed'
            : ($current === null ? 'not_started' : 'in_production');

        return ($filters->dentistId === null || $case->getDentistaId() === $filters->dentistId)
            && ($filters->clinicId === null || $dentist?->getClinicaId() === $filters->clinicId)
            && ($filters->treatment === null || $case->getTratamento() === $filters->treatment)
            && ($filters->productionStatus === null || $productionStatus === $filters->productionStatus)
            && ($filters->deadlineStatus === null || $record['deadline_status'] === $filters->deadlineStatus)
            && ($filters->productionStageId === null || $current?->getEtapaProducaoId() === $filters->productionStageId);
    }

    /** @param array<int, array<string, mixed>> $records */
    private function summary(array $records, DashboardFiltersDTO $filters, DateTimeImmutable $now): array
    {
        $total = count($records);
        $counts = [
            'overdue' => 0,
            'dueSoon' => 0,
            'inProduction' => 0,
            'completed' => 0,
            'notStarted' => 0,
        ];
        $statusDistribution = [
            'notStarted' => 0,
            'inProduction' => 0,
            'completed' => 0,
        ];
        $previousCompleted = 0;
        $periodSeconds = $filters->end->getTimestamp() - $filters->start->getTimestamp() + 1;
        $previousStart = $filters->start->modify("-{$periodSeconds} seconds");
        $previousEnd = $filters->start->modify('-1 second');
        $previousCounts = $this->snapshotCounts($records, $previousEnd);

        foreach ($records as $record) {
            if ($record['deadline_status'] === 'overdue') {
                $counts['overdue']++;
            }
            if ($record['deadline_status'] === 'due_soon') {
                $counts['dueSoon']++;
            }
            if ($record['current'] !== null) {
                $counts['inProduction']++;
                $statusDistribution['inProduction']++;
            }
            if ($record['history'] === []) {
                $counts['notStarted']++;
                $statusDistribution['notStarted']++;
            }
            if ($record['completed']) {
                $statusDistribution['completed']++;
            }
            if ($this->between($record['completed_at'], $filters->start, $filters->end)) {
                $counts['completed']++;
            }
            if ($this->between($record['completed_at'], $previousStart, $previousEnd)) {
                $previousCompleted++;
            }
        }

        return [
            'total' => $total,
            'cards' => [
                $this->summaryCard(
                    'overdue',
                    'Atrasadas',
                    $counts['overdue'],
                    $total,
                    $previousCounts['overdue'],
                ),
                $this->summaryCard(
                    'due_soon',
                    'Vencendo em 7 dias',
                    $counts['dueSoon'],
                    $total,
                    $previousCounts['dueSoon'],
                ),
                $this->summaryCard(
                    'in_production',
                    'Em produção',
                    $counts['inProduction'],
                    $total,
                    $previousCounts['inProduction'],
                ),
                $this->summaryCard(
                    'completed',
                    'Finalizadas no período',
                    $counts['completed'],
                    $total,
                    $previousCompleted,
                ),
                $this->summaryCard(
                    'not_started',
                    'Pendentes de início',
                    $counts['notStarted'],
                    $total,
                    $previousCounts['notStarted'],
                ),
            ],
            'statusDistribution' => $statusDistribution,
            'generatedAt' => $now->format(DATE_ATOM),
        ];
    }

    private function summaryCard(
        string $key,
        string $label,
        int $value,
        int $total,
        ?int $previousValue = null,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'percentage' => $total === 0 ? 0 : round($value / $total * 100, 1),
            'previousValue' => $previousValue,
            'variation' => $previousValue === null
                ? null
                : $this->percentageVariation($value, $previousValue),
            'href' => '/admin/production/line?filter='.$key,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array{overdue: int, dueSoon: int, inProduction: int, notStarted: int}
     */
    private function snapshotCounts(array $records, DateTimeImmutable $at): array
    {
        $counts = [
            'overdue' => 0,
            'dueSoon' => 0,
            'inProduction' => 0,
            'notStarted' => 0,
        ];
        $day = $at->setTime(0, 0);

        foreach ($records as $record) {
            /** @var EtapaAlinhadoresPares $stage */
            $stage = $record['stage'];
            $history = $record['history'];
            $current = $this->currentMovementAt($history, $at);
            $completed = $this->isCompletedAt($history, $at);
            $firstStart = $this->firstStart($history);

            if ($current !== null) {
                $counts['inProduction']++;
            }
            if ($firstStart === null || $firstStart > $at) {
                $counts['notStarted']++;
            }
            if ($completed) {
                continue;
            }

            $deadline = $stage->getPrazoSaida()->setTime(0, 0);
            if ($deadline < $day) {
                $counts['overdue']++;
            } elseif ($deadline <= $day->modify('+7 days')) {
                $counts['dueSoon']++;
            }
        }

        return $counts;
    }

    /** @param array<int, array<string, mixed>> $records
     * @param  array<int, EtapaProducao>  $productionStages
     */
    private function stageMetrics(
        array $records,
        array $productionStages,
        DashboardFiltersDTO $filters,
        DateTimeImmutable $now,
    ): array {
        $rows = [];
        foreach ($productionStages as $stage) {
            $stageId = $stage->getId();
            if ($stageId === null) {
                continue;
            }

            $durations = [];
            $currentCount = 0;
            $overdue = 0;
            $entered = 0;
            $exited = 0;
            $completedOnTime = 0;
            $completedTotal = 0;
            foreach ($records as $record) {
                if ($record['current']?->getEtapaProducaoId() === $stageId) {
                    $currentCount++;
                    $durations[] = $now->getTimestamp() - $record['current']->getIniciadoEm()->getTimestamp();
                    if ($record['deadline_status'] === 'overdue') {
                        $overdue++;
                    }
                }
                foreach ($record['history'] as $movement) {
                    if ($movement->getEtapaProducaoId() !== $stageId) {
                        continue;
                    }
                    $completedAt = $movement->getConcluidoEm();
                    if ($this->between($movement->getIniciadoEm(), $filters->start, $filters->end)) {
                        $entered++;
                    }
                    if ($this->between($completedAt, $filters->start, $filters->end)) {
                        $exited++;
                        $completedTotal++;
                        if (
                            $completedAt !== null
                            && $completedAt->setTime(0, 0)
                            <= $record['stage']->getPrazoSaida()->setTime(0, 0)
                        ) {
                            $completedOnTime++;
                        }
                    }
                    if ($movement->getConcluidoEm() !== null) {
                        $durations[] = $movement->getConcluidoEm()->getTimestamp()
                            - $movement->getIniciadoEm()->getTimestamp();
                    }
                }
            }

            $rows[] = [
                'id' => $stageId,
                'name' => $stage->getNome(),
                'active' => $stage->isActive(),
                'current' => $currentCount,
                'overdue' => $overdue,
                'averageSeconds' => $this->average($durations),
                'maximumSeconds' => $durations === [] ? 0 : max($durations),
                'entered' => $entered,
                'exited' => $exited,
                'slaRate' => $completedTotal === 0
                    ? 0
                    : round($completedOnTime / $completedTotal * 100, 1),
            ];
        }

        $largestQueue = max([0, ...array_column($rows, 'current')]);
        $largestAverage = max([0, ...array_column($rows, 'averageSeconds')]);
        foreach ($rows as &$row) {
            $row['bottleneck'] = $row['current'] > 0
                && ($row['current'] === $largestQueue || $row['averageSeconds'] === $largestAverage)
                && ($row['overdue'] > 0 || $row['current'] > 1);
        }

        return $rows;
    }

    /** @param array<int, array<string, mixed>> $records */
    private function deliveryMetrics(array $records, DashboardFiltersDTO $filters): array
    {
        $periodSeconds = $filters->end->getTimestamp() - $filters->start->getTimestamp() + 1;
        $previousStart = $filters->start->modify("-{$periodSeconds} seconds");
        $previousEnd = $filters->start->modify('-1 second');
        $current = $this->deliveryMetricsForPeriod($records, $filters->start, $filters->end);
        $previous = $this->deliveryMetricsForPeriod($records, $previousStart, $previousEnd);

        return [
            ...$current,
            'previousRate' => $previous['rate'],
            'previousTotal' => $previous['onTime'] + $previous['late'],
            'variation' => $previous['onTime'] + $previous['late'] === 0
                ? null
                : round($current['rate'] - $previous['rate'], 1),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array{rate: float, onTime: int, late: int, averageDelayDays: float, maximumDelayDays: int}
     */
    private function deliveryMetricsForPeriod(
        array $records,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
    ): array {
        $completed = array_values(array_filter(
            $records,
            fn (array $record): bool => $this->between($record['completed_at'], $start, $end),
        ));
        $onTime = 0;
        $delayDays = [];
        foreach ($completed as $record) {
            /** @var EtapaAlinhadoresPares $stage */
            $stage = $record['stage'];
            /** @var DateTimeImmutable $completedAt */
            $completedAt = $record['completed_at'];
            $days = (int) $stage->getPrazoSaida()->setTime(0, 0)
                ->diff($completedAt->setTime(0, 0))
                ->format('%r%a');
            if ($days <= 0) {
                $onTime++;
            } else {
                $delayDays[] = $days;
            }
        }

        return [
            'rate' => $completed === [] ? 0 : round($onTime / count($completed) * 100, 1),
            'onTime' => $onTime,
            'late' => count($completed) - $onTime,
            'averageDelayDays' => $this->average($delayDays, 1),
            'maximumDelayDays' => $delayDays === [] ? 0 : max($delayDays),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<string, EtapaProducao>  $stagesById
     */
    private function attentionLists(
        array $records,
        DashboardFiltersDTO $filters,
        array $stagesById,
        DateTimeImmutable $now,
    ): array {
        $stalled = [];
        $overdue = [];
        foreach ($records as $record) {
            /** @var EtapaAlinhadoresPares $stage */
            $stage = $record['stage'];
            /** @var EtapaProducaoAlinhador|null $current */
            $current = $record['current'];
            $base = $this->attentionData($record, $stagesById, $now);
            if (
                $current !== null
                && $now->getTimestamp() - $current->getIniciadoEm()->getTimestamp() >= $filters->stalledHours * 3600
            ) {
                $stalled[] = $base;
            }
            if ($record['deadline_status'] === 'overdue') {
                $overdue[] = [
                    ...$base,
                    'delayDays' => abs((int) $stage->getPrazoSaida()->setTime(0, 0)
                        ->diff($now->setTime(0, 0))
                        ->format('%r%a')),
                ];
            }
        }

        usort($stalled, static fn (array $a, array $b): int => $b['stageSeconds'] <=> $a['stageSeconds']);
        usort($overdue, static fn (array $a, array $b): int => $b['delayDays'] <=> $a['delayDays']);

        return [
            'stalledHours' => $filters->stalledHours,
            'stalledTotal' => count($stalled),
            'previousStalledTotal' => $this->stalledTotalAt(
                $records,
                $filters->start->modify('-1 second'),
                $filters->stalledHours,
            ),
            'stalled' => array_slice($stalled, 0, $filters->rankingLimit),
            'overdue' => array_slice($overdue, 0, $filters->rankingLimit),
        ];
    }

    /** @param array<int, array<string, mixed>> $records */
    private function stalledTotalAt(array $records, DateTimeImmutable $at, int $stalledHours): int
    {
        $total = 0;
        foreach ($records as $record) {
            $current = $this->currentMovementAt($record['history'], $at);
            if (
                $current !== null
                && $at->getTimestamp() - $current->getIniciadoEm()->getTimestamp() >= $stalledHours * 3600
            ) {
                $total++;
            }
        }

        return $total;
    }

    /** @param array<string, mixed> $record
     * @param  array<string, EtapaProducao>  $stagesById
     */
    private function attentionData(array $record, array $stagesById, DateTimeImmutable $now): array
    {
        /** @var EtapaAlinhadoresPares $stage */
        $stage = $record['stage'];
        /** @var EtapaProducaoAlinhador|null $current */
        $current = $record['current'];
        $stageSeconds = $current === null
            ? 0
            : $now->getTimestamp() - $current->getIniciadoEm()->getTimestamp();

        return [
            'id' => $stage->getId(),
            'caseId' => $record['case']->getId(),
            'patient' => $record['patient']?->getNome() ?? 'Paciente não disponível',
            'alignerStage' => $stage->getEtapa(),
            'productionStage' => $current === null
                ? 'Não iniciada'
                : (($stagesById[$current->getEtapaProducaoId()] ?? null)?->getNome() ?? 'Etapa removida'),
            'enteredAt' => $current?->getIniciadoEm()->format(DATE_ATOM),
            'stageSeconds' => $stageSeconds,
            'deadline' => $stage->getPrazoSaida()->format('Y-m-d'),
            'deadlineStatus' => $record['deadline_status'],
        ];
    }

    /** @param array<int, array<string, mixed>> $records */
    private function flowMetrics(array $records, DashboardFiltersDTO $filters): array
    {
        $leadTimes = [];
        $completedByDay = [];
        $receivedByDay = [];
        foreach ($records as $record) {
            $firstStart = $this->firstStart($record['history']);
            if ($this->between($firstStart, $filters->start, $filters->end)) {
                $receivedDate = $firstStart->format('Y-m-d');
                $receivedByDay[$receivedDate] = ($receivedByDay[$receivedDate] ?? 0) + 1;
            }
            if (! $this->between($record['completed_at'], $filters->start, $filters->end)) {
                continue;
            }
            $date = $record['completed_at']->format('Y-m-d');
            $completedByDay[$date] = ($completedByDay[$date] ?? 0) + 1;
            if ($firstStart !== null) {
                $leadTimes[] = $record['completed_at']->getTimestamp() - $firstStart->getTimestamp();
            }
        }
        sort($leadTimes);
        $trend = [];
        $period = new DatePeriod(
            $filters->start->setTime(0, 0),
            new DateInterval('P1D'),
            $filters->end->setTime(0, 0)->modify('+1 day'),
        );
        $receivedTrend = [];
        $backlogTrend = [];
        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $trend[] = ['date' => $key, 'value' => $completedByDay[$key] ?? 0];
            $receivedTrend[] = ['date' => $key, 'value' => $receivedByDay[$key] ?? 0];
            $dayEnd = $date->setTime(23, 59, 59);
            $backlogTrend[] = [
                'date' => $key,
                'value' => count(array_filter(
                    $records,
                    function (array $record) use ($dayEnd): bool {
                        $firstStart = $this->firstStart($record['history']);

                        return $firstStart !== null
                            && $firstStart <= $dayEnd
                            && ($record['completed_at'] === null || $record['completed_at'] > $dayEnd);
                    },
                )),
            ];
        }
        $throughput = array_sum(array_column($trend, 'value'));
        $days = max(1, count($trend));
        $periodSeconds = $filters->end->getTimestamp() - $filters->start->getTimestamp() + 1;
        $previousStart = $filters->start->modify("-{$periodSeconds} seconds");
        $previousEnd = $filters->start->modify('-1 second');
        $previousThroughput = count(array_filter(
            $records,
            fn (array $record): bool => $this->between(
                $record['completed_at'],
                $previousStart,
                $previousEnd,
            ),
        ));

        return [
            'throughput' => [
                'total' => $throughput,
                'previousTotal' => $previousThroughput,
                'variation' => $this->percentageVariation($throughput, $previousThroughput),
                'dailyAverage' => round($throughput / $days, 2),
                'bestDay' => $this->extremeDay($trend, true),
                'worstDay' => $this->extremeDay($trend, false),
                'trend' => $trend,
                'receivedTrend' => $receivedTrend,
                'backlogTrend' => $backlogTrend,
            ],
            'leadTime' => [
                'averageSeconds' => $this->average($leadTimes),
                'medianSeconds' => $this->percentile($leadTimes, 50),
                'minimumSeconds' => $leadTimes[0] ?? 0,
                'maximumSeconds' => $leadTimes === [] ? 0 : max($leadTimes),
                'p75Seconds' => $this->percentile($leadTimes, 75),
                'p90Seconds' => $this->percentile($leadTimes, 90),
                'distribution' => $this->leadTimeDistribution($leadTimes),
            ],
        ];
    }

    /** @param array<int, int> $leadTimes */
    private function leadTimeDistribution(array $leadTimes): array
    {
        $day = 86_400;
        $bins = [
            ['label' => '0-1d', 'minimum' => 0, 'maximum' => $day],
            ['label' => '1-2d', 'minimum' => $day, 'maximum' => 2 * $day],
            ['label' => '2-3d', 'minimum' => 2 * $day, 'maximum' => 3 * $day],
            ['label' => '3-5d', 'minimum' => 3 * $day, 'maximum' => 5 * $day],
            ['label' => '5-7d', 'minimum' => 5 * $day, 'maximum' => 7 * $day],
            ['label' => '7-10d', 'minimum' => 7 * $day, 'maximum' => 10 * $day],
            ['label' => '10d+', 'minimum' => 10 * $day, 'maximum' => null],
        ];

        return array_map(
            static function (array $bin) use ($leadTimes): array {
                $value = count(array_filter(
                    $leadTimes,
                    static fn (int $seconds): bool => $seconds >= $bin['minimum']
                        && ($bin['maximum'] === null || $seconds < $bin['maximum']),
                ));

                return ['label' => $bin['label'], 'value' => $value];
            },
            $bins,
        );
    }

    /** @param array<int, array<string, mixed>> $records */
    private function financialMetrics(array $records, DashboardFiltersDTO $filters): array
    {
        $byCase = [];
        foreach ($records as $record) {
            $caseId = $record['case']->getId();
            if ($caseId === null) {
                continue;
            }
            $byCase[$caseId] ??= [
                'case' => $record['case'],
                'inProduction' => false,
                'overdue' => false,
                'completedInPeriod' => false,
                'atRisk' => false,
            ];
            $byCase[$caseId]['inProduction'] = $byCase[$caseId]['inProduction']
                || $record['current'] !== null;
            $byCase[$caseId]['overdue'] = $byCase[$caseId]['overdue']
                || $record['deadline_status'] === 'overdue';
            $byCase[$caseId]['atRisk'] = $byCase[$caseId]['atRisk']
                || $record['deadline_status'] === 'due_soon';
            $byCase[$caseId]['completedInPeriod'] = $byCase[$caseId]['completedInPeriod']
                || $this->between(
                    $record['completed_at'],
                    $filters->start,
                    $filters->end,
                );
        }

        $total = $inProduction = $overdue = $completed = $atRisk = 0.0;
        foreach ($byCase as $item) {
            $value = (float) $item['case']->getValor();
            $total += $value;
            if ($item['inProduction']) {
                $inProduction += $value;
            }
            if ($item['overdue']) {
                $overdue += $value;
            }
            if ($item['completedInPeriod']) {
                $completed += $value;
            }
            if ($item['atRisk']) {
                $atRisk += $value;
            }
        }

        return [
            'activeValue' => $total,
            'inProductionValue' => $inProduction,
            'overdueValue' => $overdue,
            'completedValue' => $completed,
            'atRiskValue' => $atRisk,
            'averageTicket' => $byCase === [] ? 0 : $total / count($byCase),
            'overduePercentage' => $total === 0.0 ? 0 : round($overdue / $total * 100, 1),
            'caseCount' => count($byCase),
        ];
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function currentMovement(array $history): ?EtapaProducaoAlinhador
    {
        $current = null;
        foreach ($history as $movement) {
            if (
                $movement->getConcluidoEm() === null
                && ($current === null || $movement->getIniciadoEm() >= $current->getIniciadoEm())
            ) {
                $current = $movement;
            }
        }

        return $current;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function currentMovementAt(
        array $history,
        DateTimeImmutable $at,
    ): ?EtapaProducaoAlinhador {
        $current = null;
        foreach ($history as $movement) {
            if (
                $movement->getIniciadoEm() <= $at
                && ($movement->getConcluidoEm() === null || $movement->getConcluidoEm() > $at)
                && ($current === null || $movement->getIniciadoEm() >= $current->getIniciadoEm())
            ) {
                $current = $movement;
            }
        }

        return $current;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function isCompletedAt(array $history, DateTimeImmutable $at): bool
    {
        $started = array_filter(
            $history,
            static fn (EtapaProducaoAlinhador $movement): bool => $movement->getIniciadoEm() <= $at,
        );

        return $started !== [] && $this->currentMovementAt($history, $at) === null;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function lastCompletion(array $history): ?DateTimeImmutable
    {
        $result = null;
        foreach ($history as $movement) {
            if (
                $movement->getConcluidoEm() !== null
                && ($result === null || $movement->getConcluidoEm() > $result)
            ) {
                $result = $movement->getConcluidoEm();
            }
        }

        return $result;
    }

    /** @param array<int, EtapaProducaoAlinhador> $history */
    private function firstStart(array $history): ?DateTimeImmutable
    {
        $result = null;
        foreach ($history as $movement) {
            if ($result === null || $movement->getIniciadoEm() < $result) {
                $result = $movement->getIniciadoEm();
            }
        }

        return $result;
    }

    private function deadlineStatus(
        EtapaAlinhadoresPares $stage,
        bool $completed,
        DateTimeImmutable $now,
    ): string {
        if ($completed) {
            return 'on_time';
        }
        $deadline = $stage->getPrazoSaida()->setTime(0, 0);
        $today = $now->setTime(0, 0);
        if ($deadline < $today) {
            return 'overdue';
        }

        return $deadline <= $today->modify('+7 days') ? 'due_soon' : 'on_time';
    }

    private function between(?DateTimeImmutable $value, DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        return $value !== null && $value >= $start && $value <= $end;
    }

    /** @param array<int, int|float> $values */
    private function average(array $values, int $precision = 0): float
    {
        return $values === [] ? 0 : round(array_sum($values) / count($values), $precision);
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

    private function percentageVariation(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0 : null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    /** @param array<int, array{date: string, value: int}> $trend */
    private function extremeDay(array $trend, bool $maximum): ?array
    {
        if ($trend === []) {
            return null;
        }
        $values = array_column($trend, 'value');
        $target = $maximum ? max($values) : min($values);
        foreach ($trend as $item) {
            if ($item['value'] === $target) {
                return $item;
            }
        }

        return null;
    }

    /** @param array<string, Dentista|Clinica> $entities */
    private function options(array $entities): array
    {
        return array_values(array_map(
            static fn (Dentista|Clinica $entity): array => [
                'id' => $entity->getId(),
                'name' => $entity->getNome(),
            ],
            $entities,
        ));
    }
}
