<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Application\DTOs\CreateContatoDTO;
use App\Modules\PatientManagement\Application\DTOs\CreatePacienteDTO;
use App\Modules\PatientManagement\Domain\Entities\Contato;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Domain\Services\PacienteDomainService;
use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;

class CreatePacienteUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
        private ContatoRepositoryInterface $contatoRepository,
        private PacienteDomainService $domainService,
    ) {}

    public function execute(CreatePacienteDTO $dto): Paciente
    {
        $this->validate($dto);

        $paciente = new Paciente(
            nome: $dto->nome,
            primeiroCaso: $dto->primeiroCaso,
            cpf: $dto->cpf,
            email: $dto->email,
            dataNascimento: $dto->dataNascimento,
            endereco: new Endereco(
                numero: $dto->numeroEndereco,
                rua: $dto->ruaEndereco,
                bairro: $dto->bairroEndereco,
                cidade: $dto->cidadeEndereco,
            ),
        );

        $paciente = $this->pacienteRepository->save($paciente);

        $this->createContatos($paciente->getId(), $dto->contatos);

        return $paciente;
    }

    private function validate(CreatePacienteDTO $dto): void
    {
        if ($dto->cpf !== null && $dto->cpf !== '') {
            $this->domainService->ensureCpfIsUnique($dto->cpf);
        }

        if ($dto->email !== null && $dto->email !== '') {
            $this->domainService->ensureEmailIsUnique($dto->email);
        }
    }

    /**
     * @param  array<int, CreateContatoDTO>  $contatos
     */
    private function createContatos(string $pacienteId, array $contatos): void
    {
        $domainContatos = [];

        foreach ($contatos as $contatoDto) {
            $domainContatos[] = new Contato(
                pacienteId: $pacienteId,
                numero: $contatoDto->numero,
                whatsapp: $contatoDto->whatsapp,
            );
        }

        if ($domainContatos !== []) {
            $this->contatoRepository->saveMany($domainContatos);
        }
    }
}
