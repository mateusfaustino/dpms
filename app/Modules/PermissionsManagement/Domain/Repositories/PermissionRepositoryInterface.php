<?php

namespace App\Modules\PermissionsManagement\Domain\Repositories;

use App\Modules\PermissionsManagement\Domain\Entities\Permission;

interface PermissionRepositoryInterface
{
    public function findBySlug(string $slug): ?Permission;

    public function save(Permission $permission): Permission;

    public function update(Permission $permission): Permission;
}
