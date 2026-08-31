<?php

namespace App\Modules\PermissionsManagement\Application\Services;

use App\Modules\PermissionsManagement\Application\DTOs\ConfiguredRoleData;
use App\Modules\PermissionsManagement\Application\DTOs\SyncRolesPermissionsResult;
use App\Modules\PermissionsManagement\Domain\Entities\Permission;
use App\Modules\PermissionsManagement\Domain\Entities\Role;
use App\Modules\PermissionsManagement\Domain\Repositories\PermissionRepositoryInterface;
use App\Modules\PermissionsManagement\Domain\Repositories\RoleRepositoryInterface;

class SyncRolesPermissionsService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
        private readonly PermissionRepositoryInterface $permissionRepository,
        private readonly ConfiguredRolesParser $configuredRolesParser,
    ) {}

    /**
     * @param  array<string, array{name?: string, permissions?: array<int, string>}>  $rolesConfig
     */
    public function sync(array $rolesConfig): SyncRolesPermissionsResult
    {
        $configuredRoles = $this->configuredRolesParser->parse($rolesConfig);

        $createdRoles = [];
        $updatedRoles = [];
        $createdPermissions = [];
        $updatedPermissions = [];
        $updatedRolePermissions = [];

        foreach ($configuredRoles as $configuredRole) {
            $permissionIds = $this->syncPermissionsForRole(
                $configuredRole,
                $createdPermissions,
                $updatedPermissions,
            );

            $role = $this->syncRole($configuredRole, $createdRoles, $updatedRoles);

            if ($role->getId() !== null) {
                $permissionsChanged = $this->roleRepository->syncPermissions(
                    $role->getId(),
                    $permissionIds,
                );

                if ($permissionsChanged) {
                    $updatedRolePermissions[] = $configuredRole->slug;
                }
            }
        }

        $orphanRoles = $this->findOrphanRoleSlugs($configuredRoles);

        return new SyncRolesPermissionsResult(
            createdRoles: $createdRoles,
            updatedRoles: $updatedRoles,
            createdPermissions: $createdPermissions,
            updatedPermissions: $updatedPermissions,
            updatedRolePermissions: $updatedRolePermissions,
            orphanRoles: $orphanRoles,
        );
    }

    /**
     * @param  array<int, string>  $createdPermissions
     * @param  array<int, string>  $updatedPermissions
     * @return array<int, int>
     */
    private function syncPermissionsForRole(
        ConfiguredRoleData $configuredRole,
        array &$createdPermissions,
        array &$updatedPermissions,
    ): array {
        $permissionIds = [];

        foreach ($configuredRole->permissionSlugs as $permissionSlug) {
            $permission = $this->permissionRepository->findBySlug($permissionSlug);

            if ($permission === null) {
                $permission = $this->permissionRepository->save(
                    new Permission(
                        slug: $permissionSlug,
                        description: $permissionSlug,
                    )
                );

                $createdPermissions[] = $permissionSlug;
            } elseif ($permission->getDescription() !== $permissionSlug) {
                $permission->setDescription($permissionSlug);
                $this->permissionRepository->update($permission);
                $updatedPermissions[] = $permissionSlug;
            }

            if ($permission->getId() !== null) {
                $permissionIds[] = $permission->getId();
            }
        }

        return $permissionIds;
    }

    /**
     * @param  array<int, string>  $createdRoles
     * @param  array<int, string>  $updatedRoles
     */
    private function syncRole(
        ConfiguredRoleData $configuredRole,
        array &$createdRoles,
        array &$updatedRoles,
    ): Role {
        $role = $this->roleRepository->findBySlug($configuredRole->slug);

        if ($role === null) {
            $createdRoles[] = $configuredRole->slug;

            return $this->roleRepository->save(
                new Role(
                    slug: $configuredRole->slug,
                    name: $configuredRole->name,
                )
            );
        }

        if ($role->getName() !== $configuredRole->name) {
            $role->setName($configuredRole->name);
            $role = $this->roleRepository->update($role);
            $updatedRoles[] = $configuredRole->slug;
        }

        return $role;
    }

    /**
     * @param  array<int, ConfiguredRoleData>  $configuredRoles
     * @return array<int, string>
     */
    private function findOrphanRoleSlugs(array $configuredRoles): array
    {
        $configuredSlugs = array_map(
            static fn (ConfiguredRoleData $role): string => $role->slug,
            $configuredRoles,
        );

        $orphanRoles = [];

        foreach ($this->roleRepository->findAll() as $role) {
            if (! in_array($role->getSlug(), $configuredSlugs, true)) {
                $orphanRoles[] = $role->getSlug();
            }
        }

        return $orphanRoles;
    }
}
