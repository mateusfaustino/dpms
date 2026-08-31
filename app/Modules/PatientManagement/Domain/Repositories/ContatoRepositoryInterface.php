<?php

namespace App\Modules\PatientManagement\Domain\Repositories;

use App\Modules\PatientManagement\Domain\Entities\Contato;

interface ContatoRepositoryInterface
{
    public function findById(string $id): ?Contato;

    /**
     * @return array<int, Contato>
     */
    public function findByPacienteId(string $pacienteId): array;

    public function save(Contato $contato): Contato;

    /**
     * @param  array<int, Contato>  $contatos
     * @return array<int, Contato>
     */
    public function saveMany(array $contatos): array;

    public function update(Contato $contato): Contato;

    public function deactivate(string $id): bool;

    /**
     * Deactivate all contatos for a given paciente.
     */
    public function deactivateByPacienteId(string $pacienteId): int;
}
