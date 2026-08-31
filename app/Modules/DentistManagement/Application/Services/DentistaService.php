<?php

namespace App\Modules\DentistManagement\Application\Services;

use App\Modules\DentistManagement\Application\Contracts\TransactionManagerInterface;
use App\Modules\DentistManagement\Application\DTOs\ClinicaDTO;
use App\Modules\DentistManagement\Application\DTOs\SaveDentistaDTO;
use App\Modules\DentistManagement\Domain\Entities\Clinica;
use App\Modules\DentistManagement\Domain\Entities\ContatoDentista;
use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\Services\DentistaDomainService;
use Illuminate\Validation\ValidationException;

class DentistaService
{
    public function __construct(
        private DentistaRepositoryInterface $dentistas,
        private ClinicaRepositoryInterface $clinicas,
        private ContatoDentistaRepositoryInterface $contatos,
        private DentistaDomainService $domainService,
        private TransactionManagerInterface $transactions,
    ) {}

    public function create(SaveDentistaDTO $dto): Dentista
    {
        return $this->transactions->run(function () use ($dto): Dentista {
            $this->domainService->ensureUnique($dto->cro, $dto->email);
            $clinicaId = $this->resolveClinica($dto->clinicaId, $dto->novaClinica);
            $dentista = $this->dentistas->save(new Dentista($dto->nome, $dto->cro, $dto->email, $clinicaId));
            foreach ($dto->contatos as $contato) {
                $this->contatos->save(new ContatoDentista($dentista->getId(), $contato->numero, $contato->whatsapp));
            }

            return $dentista;
        });
    }

    public function update(SaveDentistaDTO $dto): Dentista
    {
        return $this->transactions->run(function () use ($dto): Dentista {
            $dentista = $dto->id === null ? null : $this->dentistas->findById($dto->id);
            if ($dentista === null) {
                throw ValidationException::withMessages(['id' => ['Dentista não encontrado.']]);
            }
            $this->domainService->ensureUnique($dto->cro, $dto->email, $dto->id);
            $clinicaId = $this->resolveClinica($dto->clinicaId, $dto->novaClinica);
            $dentista->setNome($dto->nome)->setCro($dto->cro)->setEmail($dto->email)->setClinicaId($clinicaId);
            $saved = $this->dentistas->update($dentista);
            $this->syncContatos($dto);

            return $saved;
        });
    }

    private function resolveClinica(?string $clinicaId, ?ClinicaDTO $nova): ?string
    {
        if ($nova !== null) {
            return $this->clinicas->save(new Clinica(
                $nova->nome,
                $nova->numeroEndereco,
                $nova->ruaEndereco,
                $nova->bairroEndereco,
                $nova->cidadeEndereco,
            ))->getId();
        }
        if ($clinicaId !== null && $this->clinicas->findById($clinicaId) === null) {
            throw ValidationException::withMessages(['clinica_id' => ['A clínica selecionada não está disponível.']]);
        }

        return $clinicaId;
    }

    private function syncContatos(SaveDentistaDTO $dto): void
    {
        $existing = [];
        foreach ($this->contatos->findByDentistaId($dto->id) as $contato) {
            $existing[$contato->getId()] = $contato;
        }
        $submitted = [];
        foreach ($dto->contatos as $item) {
            if ($item->id === null) {
                $this->contatos->save(new ContatoDentista($dto->id, $item->numero, $item->whatsapp));

                continue;
            }
            if (! isset($existing[$item->id])) {
                throw ValidationException::withMessages(['contatos' => ['Um dos contatos não pertence a este dentista.']]);
            }
            $submitted[] = $item->id;
            $existing[$item->id]->setNumero($item->numero)->setWhatsapp($item->whatsapp)->setActive(true);
            $this->contatos->update($existing[$item->id]);
        }
        foreach ($existing as $id => $contato) {
            if ($contato->isActive() && ! in_array($id, $submitted, true)) {
                $this->contatos->deactivate($id);
            }
        }
    }
}
