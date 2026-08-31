<?php

namespace App\Modules\DentistManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\DentistManagement\Application\DTOs\ClinicaDTO;
use App\Modules\DentistManagement\Application\DTOs\ContatoDentistaDTO;
use App\Modules\DentistManagement\Application\DTOs\SaveDentistaDTO;
use App\Modules\DentistManagement\Application\Services\BulkUpdateDentistasStatusUseCase;
use App\Modules\DentistManagement\Application\Services\DeactivateDentistaUseCase;
use App\Modules\DentistManagement\Application\Services\DentistaService;
use App\Modules\DentistManagement\Application\Services\ExportDentistasUseCase;
use App\Modules\DentistManagement\Application\Services\GetDentistaDetailUseCase;
use App\Modules\DentistManagement\Application\Services\ListDentistasUseCase;
use App\Modules\DentistManagement\Domain\Entities\Clinica;
use App\Modules\DentistManagement\Domain\Entities\ContatoDentista;
use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Presentation\Http\Requests\BulkUpdateDentistasStatusRequest;
use App\Modules\DentistManagement\Presentation\Http\Requests\ExportDentistasRequest;
use App\Modules\DentistManagement\Presentation\Http\Requests\ListDentistasRequest;
use App\Modules\DentistManagement\Presentation\Http\Requests\StoreDentistaRequest;
use App\Modules\DentistManagement\Presentation\Http\Requests\UpdateDentistaRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class DentistaController extends Controller
{
    public function __construct(
        private ListDentistasUseCase $list,
        private GetDentistaDetailUseCase $detail,
        private DentistaService $service,
        private DeactivateDentistaUseCase $deactivate,
        private ClinicaRepositoryInterface $clinicas,
        private ExportDentistasUseCase $export,
        private BulkUpdateDentistasStatusUseCase $bulkStatus,
    ) {}

    public function index(ListDentistasRequest $request): Response
    {
        $result = $this->list->execute($request->perPage(), $request->page(), $request->filters());

        return Inertia::render('admin/dentists/list', [
            'dentistas' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'data' => array_map(
                    fn (array $row): array => $this->dentistaData($row['dentista']) + ['clinica_nome' => $row['clinica_nome']],
                    $result['data'],
                ),
            ],
            'summary' => $result['summary'],
            'filters' => $request->normalizedFiltersForResponse(),
        ]);
    }

    public function export(ExportDentistasRequest $request): SymfonyResponse
    {
        $export = $this->export->execute(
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
        return Inertia::render('admin/dentists/create', ['clinicas' => $this->clinicasData()]);
    }

    public function store(StoreDentistaRequest $request): RedirectResponse
    {
        $this->service->create($this->dto($request->validated()));

        return redirect()->route('admin.dentists.list')->with('success', 'Dentista cadastrado com sucesso.');
    }

    public function show(string $id): Response
    {
        return Inertia::render('admin/dentists/show', $this->detailData($this->detail->execute($id)));
    }

    public function edit(string $id): Response
    {
        return Inertia::render('admin/dentists/edit', $this->detailData($this->detail->execute($id)) + ['clinicas' => $this->clinicasData()]);
    }

    public function update(UpdateDentistaRequest $request, string $id): RedirectResponse
    {
        $this->service->update($this->dto($request->validated(), $id));

        return redirect()->route('admin.dentists.show', $id)->with('success', 'Dentista atualizado com sucesso.');
    }

    public function deactivate(string $id): RedirectResponse
    {
        $this->deactivate->execute($id);

        return redirect()->route('admin.dentists.list')->with('success', 'Dentista desativado com sucesso.');
    }

    public function bulkStatus(BulkUpdateDentistasStatusRequest $request): RedirectResponse
    {
        $active = $request->action() === 'activate';
        $updated = $this->bulkStatus->execute($request->ids(), $active);
        $message = $active
            ? "{$updated} dentista(s) ativado(s) com sucesso."
            : "{$updated} dentista(s) desativado(s) com sucesso.";

        return back()->with('success', $message);
    }

    private function dto(array $data, ?string $id = null): SaveDentistaDTO
    {
        $nova = $data['nova_clinica'] ?? null;

        return new SaveDentistaDTO(
            nome: trim($data['nome']),
            cro: $this->nullable($data['cro'] ?? null),
            email: $this->nullable($data['email'] ?? null),
            clinicaId: $data['clinica_id'] ?? null,
            novaClinica: $nova === null ? null : new ClinicaDTO(
                trim($nova['nome']),
                $this->nullable($nova['numero_endereco'] ?? null),
                $this->nullable($nova['rua_endereco'] ?? null),
                $this->nullable($nova['bairro_endereco'] ?? null),
                $this->nullable($nova['cidade_endereco'] ?? null),
            ),
            contatos: array_map(
                fn (array $contato): ContatoDentistaDTO => new ContatoDentistaDTO(
                    $contato['id'] ?? null,
                    preg_replace('/\D/', '', $contato['numero']),
                    $contato['whatsapp'] ?? false,
                ),
                $data['contatos'] ?? [],
            ),
            id: $id,
        );
    }

    private function nullable(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    private function dentistaData(Dentista $dentista): array
    {
        return [
            'id' => $dentista->getId(), 'nome' => $dentista->getNome(), 'cro' => $dentista->getCro(),
            'email' => $dentista->getEmail(), 'clinica_id' => $dentista->getClinicaId(), 'active' => $dentista->isActive(),
            'created_at' => $dentista->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $dentista->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function clinicaData(?Clinica $clinica): ?array
    {
        return $clinica === null ? null : [
            'id' => $clinica->getId(), 'nome' => $clinica->getNome(),
            'numero_endereco' => $clinica->getNumeroEndereco(), 'rua_endereco' => $clinica->getRuaEndereco(),
            'bairro_endereco' => $clinica->getBairroEndereco(),
            'cidade_endereco' => $clinica->getCidadeEndereco(),
        ];
    }

    private function contatoData(ContatoDentista $contato): array
    {
        return ['id' => $contato->getId(), 'numero' => $contato->getNumero(), 'whatsapp' => $contato->isWhatsapp(), 'active' => $contato->isActive()];
    }

    private function clinicasData(): array
    {
        return array_map(fn (Clinica $clinica): array => $this->clinicaData($clinica), $this->clinicas->findAllActive());
    }

    private function detailData(array $result): array
    {
        return [
            'dentista' => $this->dentistaData($result['dentista']),
            'clinica' => $this->clinicaData($result['clinica']),
            'contatos' => array_map(fn (ContatoDentista $contato): array => $this->contatoData($contato), $result['contatos']),
        ];
    }
}
