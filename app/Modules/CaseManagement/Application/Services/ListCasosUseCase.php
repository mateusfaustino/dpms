<?php

namespace App\Modules\CaseManagement\Application\Services;

use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;

class ListCasosUseCase
{
    public function __construct(private CasoRepositoryInterface $casos) {}

    public function execute(int $perPage, int $page, ?CasoListFilters $filters = null): array
    {
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        return [
            ...$this->casos->paginate($perPage, $page, $filters),
            'summary' => $this->casos->summary(),
        ];
    }
}
