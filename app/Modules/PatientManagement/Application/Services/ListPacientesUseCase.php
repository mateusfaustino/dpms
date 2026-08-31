<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;

class ListPacientesUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
    ) {}

    /**
     * @return array{
     *     data: array<int, mixed>,
     *     total: int,
     *     per_page: int,
     *     current_page: int,
     *     summary: array{total: int, active: int, with_clinical_cases: int, missing_complete_address: int}
     * }
     */
    public function execute(int $perPage = 15, int $page = 1, ?PacienteListFilters $filters = null): array
    {
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        return [
            ...$this->pacienteRepository->paginate($perPage, $page, $filters),
            'summary' => $this->pacienteRepository->summary(),
        ];
    }
}
