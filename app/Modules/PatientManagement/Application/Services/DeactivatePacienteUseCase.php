<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;

class DeactivatePacienteUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
        private ContatoRepositoryInterface $contatoRepository,
    ) {}

    public function execute(string $id): void
    {
        $paciente = $this->pacienteRepository->findById($id);

        if ($paciente === null) {
            throw ValidationException::withMessages([
                'id' => ['Paciente nao encontrado.'],
            ]);
        }

        if (! $paciente->isActive()) {
            throw ValidationException::withMessages([
                'id' => ['Paciente ja esta desativado.'],
            ]);
        }

        $paciente->deactivate();
        $this->pacienteRepository->update($paciente);

        $this->contatoRepository->deactivateByPacienteId($id);
    }
}
