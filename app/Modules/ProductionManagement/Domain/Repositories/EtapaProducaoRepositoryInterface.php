<?php

namespace App\Modules\ProductionManagement\Domain\Repositories;

use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;

interface EtapaProducaoRepositoryInterface
{
    /** @return array<int, EtapaProducao> */
    public function findAllOrdered(): array;

    /** @return array<int, EtapaProducao> */
    public function findAllActiveOrdered(): array;

    public function findById(string $id): ?EtapaProducao;

    public function nextIndex(): int;

    public function save(EtapaProducao $etapa): EtapaProducao;

    public function update(EtapaProducao $etapa): EtapaProducao;

    /** @param array<int, EtapaProducao> $etapas */
    public function updateOrder(array $etapas): void;

    public function delete(EtapaProducao $etapa): bool;
}
