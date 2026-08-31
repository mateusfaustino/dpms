<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Domain\Entities\Contato;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;

class GetPacienteDetailUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
        private ContatoRepositoryInterface $contatoRepository,
    ) {}

    /**
     * @return array{paciente: Paciente, contatos: array<int, Contato>}
     */
    public function execute(string $id): array
    {
        $paciente = $this->pacienteRepository->findById($id);

        if ($paciente === null) {
            throw ValidationException::withMessages([
                'id' => ['Paciente nao encontrado.'],
            ]);
        }

        $contatos = $this->contatoRepository->findByPacienteId($id);

        return [
            'paciente' => $paciente,
            'contatos' => $contatos,
        ];
    }
}
