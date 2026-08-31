<?php

namespace App\Modules\DentistManagement\Domain\Repositories;

use App\Modules\DentistManagement\Domain\Entities\Clinica;

interface ClinicaRepositoryInterface
{
    public function findById(string $id): ?Clinica;

    /**
     * @param  array<int, string>  $ids
     * @return array<string, Clinica>
     */
    public function findByIds(array $ids): array;

    /** @return array<int, Clinica> */
    public function findAllActive(): array;

    public function save(Clinica $clinica): Clinica;
}
