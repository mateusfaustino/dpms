<?php

namespace App\Modules\CaseManagement\Domain\Repositories;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;

interface CasoRepositoryInterface
{
    public function findById(string $id): ?Caso;

    /** @param array<int, string> $ids
     * @return array<string, Caso>
     */
    public function findByIds(array $ids): array;

    /** @return array<int, Caso> */
    public function findAllActive(): array;

    /** @return array{data: array<int, Caso>, total: int, per_page: int, current_page: int} */
    public function paginate(int $perPage, int $page, ?CasoListFilters $filters = null): array;

    /** @param array<int, string>|null $ids
     * @return array<int, Caso>
     */
    public function findForExport(?CasoListFilters $filters = null, ?array $ids = null): array;

    /** @return array{total: int, active: int, overdue: int, due_soon: int} */
    public function summary(): array;

    /** @param array<int, string> $ids */
    public function updateActiveByIds(array $ids, bool $active): int;

    public function save(Caso $caso): Caso;

    public function update(Caso $caso): Caso;
}
