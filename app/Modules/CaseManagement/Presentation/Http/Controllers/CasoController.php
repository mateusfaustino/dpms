<?php

namespace App\Modules\CaseManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CaseManagement\Application\DTOs\EtapaAlinhadoresParesDTO;
use App\Modules\CaseManagement\Application\DTOs\SaveCasoDTO;
use App\Modules\CaseManagement\Application\Services\BulkUpdateCasosStatusUseCase;
use App\Modules\CaseManagement\Application\Services\CaseService;
use App\Modules\CaseManagement\Application\Services\DeactivateCasoUseCase;
use App\Modules\CaseManagement\Application\Services\ExportCasosUseCase;
use App\Modules\CaseManagement\Application\Services\GetCasoDetailUseCase;
use App\Modules\CaseManagement\Application\Services\ListCasosUseCase;
use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use App\Modules\CaseManagement\Presentation\Http\Requests\BulkUpdateCasosStatusRequest;
use App\Modules\CaseManagement\Presentation\Http\Requests\ExportCasosRequest;
use App\Modules\CaseManagement\Presentation\Http\Requests\ListCasosRequest;
use App\Modules\CaseManagement\Presentation\Http\Requests\SaveCasoRequest;
use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\PatientManagement\Domain\Entities\Paciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\ProductionManagement\Application\Services\GetProductionLineStatusService;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CasoController extends Controller
{
    public function __construct(
        private ListCasosUseCase $list,
        private GetCasoDetailUseCase $detail,
        private CaseService $service,
        private DeactivateCasoUseCase $deactivate,
        private DentistaRepositoryInterface $dentistas,
        private PacienteRepositoryInterface $pacientes,
        private GetProductionLineStatusService $productionLineStatus,
        private ExportCasosUseCase $export,
        private BulkUpdateCasosStatusUseCase $bulkStatus,
    ) {}

    public function index(ListCasosRequest $request): Response
    {
        $result = $this->list->execute($request->perPage(), $request->page(), $request->filters());

        return Inertia::render('admin/cases/list', [
            'casos' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'data' => array_map(fn (Caso $caso): array => $this->casoData($caso), $result['data']),
            ],
            'summary' => $result['summary'],
            'filters' => $request->normalizedFiltersForResponse(),
            'capabilities' => $this->capabilities($request),
            'formasPagamento' => array_map(static fn (FormaPagamento $item): array => [
                'value' => $item->value,
                'label' => $item->label(),
            ], FormaPagamento::cases()),
        ]);
    }

    public function export(ExportCasosRequest $request): SymfonyResponse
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
        return Inertia::render('admin/cases/create', $this->formOptions());
    }

    public function store(SaveCasoRequest $request): RedirectResponse
    {
        $caso = $this->service->create($this->dto($request->validated()));

        return redirect()->route('admin.cases.show', $caso->getId())->with('success', 'Caso clínico criado com sucesso.');
    }

    public function show(Request $request, string $id): Response
    {
        $data = $this->detail->execute($id);
        $productionLine = $this->productionLineStatus->execute(
            $data['etapas'],
            new DateTimeImmutable(
                'now',
                new DateTimeZone((string) config('app.business_timezone')),
            ),
        );

        return Inertia::render('admin/cases/show', [
            'caso' => $this->casoData($data['caso']),
            'etapas' => array_map(fn (EtapaAlinhadoresPares $etapa): array => $this->etapaData($etapa), $data['etapas']),
            'productionLine' => $productionLine,
            'capabilities' => $this->capabilities($request),
        ]);
    }

    public function edit(string $id): Response
    {
        $data = $this->detail->execute($id);

        return Inertia::render('admin/cases/edit', [
            ...$this->formOptions(),
            'caso' => $this->casoData($data['caso']),
            'etapas' => array_map(fn (EtapaAlinhadoresPares $etapa): array => $this->etapaData($etapa), $data['etapas']),
        ]);
    }

    public function update(SaveCasoRequest $request, string $id): RedirectResponse
    {
        $this->service->update($this->dto($request->validated(), $id));

        return redirect()->route('admin.cases.show', $id)->with('success', 'Caso clínico atualizado com sucesso.');
    }

    public function deactivate(string $id): RedirectResponse
    {
        $this->deactivate->execute($id);

        return redirect()->route('admin.cases.list')->with('success', 'Caso clínico desativado com sucesso.');
    }

    public function bulkStatus(BulkUpdateCasosStatusRequest $request): RedirectResponse
    {
        $active = $request->action() === 'activate';
        $updated = $this->bulkStatus->execute($request->ids(), $active);
        $message = $active
            ? "{$updated} caso(s) ativado(s) com sucesso."
            : "{$updated} caso(s) desativado(s) com sucesso.";

        return back()->with('success', $message);
    }

    private function dto(array $data, ?string $id = null): SaveCasoDTO
    {
        return new SaveCasoDTO(
            dentistaId: $data['dentista_id'], tratamento: trim($data['tratamento']),
            pacienteId: $data['paciente_id'], valor: (string) $data['valor'],
            formaPagamento: FormaPagamento::from($data['forma_de_pagamento']),
            prazoEntrega: new DateTimeImmutable($data['prazo_de_entrega']),
            notaFiscal: $this->nullable($data['nota_fiscal'] ?? null),
            observacoes: $this->nullable($data['observacoes'] ?? null),
            etapas: array_map(static fn (array $etapa): EtapaAlinhadoresParesDTO => new EtapaAlinhadoresParesDTO(
                etapa: (int) $etapa['etapa'], prazoSaida: new DateTimeImmutable($etapa['prazo_saida']),
                dataSaida: empty($etapa['data_saida']) ? null : new DateTimeImmutable($etapa['data_saida']),
            ), $data['etapas']),
            id: $id,
        );
    }

    private function casoData(Caso $caso): array
    {
        $dentista = $this->dentistas->findById($caso->getDentistaId());
        $paciente = $this->pacientes->findById($caso->getPacienteId());

        return [
            'id' => $caso->getId(), 'dentista_id' => $caso->getDentistaId(),
            'dentista_nome' => $dentista?->getNome(), 'tratamento' => $caso->getTratamento(),
            'paciente_id' => $caso->getPacienteId(), 'paciente_nome' => $paciente?->getNome(),
            'valor' => $caso->getValor(), 'forma_de_pagamento' => $caso->getFormaPagamento()->value,
            'forma_de_pagamento_label' => $caso->getFormaPagamento()->label(),
            'prazo_de_entrega' => $caso->getPrazoEntrega()->format('Y-m-d'),
            'nota_fiscal' => $caso->getNotaFiscal(), 'observacoes' => $caso->getObservacoes(),
            'active' => $caso->isActive(), 'created_at' => $caso->getCreatedAt()?->format(DATE_ATOM),
            'updated_at' => $caso->getUpdatedAt()?->format(DATE_ATOM),
        ];
    }

    private function etapaData(EtapaAlinhadoresPares $etapa): array
    {
        return [
            'id' => $etapa->getId(), 'etapa' => $etapa->getEtapa(),
            'prazo_saida' => $etapa->getPrazoSaida()->format('Y-m-d'),
            'data_saida' => $etapa->getDataSaida()?->format('Y-m-d'), 'active' => $etapa->isActive(),
        ];
    }

    private function formOptions(): array
    {
        return [
            'dentistas' => array_map(static fn (Dentista $item): array => ['id' => $item->getId(), 'nome' => $item->getNome()], $this->dentistas->findAllActive()),
            'pacientes' => array_map(static fn (Paciente $item): array => ['id' => $item->getId(), 'nome' => $item->getNome()], $this->pacientes->findAllActive()),
            'formasPagamento' => array_map(static fn (FormaPagamento $item): array => ['value' => $item->value, 'label' => $item->label()], FormaPagamento::cases()),
        ];
    }

    private function nullable(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    private function capabilities(Request $request): array
    {
        $user = $request->user();

        return [
            'create' => $user?->hasPermission('create_cases') ?? false,
            'view' => $user?->hasPermission('view_case') ?? false,
            'edit' => $user?->hasPermission('edit_case') ?? false,
            'deactivate' => $user?->hasPermission('deactivate_case') ?? false,
            'manageProductionLine' => $user?->hasPermission('access_production_line') ?? false,
        ];
    }
}
