<?php

namespace App\Modules\DentistManagement\Domain\Repositories;

use App\Modules\DentistManagement\Domain\Entities\ContatoDentista;

interface ContatoDentistaRepositoryInterface
{
    /** @return array<int, ContatoDentista> */
    public function findByDentistaId(string $dentistaId): array;

    public function save(ContatoDentista $contato): ContatoDentista;

    public function update(ContatoDentista $contato): ContatoDentista;

    public function deactivate(string $id): bool;

    public function deactivateByDentistaId(string $dentistaId): int;
}
