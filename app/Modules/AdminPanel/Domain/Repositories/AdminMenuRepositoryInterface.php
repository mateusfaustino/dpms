<?php

namespace App\Modules\AdminPanel\Domain\Repositories;

interface AdminMenuRepositoryInterface
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array;
}
