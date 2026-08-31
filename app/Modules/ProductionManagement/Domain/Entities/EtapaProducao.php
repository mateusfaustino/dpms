<?php

namespace App\Modules\ProductionManagement\Domain\Entities;

use DateTimeImmutable;
use DomainException;

class EtapaProducao
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $nome,
        private int $indiceEtapa,
    ) {
        $this->rename($nome);
        $this->reorder($indiceEtapa);
    }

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

    public function getIndiceEtapa(): int
    {
        return $this->indiceEtapa;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setCreatedAt(?DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function setUpdatedAt(?DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function rename(string $nome): self
    {
        $nome = trim($nome);
        if ($nome === '') {
            throw new DomainException('O nome da etapa não pode ficar vazio.');
        }

        $this->nome = $nome;

        return $this;
    }

    public function reorder(int $indiceEtapa): self
    {
        if ($indiceEtapa < 1) {
            throw new DomainException('O índice da etapa deve ser maior que zero.');
        }

        $this->indiceEtapa = $indiceEtapa;

        return $this;
    }

    public function deactivate(): self
    {
        if (! $this->active) {
            throw new DomainException('A etapa de produção já está desativada.');
        }

        $this->active = false;

        return $this;
    }

    public function ensureCanBeDeleted(): void
    {
        if ($this->active) {
            throw new DomainException('Desative a etapa de produção antes de excluí-la.');
        }
    }
}
