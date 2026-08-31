<?php

namespace App\Modules\CaseManagement\Infrastructure\Persistence\Repositories;

use App\Modules\CaseManagement\Domain\Entities\Caso;
use App\Modules\CaseManagement\Domain\Repositories\CasoRepositoryInterface;
use App\Modules\CaseManagement\Domain\ValueObjects\CasoListFilters;
use App\Modules\CaseManagement\Infrastructure\Persistence\Models\EloquentCasoModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EloquentCasoRepository implements CasoRepositoryInterface
{
    public function findById(string $id): ?Caso
    {
        $model = EloquentCasoModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByIds(array $ids): array
    {
        return EloquentCasoModel::query()
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (EloquentCasoModel $model): array => [
                $model->id => $this->toDomain($model),
            ])
            ->all();
    }

    public function findAllActive(): array
    {
        return EloquentCasoModel::query()
            ->where('active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (EloquentCasoModel $model): Caso => $this->toDomain($model))
            ->all();
    }

    public function paginate(int $perPage, int $page, ?CasoListFilters $filters = null): array
    {
        $query = $this->filteredQuery($filters)->orderByDesc('created_at');

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())->map(fn (EloquentCasoModel $model): Caso => $this->toDomain($model))->all(),
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
        ];
    }

    public function findForExport(?CasoListFilters $filters = null, ?array $ids = null): array
    {
        return $this->filteredQuery($filters)
            ->when($ids !== null, fn (Builder $query): Builder => $query->whereIn('id', $ids))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (EloquentCasoModel $model): Caso => $this->toDomain($model))
            ->all();
    }

    public function summary(): array
    {
        $today = now()->toDateString();
        $dueSoon = now()->addDays(7)->toDateString();

        return [
            'total' => EloquentCasoModel::query()->count(),
            'active' => EloquentCasoModel::query()->where('active', true)->count(),
            'overdue' => EloquentCasoModel::query()
                ->where('active', true)
                ->whereDate('prazo_de_entrega', '<', $today)
                ->count(),
            'due_soon' => EloquentCasoModel::query()
                ->where('active', true)
                ->whereBetween('prazo_de_entrega', [$today, $dueSoon])
                ->count(),
        ];
    }

    public function updateActiveByIds(array $ids, bool $active): int
    {
        return EloquentCasoModel::query()
            ->whereIn('id', $ids)
            ->update(['active' => $active]);
    }

    public function save(Caso $caso): Caso
    {
        $model = EloquentCasoModel::query()->create($this->values($caso) + [
            'id' => $caso->getId() ?? (string) Str::uuid(),
        ]);

        return $this->toDomain($model);
    }

    public function update(Caso $caso): Caso
    {
        $model = EloquentCasoModel::query()->findOrFail($caso->getId());
        $model->update($this->values($caso));

        return $this->toDomain($model->refresh());
    }

    private function values(Caso $caso): array
    {
        return [
            'dentista_id' => $caso->getDentistaId(), 'tratamento' => $caso->getTratamento(),
            'paciente_id' => $caso->getPacienteId(), 'valor' => $caso->getValor(),
            'forma_de_pagamento' => $caso->getFormaPagamento()->value,
            'prazo_de_entrega' => $caso->getPrazoEntrega()->format('Y-m-d'),
            'nota_fiscal' => $caso->getNotaFiscal(), 'observacoes' => $caso->getObservacoes(),
            'active' => $caso->isActive(),
        ];
    }

    private function filteredQuery(?CasoListFilters $filters = null): Builder
    {
        $filters ??= new CasoListFilters;
        $query = EloquentCasoModel::query();

        if ($filters->status === CasoListFilters::STATUS_ACTIVE) {
            $query->where('active', true);
        }

        if ($filters->status === CasoListFilters::STATUS_INACTIVE) {
            $query->where('active', false);
        }

        if ($filters->due === CasoListFilters::DUE_OVERDUE) {
            $query->whereDate('prazo_de_entrega', '<', now()->toDateString());
        }

        if ($filters->due === CasoListFilters::DUE_UPCOMING) {
            $query->whereBetween('prazo_de_entrega', [now()->toDateString(), now()->addDays(7)->toDateString()]);
        }

        if ($filters->due === CasoListFilters::DUE_NO_DATE) {
            $query->whereNull('prazo_de_entrega');
        }

        if ($filters->payment !== null) {
            $query->where('forma_de_pagamento', $filters->payment);
        }

        if ($filters->hasSearch()) {
            $escaped = addcslashes((string) $filters->search, '%_\\');
            $query->where(function (Builder $builder) use ($escaped): void {
                $builder->where('tratamento', 'like', "%{$escaped}%")
                    ->orWhere('nota_fiscal', 'like', "%{$escaped}%")
                    ->orWhereIn('paciente_id', function ($subquery) use ($escaped): void {
                        $subquery->select('id')
                            ->from('pacientes')
                            ->where('nome', 'like', "%{$escaped}%");
                    })
                    ->orWhereIn('dentista_id', function ($subquery) use ($escaped): void {
                        $subquery->select('id')
                            ->from('dentistas')
                            ->where('nome', 'like', "%{$escaped}%");
                    });
            });
        }

        return $query;
    }

    private function toDomain(EloquentCasoModel $model): Caso
    {
        $entity = (new Caso(
            $model->dentista_id, $model->tratamento, $model->paciente_id, (string) $model->valor,
            $model->forma_de_pagamento, CarbonImmutable::parse($model->prazo_de_entrega),
            $model->nota_fiscal, $model->observacoes,
        ))->setId($model->id)->setActive($model->active);

        if ($model->created_at !== null) {
            $entity->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }
        if ($model->updated_at !== null) {
            $entity->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $entity;
    }
}
