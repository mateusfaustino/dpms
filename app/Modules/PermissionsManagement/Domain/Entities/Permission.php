<?php

namespace App\Modules\PermissionsManagement\Domain\Entities;

class Permission
{
    public function __construct(
        private readonly string $slug,
        private string $description,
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

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }
}
