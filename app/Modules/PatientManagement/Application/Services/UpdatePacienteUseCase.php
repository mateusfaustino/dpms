<?php

namespace App\Modules\PatientManagement\Application\Services;

use App\Modules\PatientManagement\Application\DTOs\UpdatePacienteDTO;
use App\Modules\PatientManagement\Domain\Entities\Contato;
use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Domain\Services\PacienteDomainService;
use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;
use Illuminate\Validation\ValidationException;

class UpdatePacienteUseCase
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
        private ContatoRepositoryInterface $contatoRepository,
        private PacienteDomainService $domainService,
    ) {}

    public function execute(UpdatePacienteDTO $dto): void
    {
        $paciente = $this->pacienteRepository->findById($dto->id);

        if ($paciente === null) {
            throw ValidationException::withMessages([
                'id' => ['Paciente nao encontrado.'],
            ]);
        }

        $this->validate($dto);
        $existingContatos = $this->validateContatos($dto);

        $paciente
            ->setNome($dto->nome)
            ->setPrimeiroCaso($dto->primeiroCaso)
            ->setCpf($dto->cpf)
            ->setEmail($dto->email)
            ->setDataNascimento($dto->dataNascimento)
            ->setEndereco(new Endereco(
                numero: $dto->numeroEndereco,
                rua: $dto->ruaEndereco,
                bairro: $dto->bairroEndereco,
                cidade: $dto->cidadeEndereco,
            ));

        $this->pacienteRepository->update($paciente);
        $this->syncContatos($dto, $existingContatos);
    }

    private function validate(UpdatePacienteDTO $dto): void
    {
        if ($dto->cpf !== null && $dto->cpf !== '') {
            $this->domainService->ensureCpfIsUnique($dto->cpf, $dto->id);
        }

        if ($dto->email !== null && $dto->email !== '') {
            $this->domainService->ensureEmailIsUnique($dto->email, $dto->id);
        }
    }

    /**
     * @return array<string, Contato>
     */
    private function validateContatos(UpdatePacienteDTO $dto): array
    {
        $existingContatos = $this->contatoRepository->findByPacienteId($dto->id);
        $existingContatosById = [];

        foreach ($existingContatos as $existingContato) {
            $existingContatosById[$existingContato->getId()] = $existingContato;
        }

        foreach ($dto->contatos as $contatoDto) {
            if (
                $contatoDto->id !== null
                && $contatoDto->id !== ''
                && ! isset($existingContatosById[$contatoDto->id])
            ) {
                throw ValidationException::withMessages([
                    'contatos' => ['Contato invalido para este paciente.'],
                ]);
            }
        }

        return $existingContatosById;
    }

    /**
     * @param  array<string, Contato>  $existingContatosById
     */
    private function syncContatos(UpdatePacienteDTO $dto, array $existingContatosById): void
    {
        $submittedContatoIds = [];

        foreach ($dto->contatos as $contatoDto) {
            if ($contatoDto->id === null || $contatoDto->id === '') {
                $this->contatoRepository->save(new Contato(
                    pacienteId: $dto->id,
                    numero: $contatoDto->numero,
                    whatsapp: $contatoDto->whatsapp,
                ));

                continue;
            }

            $submittedContatoIds[] = $contatoDto->id;
            $existingContato = $existingContatosById[$contatoDto->id];

            $existingContato
                ->setNumero($contatoDto->numero)
                ->setWhatsapp($contatoDto->whatsapp)
                ->setActive(true);

            $this->contatoRepository->update($existingContato);
        }

        foreach ($existingContatosById as $existingContato) {
            $existingContatoId = $existingContato->getId();

            if ($existingContatoId === null || in_array($existingContatoId, $submittedContatoIds, true)) {
                continue;
            }

            if ($existingContato->isActive()) {
                $this->contatoRepository->deactivate($existingContatoId);
            }
        }
    }
}
