<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\ProductionManagement\Application\Services\GetDeadlineKanbanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductionKanbanController extends Controller
{
    public function __construct(
        private GetDeadlineKanbanService $kanban,
    ) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'view' => ['nullable', Rule::in(['period', 'week', 'month'])],
            'page' => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);
        $view = $validated['view'] ?? 'period';
        $page = $view === 'period' ? 0 : (int) ($validated['page'] ?? 0);
        $result = $this->kanban->execute($view, $page);

        return Inertia::render('admin/production/kanban', [
            'columns' => array_map(
                fn (array $column): array => [
                    'key' => $column['key'],
                    'title' => $column['title'],
                    'items' => array_map(
                        fn (array $item): array => [
                            'stage' => $this->stageData($item['stage']),
                            'case_id' => $item['case_id'],
                            'patient_name' => $item['patient_name'],
                        ],
                        $column['items'],
                    ),
                ],
                $result['columns'],
            ),
            'productionLine' => $result['productionLine'],
            'filters' => ['view' => $view, 'page' => $page],
            'capabilities' => [
                'manageProductionLine' => $request->user()?->hasPermission('access_production_line') ?? false,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function stageData(EtapaAlinhadoresPares $stage): array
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
