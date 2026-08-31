<?php

namespace App\Modules\CaseManagement\Domain\Entities;

use DateTimeImmutable;
use DomainException;

class EtapaAlinhadoresPares
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private int $etapa,
        private string $casoId,
        private DateTimeImmutable $prazoSaida,
        private ?DateTimeImmutable $dataSaida = null,
    ) {
        if ($etapa < 1) {
            throw new DomainException('O número da etapa deve ser maior que zero.');
        }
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

    public function getEtapa(): int
    {
        return $this->etapa;
    }

    public function getCasoId(): string
    {
        return $this->casoId;
    }

    public function getPrazoSaida(): DateTimeImmutable
    {
        return $this->prazoSaida;
    }

    public function getDataSaida(): ?DateTimeImmutable
    {
        return $this->dataSaida;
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
