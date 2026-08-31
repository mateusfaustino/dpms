<?php

namespace App\Modules\PermissionsManagement\Infrastructure\Persistence\Seeders;

use App\Models\User;
use App\Modules\PermissionsManagement\Application\Services\SyncRolesPermissionsService;
use App\Modules\PermissionsManagement\Domain\Repositories\RoleRepositoryInterface;
use Illuminate\Database\Seeder;

class PermissionsManagementSeeder extends Seeder
{
    /**
     * Run the database seeds for the PermissionsManagement module.
     */
    public function run(
        SyncRolesPermissionsService $syncRolesPermissionsService,
        RoleRepositoryInterface $roleRepository,
    ): void {
        $rolesConfig = config('permissions-management.roles', []);

        if (! is_array($rolesConfig) || $rolesConfig === []) {
            return;
        }

        $syncRolesPermissionsService->sync($rolesConfig);

        foreach ($rolesConfig as $roleSlug => $roleData) {
            if (! is_string($roleSlug) || ! is_array($roleData) || ! isset($roleData['name']) || ! is_string($roleData['name'])) {
                continue;
            }

            $role = $roleRepository->findBySlug($roleSlug);

            User::query()->firstOrCreate(
                ['email' => strtolower($roleSlug).'@dpms.com'],
                [
                    'name' => $roleData['name'],
                    'password' => 'password@123',
                    'role_id' => $role?->getId(),
                ]
            );
        }
    }
}
