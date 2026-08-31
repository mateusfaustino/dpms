<?php

namespace App\Modules\PatientManagement\Domain\Repositories;

use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;

interface PacienteRepositoryInterface
{
    public function findById(string $id): ?Paciente;

    /** @param array<int, string> $ids
     * @return array<string, Paciente>
     */
    public function findByIds(array $ids): array;

    /**
     * @return array<int, Paciente>
     */
    public function findAll(): array;

    /**
     * @return array<int, Paciente>
     */
    public function findAllActive(): array;

    /**
     * @return array{data: array<int, Paciente>, total: int, per_page: int, current_page: int}
     */
    public function paginate(int $perPage = 15, int $page = 1, ?PacienteListFilters $filters = null): array;

    /**
     * @param  array<int, string>|null  $ids
     * @return array<int, Paciente>
     */
    public function findForExport(?PacienteListFilters $filters = null, ?array $ids = null): array;

    /**
     * @return array{total: int, active: int, with_clinical_cases: int, missing_complete_address: int}
     */
    public function summary(): array;

    public function save(Paciente $paciente): Paciente;

    public function update(Paciente $paciente): Paciente;

    public function findByCpf(string $cpf): ?Paciente;

    public function findByEmail(string $email): ?Paciente;

    /**
     * @param  array<int, string>  $ids
     */
    public function updateActiveByIds(array $ids, bool $active): int;
}
