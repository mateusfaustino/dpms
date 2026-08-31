<?php

namespace App\Modules\CaseManagement\Domain\Enums;

enum FormaPagamento: string
{
    case ESPECIE = 'ESPECIE';
    case PIX = 'PIX';
    case CARTAO_DEBITO = 'CARTAO_DEBITO';
    case CARTAO_CREDITO = 'CARTAO_CREDITO';
    case TRANSFERENCIA_BANCARIA = 'TRANSFERENCIA_BANCARIA';
    case BOLETO_BANCARIO = 'BOLETO_BANCARIO';

    public function label(): string
    {
        return match ($this) {
            self::ESPECIE => 'Espécie',
            self::PIX => 'PIX',
            self::CARTAO_DEBITO => 'Cartão de débito',
            self::CARTAO_CREDITO => 'Cartão de crédito',
            self::TRANSFERENCIA_BANCARIA => 'Transferência bancária',
            self::BOLETO_BANCARIO => 'Boleto bancário',
        };
    }
}
