<?php

namespace App\Modules\PermissionsManagement\Domain\Entities;

class Role
{
    /**
     * @param  array<int, Permission>  $permissions
     */
    public function __construct(
        private readonly string $slug,
        private string $name,
        private array $permissions = [],
        private readonly ?int $id = null,
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return array<int, Permission>
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    /**
     * @param  array<int, Permission>  $permissions
     */
    public function setPermissions(array $permissions): self
    {
        $this->permissions = $permissions;

        return $this;
    }
}
