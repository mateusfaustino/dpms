<?php

namespace App\Modules\DentistManagement\Application\Services;

use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\ValueObjects\DentistaListFilters;

class ListDentistasUseCase
{
    public function __construct(private DentistaRepositoryInterface $repository) {}

    public function execute(int $perPage, int $page, ?DentistaListFilters $filters = null): array
    {
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        return [
            ...$this->repository->paginate($perPage, $page, $filters),
            'summary' => $this->repository->summary(),
        ];
    }
}
