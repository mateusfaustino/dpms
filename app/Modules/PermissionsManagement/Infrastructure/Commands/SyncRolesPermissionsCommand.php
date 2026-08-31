<?php

namespace App\Modules\PermissionsManagement\Infrastructure\Commands;

use App\Modules\PermissionsManagement\Application\Services\SyncRolesPermissionsService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SyncRolesPermissionsCommand extends Command
{
    protected $signature = 'permissions:sync-roles-permissions';

    protected $aliases = [
        'auth:sync',
        'auth:sync-roles-permissions',
    ];

    protected $description = 'Synchronize roles and permissions from PermissionsManagement config to the database';

    public function handle(SyncRolesPermissionsService $syncRolesPermissionsService): int
    {
        $rolesConfig = config('permissions-management.roles', []);

        if (! is_array($rolesConfig) || $rolesConfig === []) {
            $this->error('No roles configuration found. Check app/Modules/PermissionsManagement/Infrastructure/Config/Roles.php');

            return self::FAILURE;
        }

        try {
            $result = $syncRolesPermissionsService->sync($rolesConfig);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($result->createdPermissions as $permissionSlug) {
            $this->info("Created permission: {$permissionSlug}");
        }

        foreach ($result->updatedPermissions as $permissionSlug) {
            $this->info("Updated permission description: {$permissionSlug}");
        }

        foreach ($result->createdRoles as $roleSlug) {
            $this->info("Created role: {$roleSlug}");
        }

        foreach ($result->updatedRoles as $roleSlug) {
            $this->info("Updated role: {$roleSlug}");
        }

        foreach ($result->updatedRolePermissions as $roleSlug) {
            $this->info("Synchronized permissions for role: {$roleSlug}");
        }

        foreach ($result->orphanRoles as $roleSlug) {
            $this->warn("Role [{$roleSlug}] exists in database but not in config. Remove it manually if it is no longer used.");
        }

        $this->info(
            $result->hasChanges()
                ? 'Roles and permissions synchronized successfully.'
                : 'Roles and permissions are already synchronized.'
        );

        return self::SUCCESS;
    }
}
