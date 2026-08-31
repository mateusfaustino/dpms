<?php

namespace App\Modules\PermissionsManagement\Infrastructure\Persistence\Repositories;

use App\Modules\PermissionsManagement\Domain\Entities\Permission;
use App\Modules\PermissionsManagement\Domain\Entities\Role;
use App\Modules\PermissionsManagement\Domain\Repositories\RoleRepositoryInterface;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentRoleModel;

class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function findBySlug(string $slug): ?Role
    {
        $model = EloquentRoleModel::query()
            ->with('permissions')
            ->where('slug', $slug)
            ->first();

        return $model instanceof EloquentRoleModel
            ? $this->toDomain($model)
            : null;
    }

    public function findAll(): array
    {
        return EloquentRoleModel::query()
            ->with('permissions')
            ->orderBy('slug')
            ->get()
            ->map(fn (EloquentRoleModel $model): Role => $this->toDomain($model))
            ->all();
    }

    public function save(Role $role): Role
    {
        $model = EloquentRoleModel::query()->create([
            'slug' => $role->getSlug(),
            'name' => $role->getName(),
        ]);

        return $this->toDomain($model->load('permissions'));
    }

    public function update(Role $role): Role
    {
        $model = EloquentRoleModel::query()
            ->where('slug', $role->getSlug())
            ->firstOrFail();

        $model->update([
            'name' => $role->getName(),
        ]);

        return $this->toDomain($model->refresh()->load('permissions'));
    }

    public function syncPermissions(int $roleId, array $permissionIds): bool
    {
        $role = EloquentRoleModel::query()->findOrFail($roleId);
        $changes = $role->permissions()->sync($permissionIds);

        return $changes['attached'] !== []
            || $changes['detached'] !== []
            || $changes['updated'] !== [];
    }

    private function toDomain(EloquentRoleModel $model): Role
    {
        return new Role(
            slug: (string) $model->slug,
            name: (string) $model->name,
            permissions: $model->permissions
                ->map(fn (EloquentPermissionModel $permission): Permission => new Permission(
                    slug: (string) $permission->slug,
                    description: (string) $permission->description,
                    id: (int) $permission->id,
                ))
                ->all(),
            id: (int) $model->id,
        );
    }
}
