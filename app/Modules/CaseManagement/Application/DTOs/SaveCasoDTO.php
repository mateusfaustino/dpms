<?php

namespace App\Modules\CaseManagement\Application\DTOs;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use DateTimeImmutable;

readonly class SaveCasoDTO
{
    /** @param array<int, EtapaAlinhadoresParesDTO> $etapas */
    public function __construct(
        public string $dentistaId,
        public string $tratamento,
        public string $pacienteId,
        public string $valor,
        public FormaPagamento $formaPagamento,
        public DateTimeImmutable $prazoEntrega,
        public ?string $notaFiscal,
        public ?string $observacoes,
        public array $etapas,
        public ?string $id = null,
    ) {}
}
