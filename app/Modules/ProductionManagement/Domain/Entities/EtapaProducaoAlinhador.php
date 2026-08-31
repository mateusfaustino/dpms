<?php

namespace App\Modules\ProductionManagement\Domain\Entities;

use DateTimeImmutable;
use DomainException;

class EtapaProducaoAlinhador
{
    private ?string $id = null;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $etapaAlinhadorId,
        private string $etapaProducaoId,
        private DateTimeImmutable $iniciadoEm,
        private ?DateTimeImmutable $concluidoEm = null,
    ) {
        if ($concluidoEm !== null && $concluidoEm < $iniciadoEm) {
            throw new DomainException('O término não pode ser anterior ao início da etapa.');
        }
    }

    public function concluir(DateTimeImmutable $concluidoEm): self
    {
        if ($this->concluidoEm !== null) {
            throw new DomainException('Esta etapa de produção já foi concluída.');
        }

        if ($concluidoEm < $this->iniciadoEm) {
            throw new DomainException('O término não pode ser anterior ao início da etapa.');
        }

        $this->concluidoEm = $concluidoEm;

        return $this;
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

    public function getEtapaAlinhadorId(): string
    {
        return $this->etapaAlinhadorId;
    }

    public function getEtapaProducaoId(): string
    {
        return $this->etapaProducaoId;
    }

    public function getIniciadoEm(): DateTimeImmutable
    {
        return $this->iniciadoEm;
    }

    public function getConcluidoEm(): ?DateTimeImmutable
    {
        return $this->concluidoEm;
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
}
