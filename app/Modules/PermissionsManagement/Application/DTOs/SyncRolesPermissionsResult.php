<?php

namespace App\Modules\PermissionsManagement\Application\DTOs;

class SyncRolesPermissionsResult
{
    /**
     * @param  array<int, string>  $createdRoles
     * @param  array<int, string>  $updatedRoles
     * @param  array<int, string>  $createdPermissions
     * @param  array<int, string>  $updatedPermissions
     * @param  array<int, string>  $updatedRolePermissions
     * @param  array<int, string>  $orphanRoles
     */
    public function __construct(
        public readonly array $createdRoles,
        public readonly array $updatedRoles,
        public readonly array $createdPermissions,
        public readonly array $updatedPermissions,
        public readonly array $updatedRolePermissions,
        public readonly array $orphanRoles,
    ) {}

    public function hasChanges(): bool
    {
        return $this->createdRoles !== []
            || $this->updatedRoles !== []
            || $this->createdPermissions !== []
            || $this->updatedPermissions !== []
            || $this->updatedRolePermissions !== []
            || $this->orphanRoles !== [];
    }
}
