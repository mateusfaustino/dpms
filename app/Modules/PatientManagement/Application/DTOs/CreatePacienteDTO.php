<?php

namespace App\Modules\PatientManagement\Application\DTOs;

use DateTimeImmutable;

readonly class CreatePacienteDTO
{
    /**
     * @param  array<int, CreateContatoDTO>  $contatos
     */
    public function __construct(
        public string $nome,
        public ?string $primeiroCaso = null,
        public ?string $cpf = null,
        public ?string $email = null,
        public ?DateTimeImmutable $dataNascimento = null,
        public ?string $numeroEndereco = null,
        public ?string $ruaEndereco = null,
        public ?string $bairroEndereco = null,
        public ?string $cidadeEndereco = null,
        public array $contatos = [],
    ) {}
}
