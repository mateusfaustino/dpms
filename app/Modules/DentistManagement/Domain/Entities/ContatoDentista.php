<?php

namespace App\Modules\DentistManagement\Domain\Entities;

use DateTimeImmutable;

class ContatoDentista
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $dentistaId,
        private string $numero,
        private bool $whatsapp = false,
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

    public function getDentistaId(): string
    {
        return $this->dentistaId;
    }

    public function getNumero(): string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): self
    {
        $this->numero = $numero;

        return $this;
    }

    public function isWhatsapp(): bool
    {
        return $this->whatsapp;
    }

    public function setWhatsapp(bool $value): self
    {
        $this->whatsapp = $value;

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
