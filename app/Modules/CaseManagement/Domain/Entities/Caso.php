<?php

namespace App\Modules\CaseManagement\Domain\Entities;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use DateTimeImmutable;
use DomainException;

class Caso
{
    private ?string $id = null;

    private bool $active = true;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        private string $dentistaId,
        private string $tratamento,
        private string $pacienteId,
        private string $valor,
        private FormaPagamento $formaPagamento,
        private DateTimeImmutable $prazoEntrega,
        private ?string $notaFiscal = null,
        private ?string $observacoes = null,
    ) {
        $this->update($dentistaId, $tratamento, $pacienteId, $valor, $formaPagamento, $prazoEntrega, $notaFiscal, $observacoes);
    }

    public function update(
        string $dentistaId,
        string $tratamento,
        string $pacienteId,
        string $valor,
        FormaPagamento $formaPagamento,
        DateTimeImmutable $prazoEntrega,
        ?string $notaFiscal,
        ?string $observacoes,
    ): self {
        if (trim($tratamento) === '') {
            throw new DomainException('Informe o tratamento do caso.');
        }

        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $valor) !== 1) {
            throw new DomainException('O valor do caso deve ser um número positivo com até duas casas decimais.');
        }

        [$whole, $fraction] = array_pad(explode('.', $valor, 2), 2, '');

        $this->dentistaId = $dentistaId;
        $this->tratamento = trim($tratamento);
        $this->pacienteId = $pacienteId;
        $this->valor = ltrim($whole, '0') ?: '0';
        $this->valor .= '.'.str_pad($fraction, 2, '0');
        $this->formaPagamento = $formaPagamento;
        $this->prazoEntrega = $prazoEntrega;
        $this->notaFiscal = $notaFiscal === null ? null : trim($notaFiscal);
        $this->observacoes = $observacoes === null ? null : trim($observacoes);

        return $this;
    }

    public function deactivate(): self
    {
        if (! $this->active) {
            throw new DomainException('O caso já está desativado.');
        }

        $this->active = false;

        return $this;
    }

    public function activate(): self
    {
        if ($this->active) {
            throw new DomainException('O caso ja esta ativo.');
        }

        $this->active = true;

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

    public function getDentistaId(): string
    {
        return $this->dentistaId;
    }

    public function getTratamento(): string
    {
        return $this->tratamento;
    }

    public function getPacienteId(): string
    {
        return $this->pacienteId;
    }

    public function getValor(): string
    {
        return $this->valor;
    }

    public function getFormaPagamento(): FormaPagamento
    {
        return $this->formaPagamento;
    }

    public function getPrazoEntrega(): DateTimeImmutable
    {
        return $this->prazoEntrega;
    }

    public function getNotaFiscal(): ?string
    {
        return $this->notaFiscal;
    }

    public function getObservacoes(): ?string
    {
        return $this->observacoes;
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
