<?php

namespace App\Modules\DentistManagement\Application\DTOs;

readonly class ClinicaDTO
{
    public function __construct(
        public string $nome,
        public ?string $numeroEndereco = null,
        public ?string $ruaEndereco = null,
        public ?string $bairroEndereco = null,
        public ?string $cidadeEndereco = null,
    ) {}
}
