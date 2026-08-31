<?php

namespace App\Modules\DentistManagement\Application\DTOs;

readonly class SaveDentistaDTO
{
    /** @param array<int, ContatoDentistaDTO> $contatos */
    public function __construct(
        public string $nome,
        public ?string $cro,
        public ?string $email,
        public ?string $clinicaId,
        public ?ClinicaDTO $novaClinica,
        public array $contatos,
        public ?string $id = null,
    ) {}
}
