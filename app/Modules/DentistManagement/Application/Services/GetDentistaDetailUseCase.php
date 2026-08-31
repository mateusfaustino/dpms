<?php

namespace App\Modules\DentistManagement\Application\Services;

use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use Illuminate\Validation\ValidationException;

class GetDentistaDetailUseCase
{
    public function __construct(private DentistaRepositoryInterface $dentistas, private ClinicaRepositoryInterface $clinicas, private ContatoDentistaRepositoryInterface $contatos) {}

    public function execute(string $id): array
    {
        $dentista = $this->dentistas->findById($id);
        if ($dentista === null) {
            throw ValidationException::withMessages(['id' => ['Dentista não encontrado.']]);
        }

        return ['dentista' => $dentista, 'clinica' => $dentista->getClinicaId() ? $this->clinicas->findById($dentista->getClinicaId()) : null,
            'contatos' => $this->contatos->findByDentistaId($id)];
    }
}
