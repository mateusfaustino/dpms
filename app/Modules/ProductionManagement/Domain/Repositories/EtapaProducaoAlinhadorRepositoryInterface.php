<?php

namespace App\Modules\ProductionManagement\Domain\Repositories;

use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;

interface EtapaProducaoAlinhadorRepositoryInterface
{
    /**
     * @param  array<int, string>  $etapaAlinhadorIds
     * @return array<int, EtapaProducaoAlinhador>
     */
    public function findByEtapaAlinhadorIds(array $etapaAlinhadorIds): array;

    /** @return array<int, EtapaProducaoAlinhador> */
    public function findHistory(string $etapaAlinhadorId): array;

    public function findCurrentForUpdate(string $etapaAlinhadorId): ?EtapaProducaoAlinhador;

    public function hasHistoryForUpdate(string $etapaAlinhadorId): bool;

    public function save(EtapaProducaoAlinhador $movimento): EtapaProducaoAlinhador;

    public function update(EtapaProducaoAlinhador $movimento): EtapaProducaoAlinhador;
}
