<?php

namespace App\Modules\PatientManagement\Application\DTOs;

readonly class CreateContatoDTO
{
    public function __construct(
        public string $numero,
        public bool $whatsapp = false,
    ) {}
}
