<?php

namespace App\Modules\DentistManagement\Domain\Entities;

use DateTimeImmutable;

class Dentista
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $nome,
        private ?string $cro = null,
        private ?string $email = null,
        private ?string $clinicaId = null,
    ) {}

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): self
    {
        $this->nome = $nome;

        return $this;
    }

    public function getCro(): ?string
    {
        return $this->cro;
    }

    public function setCro(?string $cro): self
    {
        $this->cro = $cro;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getClinicaId(): ?string
    {
        return $this->clinicaId;
    }

    public function setClinicaId(?string $clinicaId): self
    {
        $this->clinicaId = $clinicaId;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function deactivate(): self
    {
        $this->active = false;

        return $this;
    }

    public function activate(): self
    {
        $this->active = true;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeImmutable $value): self
    {
        $this->createdAt = $value;

        return $this;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeImmutable $value): self
    {
        $this->updatedAt = $value;

        return $this;
    }
}
