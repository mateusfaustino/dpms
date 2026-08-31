<?php

namespace App\Modules\PermissionsManagement\Infrastructure\Providers;

use App\Modules\PermissionsManagement\Domain\Repositories\PermissionRepositoryInterface;
use App\Modules\PermissionsManagement\Domain\Repositories\RoleRepositoryInterface;
use App\Modules\PermissionsManagement\Infrastructure\Commands\SyncRolesPermissionsCommand;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Repositories\EloquentPermissionRepository;
use App\Modules\PermissionsManagement\Infrastructure\Persistence\Repositories\EloquentRoleRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PermissionsManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoleRepositoryInterface::class, EloquentRoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, EloquentPermissionRepository::class);

        $this->mergeConfigFrom(
            __DIR__.'/../Config/Roles.php',
            'permissions-management.roles'
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Persistence/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncRolesPermissionsCommand::class,
            ]);
        }

        $this->definePermissionGates();
    }

    private function definePermissionGates(): void
    {
        foreach ($this->configuredPermissionSlugs() as $permissionSlug) {
            Gate::define($permissionSlug, static function ($user) use ($permissionSlug): bool {
                return method_exists($user, 'hasPermission') && $user->hasPermission($permissionSlug);
            });
        }
    }

    /**
     * @return array<int, string>
     */
    private function configuredPermissionSlugs(): array
    {
        $rolesConfig = config('permissions-management.roles', []);
        $permissionSlugs = [];

        if (! is_array($rolesConfig)) {
            return [];
        }

        foreach ($rolesConfig as $roleData) {
            if (! is_array($roleData) || ! isset($roleData['permissions']) || ! is_array($roleData['permissions'])) {
                continue;
            }

            foreach ($roleData['permissions'] as $permissionSlug) {
                if (is_string($permissionSlug) && trim($permissionSlug) !== '') {
                    $permissionSlugs[] = $permissionSlug;
                }
            }
        }

        return array_values(array_unique($permissionSlugs));
    }
}
