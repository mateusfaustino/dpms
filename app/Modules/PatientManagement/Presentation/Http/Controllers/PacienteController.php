<?php

namespace App\Modules\PatientManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PatientManagement\Application\DTOs\CreateContatoDTO;
use App\Modules\PatientManagement\Application\DTOs\CreatePacienteDTO;
use App\Modules\PatientManagement\Application\DTOs\UpdateContatoDTO;
use App\Modules\PatientManagement\Application\DTOs\UpdatePacienteDTO;
use App\Modules\PatientManagement\Application\Services\BulkUpdatePacientesStatusUseCase;
use App\Modules\PatientManagement\Application\Services\CreatePacienteUseCase;
use App\Modules\PatientManagement\Application\Services\DeactivatePacienteUseCase;
use App\Modules\PatientManagement\Application\Services\ExportPacientesUseCase;
use App\Modules\PatientManagement\Application\Services\GetPacienteDetailUseCase;
use App\Modules\PatientManagement\Application\Services\ListPacientesUseCase;
use App\Modules\PatientManagement\Application\Services\UpdatePacienteUseCase;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;
use App\Modules\PatientManagement\Presentation\Http\Requests\BulkUpdatePacientesStatusRequest;
use App\Modules\PatientManagement\Presentation\Http\Requests\ExportPacientesRequest;
use App\Modules\PatientManagement\Presentation\Http\Requests\ListPacientesRequest;
use App\Modules\PatientManagement\Presentation\Http\Requests\StorePacienteRequest;
use App\Modules\PatientManagement\Presentation\Http\Requests\UpdatePacienteRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PacienteController extends Controller
{
    public function __construct(
        private readonly ListPacientesUseCase $listPacientesUseCase,
        private readonly CreatePacienteUseCase $createPacienteUseCase,
        private readonly GetPacienteDetailUseCase $getPacienteDetailUseCase,
        private readonly UpdatePacienteUseCase $updatePacienteUseCase,
        private readonly DeactivatePacienteUseCase $deactivatePacienteUseCase,
        private readonly ExportPacientesUseCase $exportPacientesUseCase,
        private readonly BulkUpdatePacientesStatusUseCase $bulkUpdatePacientesStatusUseCase,
    ) {}

    public function index(ListPacientesRequest $request): Response
    {
        $result = $this->listPacientesUseCase->execute(
            $request->perPage(),
            $request->page(),
            $request->filters(),
        );

        return Inertia::render('admin/patients/list', [
            'pacientes' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'data' => array_map(
                    fn ($paciente): array => $this->serializePaciente($paciente),
                    $result['data'],
                ),
            ],
            'summary' => $result['summary'],
            'filters' => $request->normalizedFiltersForResponse(),
        ]);
    }

    public function export(ExportPacientesRequest $request): SymfonyResponse
    {
        $export = $this->exportPacientesUseCase->execute(
            $request->exportFormat(),
            $request->filters(),
            $request->selectedIds(),
        );

        return response($export['content'], 200, [
            'Content-Type' => $export['mime'],
            'Content-Disposition' => 'attachment; filename="'.$export['filename'].'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/patients/create');
    }

    public function store(StorePacienteRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $contatos = [];
        if (isset($validated['contatos'])) {
            foreach ($validated['contatos'] as $contato) {
                $contatos[] = new CreateContatoDTO(
                    numero: $this->onlyDigits($contato['numero']) ?? '',
                    whatsapp: $contato['whatsapp'] ?? false,
                );
            }
        }

        $dto = new CreatePacienteDTO(
            nome: $validated['nome'],
            primeiroCaso: $validated['primeiro_caso'] ?? null,
            cpf: $this->onlyDigits($validated['cpf'] ?? null),
            email: $validated['email'] ?? null,
            dataNascimento: isset($validated['data_nascimento'])
                ? new \DateTimeImmutable($validated['data_nascimento'])
                : null,
            numeroEndereco: $this->nullableTrimmed($validated['numero_endereco'] ?? null),
            ruaEndereco: $this->nullableTrimmed($validated['rua_endereco'] ?? null),
            bairroEndereco: $this->nullableTrimmed($validated['bairro_endereco'] ?? null),
            cidadeEndereco: $this->nullableTrimmed($validated['cidade_endereco'] ?? null),
            contatos: $contatos,
        );

        $this->createPacienteUseCase->execute($dto);

        return redirect()->route('admin.patients.list')
            ->with('success', 'Paciente cadastrado com sucesso.');
    }

    public function show(string $id): Response
    {
        $result = $this->getPacienteDetailUseCase->execute($id);

        return Inertia::render('admin/patients/show', [
            'paciente' => $this->serializePaciente($result['paciente']),
            'contatos' => $this->serializeContatos($result['contatos']),
        ]);
    }

    public function edit(string $id): Response
    {
        $result = $this->getPacienteDetailUseCase->execute($id);

        return Inertia::render('admin/patients/edit', [
            'paciente' => $this->serializePaciente($result['paciente']),
            'contatos' => $this->serializeContatos($result['contatos']),
        ]);
    }

    public function update(UpdatePacienteRequest $request, string $id): RedirectResponse
    {
        $validated = $request->validated();

        $contatos = [];
        if (isset($validated['contatos'])) {
            foreach ($validated['contatos'] as $contato) {
                $contatos[] = new UpdateContatoDTO(
                    id: $contato['id'] ?? null,
                    numero: $this->onlyDigits($contato['numero']) ?? '',
                    whatsapp: $contato['whatsapp'] ?? false,
                );
            }
        }

        $dto = new UpdatePacienteDTO(
            id: $id,
            nome: $validated['nome'],
            primeiroCaso: $validated['primeiro_caso'] ?? null,
            cpf: $this->onlyDigits($validated['cpf'] ?? null),
            email: $validated['email'] ?? null,
            dataNascimento: isset($validated['data_nascimento'])
                ? new \DateTimeImmutable($validated['data_nascimento'])
                : null,
            numeroEndereco: $this->nullableTrimmed($validated['numero_endereco'] ?? null),
            ruaEndereco: $this->nullableTrimmed($validated['rua_endereco'] ?? null),
            bairroEndereco: $this->nullableTrimmed($validated['bairro_endereco'] ?? null),
            cidadeEndereco: $this->nullableTrimmed($validated['cidade_endereco'] ?? null),
            contatos: $contatos,
        );

        $this->updatePacienteUseCase->execute($dto);

        return redirect()->route('admin.patients.list')
            ->with('success', 'Paciente atualizado com sucesso.');
    }

    public function deactivate(string $id): RedirectResponse
    {
        $this->deactivatePacienteUseCase->execute($id);

        return redirect()->route('admin.patients.list')
            ->with('success', 'Paciente desativado com sucesso.');
    }

    public function bulkStatus(BulkUpdatePacientesStatusRequest $request): RedirectResponse
    {
        $active = $request->action() === 'activate';
        $updated = $this->bulkUpdatePacientesStatusUseCase->execute($request->ids(), $active);
        $message = $active
            ? "{$updated} paciente(s) ativado(s) com sucesso."
            : "{$updated} paciente(s) desativado(s) com sucesso.";

        return back()->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePaciente(Paciente $paciente): array
    {
        $endereco = $paciente->getEndereco();

        return [
            'id' => $paciente->getId(),
            'nome' => $paciente->getNome(),
            'primeiro_caso' => $paciente->getPrimeiroCaso(),
            'cpf' => $paciente->getCpf(),
            'email' => $paciente->getEmail(),
            'data_nascimento' => $paciente->getDataNascimento()?->format('Y-m-d'),
            'numero_endereco' => $endereco?->numero,
            'rua_endereco' => $endereco?->rua,
            'bairro_endereco' => $endereco?->bairro,
            'cidade_endereco' => $endereco?->cidade,
            'endereco_resumo' => $this->formatEnderecoResumo($endereco),
            'endereco_completo' => $this->formatEnderecoCompleto($endereco),
            'active' => $paciente->isActive(),
            'created_at' => $paciente->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $paciente->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function formatEnderecoResumo(?Endereco $endereco): ?string
    {
        if ($endereco === null) {
            return null;
        }

        return $this->joinAddressParts([$endereco->bairro, $endereco->cidade], ' • ');
    }

    private function formatEnderecoCompleto(?Endereco $endereco): ?string
    {
        if ($endereco === null) {
            return null;
        }

        $ruaComNumero = $this->joinAddressParts([$endereco->rua, $endereco->numero], ', ');

        return $this->joinAddressParts([$ruaComNumero, $endereco->bairro, $endereco->cidade], ' - ');
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function joinAddressParts(array $parts, string $separator): ?string
    {
        $filteredParts = array_values(array_filter(
            array_map(
                static fn (?string $part): ?string => $part === null ? null : trim($part),
                $parts,
            ),
            static fn (?string $part): bool => $part !== null && $part !== '',
        ));

        if ($filteredParts === []) {
            return null;
        }

        return implode($separator, $filteredParts);
    }

    /**
     * @param  array<int, mixed>  $contatos
     * @return array<int, array<string, mixed>>
     */
    private function serializeContatos(array $contatos): array
    {
        return array_map(fn ($contato): array => [
            'id' => $contato->getId(),
            'paciente_id' => $contato->getPacienteId(),
            'numero' => $contato->getNumero(),
            'whatsapp' => $contato->isWhatsapp(),
            'active' => $contato->isActive(),
            'created_at' => $contato->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $contato->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ], $contatos);
    }

    private function onlyDigits(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return preg_replace('/\D/', '', $value);
    }

    private function nullableTrimmed(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmedValue = trim($value);

        return $trimmedValue === '' ? null : $trimmedValue;
    }
}
