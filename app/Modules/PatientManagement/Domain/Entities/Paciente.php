<?php

namespace App\Modules\PatientManagement\Domain\Entities;

use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;
use DateTimeImmutable;

class Paciente
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $nome,
        private ?string $primeiroCaso = null,
        private ?string $cpf = null,
        private ?string $email = null,
        private ?DateTimeImmutable $dataNascimento = null,
        private ?Endereco $endereco = null,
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

    public function getPrimeiroCaso(): ?string
    {
        return $this->primeiroCaso;
    }

    public function setPrimeiroCaso(?string $primeiroCaso): self
    {
        $this->primeiroCaso = $primeiroCaso;

        return $this;
    }

    public function getCpf(): ?string
    {
        return $this->cpf;
    }

    public function setCpf(?string $cpf): self
    {
        $this->cpf = $cpf;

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

    public function getDataNascimento(): ?DateTimeImmutable
    {
        return $this->dataNascimento;
    }

    public function setDataNascimento(?DateTimeImmutable $dataNascimento): self
    {
        $this->dataNascimento = $dataNascimento;

        return $this;
    }

    public function getEndereco(): ?Endereco
    {
        return $this->endereco;
    }

    public function setEndereco(?Endereco $endereco): self
    {
        $this->endereco = $endereco;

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

    public function activate(): self
    {
        $this->active = true;

        return $this;
    }
}
