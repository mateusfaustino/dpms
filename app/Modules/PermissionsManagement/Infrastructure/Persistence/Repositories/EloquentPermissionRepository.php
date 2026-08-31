<?php

namespace App\Modules\PermissionsManagement\Infrastructure\Persistence\Repositories;

use App\Modules\PermissionsManagement\Domain\Entities\Permission;
use App\Modules\PermissionsManagement\Domain\Repositories\PermissionRepositoryInterface;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Models\EloquentPermissionModel;

class EloquentPermissionRepository implements PermissionRepositoryInterface
{
    public function findBySlug(string $slug): ?Permission
    {
        $model = EloquentPermissionModel::query()
            ->where('slug', $slug)
            ->first();

        return $model instanceof EloquentPermissionModel
            ? $this->toDomain($model)
            : null;
    }

    public function save(Permission $permission): Permission
    {
        $model = EloquentPermissionModel::query()->create([
            'slug' => $permission->getSlug(),
            'description' => $permission->getDescription(),
        ]);

        return $this->toDomain($model);
    }

    public function update(Permission $permission): Permission
    {
        $model = EloquentPermissionModel::query()
            ->where('slug', $permission->getSlug())
            ->firstOrFail();

        $model->update([
            'description' => $permission->getDescription(),
        ]);

        return $this->toDomain($model->refresh());
    }

    private function toDomain(EloquentPermissionModel $model): Permission
    {
        return new Permission(
            slug: (string) $model->slug,
            description: (string) $model->description,
            id: (int) $model->id,
        );
    }
}
