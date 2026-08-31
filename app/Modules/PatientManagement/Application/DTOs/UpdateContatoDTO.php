<?php

namespace App\Modules\PatientManagement\Application\DTOs;

readonly class UpdateContatoDTO
{
    public function __construct(
        public ?string $id,
        public string $numero,
        public bool $whatsapp = false,
    ) {}
}
