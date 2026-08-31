<?php

namespace App\Modules\ProductionManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\DentistManagement\Domain\Entities\Clinica;
use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

class GetProductionLineBoardService
{
    private const NOT_STARTED_COLUMN = 'not_started';

    private const COMPLETED_COLUMN = 'completed';

    public function __construct(
        private EtapaProducaoRepositoryInterface $productionStages,
        private EtapaAlinhadoresParesRepositoryInterface $alignerStages,
        private CasoRepositoryInterface $cases,
        private PacienteRepositoryInterface $patients,
        private DentistaRepositoryInterface $dentists,
        private ClinicaRepositoryInterface $clinics,
        private GetProductionLineStatusService $productionStatus,
    ) {}

    /** @return array{columns: array<int, array<string, mixed>>, productionLine: array<string, array<string, mixed>>} */
    public function execute(): array
    {
        $productionStages = $this->productionStages->findAllOrdered();
        $alignerStages = $this->alignerStages->findAllActive();
        $cases = $this->casesById($alignerStages);
        $alignerStages = array_values(array_filter(
            $alignerStages,
            static fn (EtapaAlinhadoresPares $stage): bool => ($cases[$stage->getCasoId()] ?? null)?->isActive() === true,
        ));
        $patients = $this->patientsById($cases);
        $dentists = $this->dentistsById($cases);
        $clinics = $this->clinicsById($dentists);
        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone((string) config('app.business_timezone')),
        );
        $statuses = $this->productionStatus->execute($alignerStages, $now);
        $columns = $this->emptyColumns($productionStages);

        foreach ($alignerStages as $alignerStage) {
            $id = $alignerStage->getId();
            $case = $cases[$alignerStage->getCasoId()] ?? null;

            if ($id === null || $case === null || ! isset($statuses[$id])) {
                continue;
            }

            $productionStageId = $this->columnId($statuses[$id], $now);

            if ($productionStageId === null || ! isset($columns[$productionStageId])) {
                continue;
            }

            $patient = $patients[$case->getPacienteId()] ?? null;
            $dentist = $dentists[$case->getDentistaId()] ?? null;
            $clinic = $dentist?->getClinicaId() === null
                ? null
                : ($clinics[$dentist->getClinicaId()] ?? null);
            $columns[$productionStageId]['items'][] = [
                'stage' => $alignerStage,
                'case_id' => $case->getId(),
                'patient_name' => $patient?->getNome() ?? 'Paciente não disponível',
                'treatment' => $case->getTratamento(),
                'dentist_id' => $dentist?->getId(),
                'dentist_name' => $dentist?->getNome(),
                'clinic_id' => $clinic?->getId(),
                'clinic_name' => $clinic?->getNome(),
            ];
        }

        return [
            'columns' => array_values($columns),
            'productionLine' => $statuses,
        ];
    }

    /**
     * @param  array<int, EtapaAlinhadoresPares>  $alignerStages
     * @return array<string, Caso>
     */
    private function casesById(array $alignerStages): array
    {
        return $this->cases->findByIds(array_values(array_unique(array_map(
            static fn (EtapaAlinhadoresPares $stage): string => $stage->getCasoId(),
            $alignerStages,
        ))));
    }

    /**
     * @param  array<string, Caso>  $cases
     * @return array<string, Paciente>
     */
    private function patientsById(array $cases): array
    {
        return $this->patients->findByIds(array_values(array_unique(array_map(
            static fn (Caso $case): string => $case->getPacienteId(),
            $cases,
        ))));
    }

    /**
     * @param  array<string, Caso>  $cases
     * @return array<string, Dentista>
     */
    private function dentistsById(array $cases): array
    {
        return $this->dentists->findByIds(array_values(array_unique(array_map(
            static fn (Caso $case): string => $case->getDentistaId(),
            $cases,
        ))));
    }

    /**
     * @param  array<string, Dentista>  $dentists
     * @return array<string, Clinica>
     */
    private function clinicsById(array $dentists): array
    {
        return $this->clinics->findByIds(array_values(array_unique(array_filter(array_map(
            static fn (Dentista $dentist): ?string => $dentist->getClinicaId(),
            $dentists,
        )))));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function emptyColumns(array $productionStages): array
    {
        $columns = [
            self::NOT_STARTED_COLUMN => [
                'key' => self::NOT_STARTED_COLUMN,
                'title' => 'Não iniciado',
                'stage' => null,
                'items' => [],
            ],
        ];

        foreach ($productionStages as $stage) {
            $id = $stage->getId();

            if ($id === null) {
                continue;
            }

            $columns[$id] = [
                'key' => $id,
                'title' => $stage->getNome(),
                'stage' => $stage,
                'items' => [],
            ];
        }

        $columns[self::COMPLETED_COLUMN] = [
            'key' => self::COMPLETED_COLUMN,
            'title' => 'Concluído',
            'stage' => null,
            'items' => [],
        ];

        return $columns;
    }

    /** @param array<string, mixed> $status */
    private function columnId(array $status, DateTimeImmutable $now): ?string
    {
        $currentStage = $status['current_stage'] ?? null;

        if (is_array($currentStage) && is_string($currentStage['id'] ?? null)) {
            return $currentStage['id'];
        }

        if (($status['status'] ?? null) === 'completed') {
            $completedAt = $status['completed_at'] ?? null;

            return is_string($completedAt)
                && new DateTimeImmutable($completedAt) >= $now->modify('-2 days')
                    ? self::COMPLETED_COLUMN
                    : null;
        }

        return ($status['history'] ?? []) === []
            ? self::NOT_STARTED_COLUMN
            : null;
    }
}
