<?php

namespace App\Modules\ProductionManagement\Infrastructure\Persistence\Repositories;

use App\Modules\ProductionManagement\Domain\Entities\EtapaProducao;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoRepositoryInterface;
use App\Modules\ProductionManagement\Infrastructure\Persistence\Models\EloquentEtapaProducaoModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EloquentEtapaProducaoRepository implements EtapaProducaoRepositoryInterface
{
    public function findAllOrdered(): array
    {
        return EloquentEtapaProducaoModel::query()
            ->orderBy('indice_etapa')
            ->orderBy('created_at')
            ->get()
            ->map(fn (EloquentEtapaProducaoModel $model) => $this->toDomain($model))
            ->all();
    }

    public function findAllActiveOrdered(): array
    {
        return EloquentEtapaProducaoModel::query()
            ->where('active', true)
            ->orderBy('indice_etapa')
            ->orderBy('created_at')
            ->get()
            ->map(fn (EloquentEtapaProducaoModel $model) => $this->toDomain($model))
            ->all();
    }

    public function findById(string $id): ?EtapaProducao
    {
        $model = EloquentEtapaProducaoModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function nextIndex(): int
    {
        return ((int) EloquentEtapaProducaoModel::query()->max('indice_etapa')) + 1;
    }

    public function save(EtapaProducao $etapa): EtapaProducao
    {
        $model = EloquentEtapaProducaoModel::query()->create([
            'id' => $etapa->getId() ?? (string) Str::uuid(),
            'nome' => $etapa->getNome(),
            'indice_etapa' => $etapa->getIndiceEtapa(),
            'active' => $etapa->isActive(),
        ]);

        return $this->toDomain($model);
    }

    public function update(EtapaProducao $etapa): EtapaProducao
    {
        $model = EloquentEtapaProducaoModel::query()->findOrFail($etapa->getId());
        $model->update([
            'nome' => $etapa->getNome(),
            'indice_etapa' => $etapa->getIndiceEtapa(),
            'active' => $etapa->isActive(),
        ]);

        return $this->toDomain($model->refresh());
    }

    public function updateOrder(array $etapas): void
    {
        DB::transaction(function () use ($etapas): void {
            foreach ($etapas as $etapa) {
                EloquentEtapaProducaoModel::query()
                    ->whereKey($etapa->getId())
                    ->update(['indice_etapa' => $etapa->getIndiceEtapa()]);
            }
        });
    }

    public function delete(EtapaProducao $etapa): bool
    {
        try {
            return DB::transaction(function () use ($etapa): bool {
                if (EloquentEtapaProducaoModel::query()->whereKey($etapa->getId())->delete() !== 1) {
                    return false;
                }

                EloquentEtapaProducaoModel::query()
                    ->orderBy('indice_etapa')
                    ->orderBy('created_at')
                    ->get()
                    ->each(function (EloquentEtapaProducaoModel $model, int $index): void {
                        $model->update(['indice_etapa' => $index + 1]);
                    });

                return true;
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return false;
            }

            throw $exception;
        }
    }

    private function toDomain(EloquentEtapaProducaoModel $model): EtapaProducao
    {
        $etapa = (new EtapaProducao($model->nome, $model->indice_etapa))
            ->setId($model->id)
            ->setActive($model->active);

        if ($model->created_at !== null) {
            $etapa->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }
        if ($model->updated_at !== null) {
            $etapa->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $etapa;
    }
}
