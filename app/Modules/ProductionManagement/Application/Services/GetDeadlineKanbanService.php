<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

class GetDeadlineKanbanService
{
    public function __construct(
        private EtapaAlinhadoresParesRepositoryInterface $etapas,
        private CasoRepositoryInterface $casos,
        private PacienteRepositoryInterface $pacientes,
        private GetProductionLineStatusService $productionStatus,
    ) {}

    /** @return array{columns: array<int, array<string, mixed>>, productionLine: array<string, array<string, mixed>>} */
    public function execute(string $view, int $page): array
    {
        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone((string) config('app.business_timezone')),
        );
        $stages = $this->etapas->findAllActivePending();
        $cases = $this->casesById($stages);
        $patients = $this->patientsById($cases);
        $columns = $this->emptyColumns($view, $page, $now);

        foreach ($stages as $stage) {
            $case = $cases[$stage->getCasoId()] ?? null;
            if ($case === null || ! $case->isActive()) {
                continue;
            }

            $columnKey = $this->columnKey($view, $page, $now, $stage->getPrazoSaida());
            if ($columnKey === null || ! isset($columns[$columnKey])) {
                continue;
            }

            $patient = $patients[$case->getPacienteId()] ?? null;
            $columns[$columnKey]['items'][] = [
                'stage' => $stage,
                'case_id' => $case->getId(),
                'patient_name' => $patient?->getNome() ?? 'Paciente não disponível',
            ];
        }

        return [
            'columns' => array_values($columns),
            'productionLine' => $this->productionStatus->execute($stages, $now),
        ];
    }

    /** @param array<int, EtapaAlinhadoresPares> $stages
     * @return array<string, Caso>
     */
    private function casesById(array $stages): array
    {
        return $this->casos->findByIds(array_values(array_unique(array_map(
            static fn (EtapaAlinhadoresPares $stage): string => $stage->getCasoId(),
            $stages,
        ))));
    }

    /** @param array<string, Caso> $cases
     * @return array<string, Paciente>
     */
    private function patientsById(array $cases): array
    {
        return $this->pacientes->findByIds(array_values(array_unique(array_map(
            static fn (Caso $case): string => $case->getPacienteId(),
            $cases,
        ))));
    }

    /** @return array<string, array<string, mixed>> */
    private function emptyColumns(string $view, int $page, DateTimeImmutable $now): array
    {
        return match ($view) {
            'week' => $this->weekColumns($page, $now),
            'month' => $this->monthColumns($page, $now),
            default => $this->periodColumns($now),
        };
    }

    /** @return array<string, array<string, mixed>> */
    private function periodColumns(DateTimeImmutable $now): array
    {
        return $this->columns([
            'overdue' => 'Atrasadas',
            'today' => 'Hoje',
            'this_week' => 'Esta semana',
            'next_week' => 'Próxima semana',
            'this_month' => 'Este mês',
            'future' => 'Próximos meses',
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function weekColumns(int $page, DateTimeImmutable $now): array
    {
        $columns = ['overdue' => ['key' => 'overdue', 'title' => 'Atrasadas', 'items' => []]];
        $start = $now->modify('monday this week')->modify(sprintf('+%d weeks', $page * 5));

        for ($index = 0; $index < 5; $index++) {
            $week = $start->modify(sprintf('+%d weeks', $index));
            $key = $week->format('o-\WW');
            $columns[$key] = [
                'key' => $key,
                'title' => sprintf(
                    '%s a %s',
                    $week->format('d/m'),
                    $week->modify('+6 days')->format('d/m'),
                ),
                'items' => [],
            ];
        }

        return $columns;
    }

    /** @return array<string, array<string, mixed>> */
    private function monthColumns(int $page, DateTimeImmutable $now): array
    {
        $columns = ['overdue' => ['key' => 'overdue', 'title' => 'Atrasadas', 'items' => []]];
        $start = $now->modify('first day of this month')->modify(sprintf('+%d months', $page * 5));
        $monthNames = [
            1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
            'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
        ];

        for ($index = 0; $index < 5; $index++) {
            $month = $start->modify(sprintf('+%d months', $index));
            $key = $month->format('Y-m');
            $columns[$key] = [
                'key' => $key,
                'title' => $monthNames[(int) $month->format('n')].' '.$month->format('Y'),
                'items' => [],
            ];
        }

        return $columns;
    }

    /** @param array<string, string> $definitions
     * @return array<string, array<string, mixed>>
     */
    private function columns(array $definitions): array
    {
        $columns = [];
        foreach ($definitions as $key => $title) {
            $columns[$key] = ['key' => $key, 'title' => $title, 'items' => []];
        }

        return $columns;
    }

    private function columnKey(
        string $view,
        int $page,
        DateTimeImmutable $now,
        DateTimeImmutable $deadline,
    ): ?string {
        $today = $now->setTime(0, 0);
        $date = $deadline->setTime(0, 0);
        if ($date < $today) {
            return 'overdue';
        }

        if ($view === 'week') {
            $start = $today->modify('monday this week')->modify(sprintf('+%d weeks', $page * 5));
            $end = $start->modify('+34 days');

            return $date < $start || $date > $end ? null : $date->format('o-\WW');
        }

        if ($view === 'month') {
            $start = $today->modify('first day of this month')->modify(sprintf('+%d months', $page * 5));
            $end = $start->modify('+5 months')->modify('-1 day');

            return $date < $start || $date > $end ? null : $date->format('Y-m');
        }

        if ($date == $today) {
            return 'today';
        }

        $endThisWeek = $today->modify('sunday this week');
        if ($date <= $endThisWeek) {
            return 'this_week';
        }

        $endNextWeek = $endThisWeek->modify('+7 days');
        if ($date <= $endNextWeek) {
            return 'next_week';
        }

        return $date <= $today->modify('last day of this month')
            ? 'this_month'
            : 'future';
    }
}
