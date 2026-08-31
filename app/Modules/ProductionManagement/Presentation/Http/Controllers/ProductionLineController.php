<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\ProductionManagement\Application\DTOs\AdvanceProductionLineDTO;
use App\Modules\ProductionManagement\Application\Services\GetProductionLineBoardService;
use App\Modules\ProductionManagement\Application\Services\ProductionLineService;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Presentation\Http\Requests\AdvanceProductionLineRequest;
use App\Modules\ProductionManagement\Presentation\Http\Requests\CompleteProductionLineRequest;
use App\Modules\ProductionManagement\Presentation\Http\Requests\StartProductionLineRequest;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductionLineController extends Controller
{
    public function __construct(
        private ProductionLineService $service,
        private GetProductionLineBoardService $board,
    ) {}

    public function index(): Response
    {
        $result = $this->board->execute();

        return Inertia::render('admin/production/line', [
            'columns' => array_map(
                fn (array $column): array => [
                    'key' => $column['key'],
                    'title' => $column['title'],
                    'stage' => $column['stage'] === null
                        ? null
                        : $this->productionStageData($column['stage']),
                    'items' => array_map(
                        fn (array $item): array => [
                            'stage' => $this->alignerStageData($item['stage']),
                            'case_id' => $item['case_id'],
                            'patient_name' => $item['patient_name'],
                            'treatment' => $item['treatment'],
                            'dentist_id' => $item['dentist_id'],
                            'dentist_name' => $item['dentist_name'],
                            'clinic_id' => $item['clinic_id'],
                            'clinic_name' => $item['clinic_name'],
                        ],
                        $column['items'],
                    ),
                ],
                $result['columns'],
            ),
            'productionLine' => $result['productionLine'],
        ]);
    }

    public function start(StartProductionLineRequest $request, string $id): RedirectResponse
    {
        $this->service->start(
            $id,
            $this->dateTime($request->validated('iniciado_em')),
        );

        return back()->with('success', 'Produção iniciada com sucesso.');
    }

    public function advance(AdvanceProductionLineRequest $request, string $id): RedirectResponse
    {
        $this->service->advance(new AdvanceProductionLineDTO(
            etapaAlinhadorId: $id,
            concluidoEm: $this->dateTime($request->validated('concluido_em')),
            proximoIniciadoEm: $this->dateTime($request->validated('proximo_iniciado_em')),
        ));

        return back()->with('success', 'A produção avançou para a próxima etapa.');
    }

    public function complete(CompleteProductionLineRequest $request, string $id): RedirectResponse
    {
        $this->service->complete(
            $id,
            $this->dateTime($request->validated('concluido_em')),
        );

        return back()->with('success', 'Produção concluída com sucesso.');
    }

    private function dateTime(string $value): DateTimeImmutable
    {
        $localDateTime = new DateTimeImmutable(
            $value,
            new DateTimeZone((string) config('app.business_timezone')),
        );

        return $localDateTime->setTimezone(
            new DateTimeZone((string) config('app.timezone')),
        );
    }

    /** @return array<string, mixed> */
    private function productionStageData(EtapaProducao $stage): array
    {
        return [
            'id' => $stage->getId(),
            'nome' => $stage->getNome(),
            'indice_etapa' => $stage->getIndiceEtapa(),
            'active' => $stage->isActive(),
        ];
    }

    /** @return array<string, mixed> */
    private function alignerStageData(EtapaAlinhadoresPares $stage): array
    {
        return [
            'id' => $stage->getId(),
            'etapa' => $stage->getEtapa(),
            'prazo_saida' => $stage->getPrazoSaida()->format('Y-m-d'),
            'data_saida' => $stage->getDataSaida()?->format('Y-m-d'),
            'active' => $stage->isActive(),
        ];
    }
}
