<?php

namespace App\Modules\PatientManagement\Domain\Entities;

use DateTimeImmutable;

class Contato
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $pacienteId,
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

    public function getPacienteId(): string
    {
        return $this->pacienteId;
    }

    public function setPacienteId(string $pacienteId): self
    {
        $this->pacienteId = $pacienteId;

        return $this;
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

    public function setWhatsapp(bool $whatsapp): self
    {
        $this->whatsapp = $whatsapp;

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

    public function setCreatedAt(?DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function deactivate(): self
    {
        $this->active = false;

        return $this;
    }
}
