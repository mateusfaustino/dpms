<?php

namespace App\Modules\DentistManagement\Domain\Entities;

use DateTimeImmutable;

class Clinica
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $nome,
        private ?string $numeroEndereco = null,
        private ?string $ruaEndereco = null,
        private ?string $bairroEndereco = null,
        private ?string $cidadeEndereco = null,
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

    public function getNumeroEndereco(): ?string
    {
        return $this->numeroEndereco;
    }

    public function getRuaEndereco(): ?string
    {
        return $this->ruaEndereco;
    }

    public function getBairroEndereco(): ?string
    {
        return $this->bairroEndereco;
    }

    public function getCidadeEndereco(): ?string
    {
        return $this->cidadeEndereco;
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
