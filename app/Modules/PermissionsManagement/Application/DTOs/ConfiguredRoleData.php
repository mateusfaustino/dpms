<?php

namespace App\Modules\PermissionsManagement\Application\DTOs;

class ConfiguredRoleData
{
    /**
     * @param  array<int, string>  $permissionSlugs
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly array $permissionSlugs,
    ) {}
}
