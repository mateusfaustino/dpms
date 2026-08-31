<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ProductionManagement\Application\DTOs\SaveEtapaProducaoDTO;
use App\Modules\ProductionManagement\Application\Services\CreateEtapaProducaoUseCase;
use App\Modules\ProductionManagement\Application\Services\DeactivateEtapaProducaoUseCase;
use App\Modules\ProductionManagement\Application\Services\DeleteEtapaProducaoUseCase;
use App\Modules\ProductionManagement\Application\Services\ListEtapasProducaoUseCase;
use App\Modules\ProductionManagement\Application\Services\MoveEtapaProducaoUseCase;
use App\Modules\ProductionManagement\Application\Services\UpdateEtapaProducaoUseCase;
use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Presentation\Http\Requests\MoveEtapaProducaoRequest;
use App\Modules\ProductionManagement\Presentation\Http\Requests\StoreEtapaProducaoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EtapaProducaoController extends Controller
{
    public function __construct(
        private ListEtapasProducaoUseCase $listUseCase,
        private CreateEtapaProducaoUseCase $createUseCase,
        private UpdateEtapaProducaoUseCase $updateUseCase,
        private MoveEtapaProducaoUseCase $moveUseCase,
        private DeactivateEtapaProducaoUseCase $deactivateUseCase,
        private DeleteEtapaProducaoUseCase $deleteUseCase,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/production/stages/index', [
            'etapas' => array_map($this->serialize(...), $this->listUseCase->execute()),
            'capabilities' => [
                'create' => $user?->hasPermission('create_production_stages') ?? false,
                'edit' => $user?->hasPermission('edit_production_stages') ?? false,
                'reorder' => $user?->hasPermission('reorder_production_stages') ?? false,
                'deactivate' => $user?->hasPermission('deactivate_production_stages') ?? false,
                'delete' => $user?->hasPermission('delete_production_stages') ?? false,
            ],
        ]);
    }

    public function store(StoreEtapaProducaoRequest $request): RedirectResponse
    {
        $this->createUseCase->execute(new SaveEtapaProducaoDTO($request->validated('nome')));

        return back()->with('success', 'Etapa de produção criada com sucesso.');
    }

    public function update(StoreEtapaProducaoRequest $request, string $id): RedirectResponse
    {
        $this->updateUseCase->execute($id, new SaveEtapaProducaoDTO($request->validated('nome')));

        return back()->with('success', 'Etapa de produção atualizada com sucesso.');
    }

    public function move(MoveEtapaProducaoRequest $request, string $id): RedirectResponse
    {
        $this->moveUseCase->execute($id, $request->validated('direction'));

        return back()->with('success', 'Ordem das etapas atualizada.');
    }

    public function deactivate(string $id): RedirectResponse
    {
        $this->deactivateUseCase->execute($id);

        return back()->with('success', 'Etapa de produção desativada.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->deleteUseCase->execute($id);

        return back()->with('success', 'Etapa de produção excluída.');
    }

    private function serialize(EtapaProducao $etapa): array
    {
        return [
            'id' => $etapa->getId(), 'nome' => $etapa->getNome(),
            'indice_etapa' => $etapa->getIndiceEtapa(), 'active' => $etapa->isActive(),
            'created_at' => $etapa->getCreatedAt()?->format(DATE_ATOM),
            'updated_at' => $etapa->getUpdatedAt()?->format(DATE_ATOM),
        ];
    }
}
