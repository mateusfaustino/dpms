<?php

namespace App\Modules\PermissionsManagement\Domain\Repositories;

use App\Modules\PermissionsManagement\Domain\Entities\Role;

interface RoleRepositoryInterface
{
    public function findBySlug(string $slug): ?Role;

    /**
     * @return array<int, Role>
     */
    public function findAll(): array;

    public function save(Role $role): Role;

    public function update(Role $role): Role;

    /**
     * @param  array<int, int>  $permissionIds
     */
    public function syncPermissions(int $roleId, array $permissionIds): bool;
}
