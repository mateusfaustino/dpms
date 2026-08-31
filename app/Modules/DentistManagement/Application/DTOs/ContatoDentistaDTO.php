<?php

namespace App\Modules\DentistManagement\Application\DTOs;

readonly class ContatoDentistaDTO
{
    public function __construct(public ?string $id, public string $numero, public bool $whatsapp = false) {}
}
