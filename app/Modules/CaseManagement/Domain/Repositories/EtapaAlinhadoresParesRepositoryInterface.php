<?php

namespace App\Modules\CaseManagement\Domain\Repositories;

use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;

interface EtapaAlinhadoresParesRepositoryInterface
{
    public function findById(string $id): ?EtapaAlinhadoresPares;

    public function findByIdForUpdate(string $id): ?EtapaAlinhadoresPares;

    /** @return array<int, EtapaAlinhadoresPares> */
    public function findByCasoId(string $casoId): array;

    /** @return array<int, EtapaAlinhadoresPares> */
    public function findAllActivePending(): array;

    /** @return array<int, EtapaAlinhadoresPares> */
    public function findAllActive(): array;

    /** @param array<int, EtapaAlinhadoresPares> $etapas */
    public function replaceForCaso(string $casoId, array $etapas): void;

    public function deactivateByCasoId(string $casoId): void;

    public function registerDataSaida(string $id, \DateTimeImmutable $dataSaida): void;
}
