<?php

namespace App\Modules\DentistManagement\Domain\Repositories;

use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\ValueObjects\DentistaListFilters;

interface DentistaRepositoryInterface
{
    public function findById(string $id): ?Dentista;

    /**
     * @param  array<int, string>  $ids
     * @return array<string, Dentista>
     */
    public function findByIds(array $ids): array;

    /** @return array<int, Dentista> */
    public function findAllActive(): array;

    /** @return array{data: array<int, array{dentista: Dentista, clinica_nome: ?string}>, total: int, per_page: int, current_page: int} */
    public function paginate(int $perPage, int $page, ?DentistaListFilters $filters = null): array;

    /** @param array<int, string>|null $ids
     * @return array<int, array{dentista: Dentista, clinica_nome: ?string}>
     */
    public function findForExport(?DentistaListFilters $filters = null, ?array $ids = null): array;

    /** @return array{total: int, active: int, with_clinic: int, missing_email: int} */
    public function summary(): array;

    public function findByCro(string $cro): ?Dentista;

    public function findByEmail(string $email): ?Dentista;

    public function save(Dentista $dentista): Dentista;

    public function update(Dentista $dentista): Dentista;

    /** @param array<int, string> $ids */
    public function updateActiveByIds(array $ids, bool $active): int;
}
