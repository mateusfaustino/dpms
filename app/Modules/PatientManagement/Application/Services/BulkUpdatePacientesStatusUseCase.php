<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;

class BulkUpdatePacientesStatusUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
        private ContatoRepositoryInterface $contatoRepository,
    ) {}

    /**
     * @param  array<int, string>  $ids
     */
    public function execute(array $ids, bool $active): int
    {
        $pacientes = $this->pacienteRepository->findByIds($ids);

        if (count($pacientes) !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'ids' => ['Um ou mais pacientes selecionados nao foram encontrados.'],
            ]);
        }

        $updated = $this->pacienteRepository->updateActiveByIds($ids, $active);

        if (! $active) {
            foreach ($ids as $id) {
                $this->contatoRepository->deactivateByPacienteId($id);
            }
        }

        return $updated;
    }
}
