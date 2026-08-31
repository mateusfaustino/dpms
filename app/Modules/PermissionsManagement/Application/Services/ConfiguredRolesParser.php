<?php

namespace App\Modules\PermissionsManagement\Application\Services;

use App\Modules\PermissionsManagement\Application\DTOs\ConfiguredRoleData;
use InvalidArgumentException;

class ConfiguredRolesParser
{
    /**
     * @param  array<string, array{name?: string, permissions?: array<int, string>}>  $rolesConfig
     * @return array<int, ConfiguredRoleData>
     */
    public function parse(array $rolesConfig): array
    {
        $roles = [];

        foreach ($rolesConfig as $slug => $roleData) {
            if (! is_string($slug) || trim($slug) === '') {
                throw new InvalidArgumentException('Every configured role must have a non-empty slug.');
            }

            $name = $roleData['name'] ?? null;
            $permissions = $roleData['permissions'] ?? null;

            if (! is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException("Role [{$slug}] must have a non-empty name.");
            }

            if (! is_array($permissions)) {
                throw new InvalidArgumentException("Role [{$slug}] must define a permissions array.");
            }

            $permissionSlugs = [];

            foreach ($permissions as $permissionSlug) {
                if (! is_string($permissionSlug) || trim($permissionSlug) === '') {
                    throw new InvalidArgumentException("Role [{$slug}] has an invalid permission slug.");
                }

                $permissionSlugs[] = $permissionSlug;
            }

            $roles[] = new ConfiguredRoleData(
                slug: $slug,
                name: $name,
                permissionSlugs: array_values(array_unique($permissionSlugs)),
            );
        }

        return $roles;
    }
}
