<?php

namespace App\Modules\PatientManagement\Domain\ValueObjects;

readonly class Endereco
{
    public function __construct(
        public ?string $numero = null,
        public ?string $rua = null,
        public ?string $bairro = null,
        public ?string $cidade = null,
    ) {}
}
