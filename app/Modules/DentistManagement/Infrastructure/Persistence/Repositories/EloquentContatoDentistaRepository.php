<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Repositories;

use App\Modules\DentistManagement\Domain\Entities\ContatoDentista;
use App\Modules\DentistManagement\Domain\Repositories\ContatoDentistaRepositoryInterface;
use App\Modules\DentistManagement\Infrastructure\Persistence\Models\EloquentContatoDentistaModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class EloquentContatoDentistaRepository implements ContatoDentistaRepositoryInterface
{
    public function findByDentistaId(string $dentistaId): array
    {
        return EloquentContatoDentistaModel::query()->where('dentista_id', $dentistaId)->get()
            ->map(fn (EloquentContatoDentistaModel $model): ContatoDentista => $this->toDomain($model))->all();
    }

    public function save(ContatoDentista $c): ContatoDentista
    {
        return $this->toDomain(EloquentContatoDentistaModel::query()->create($this->values($c) + ['id' => $c->getId() ?? (string) Str::uuid()]));
    }

    public function update(ContatoDentista $c): ContatoDentista
    {
        $model = EloquentContatoDentistaModel::query()->findOrFail($c->getId());
        $model->update($this->values($c));

        return $this->toDomain($model->refresh());
    }

    public function deactivate(string $id): bool
    {
        return EloquentContatoDentistaModel::query()->whereKey($id)->update(['active' => false]) > 0;
    }

    public function deactivateByDentistaId(string $id): int
    {
        return EloquentContatoDentistaModel::query()->where('dentista_id', $id)->where('active', true)->update(['active' => false]);
    }

    private function values(ContatoDentista $c): array
    {
        return ['dentista_id' => $c->getDentistaId(), 'numero' => $c->getNumero(), 'whatsapp' => $c->isWhatsapp(), 'active' => $c->isActive()];
    }

    private function toDomain(EloquentContatoDentistaModel $model): ContatoDentista
    {
        $entity = (new ContatoDentista($model->dentista_id, $model->numero, $model->whatsapp))->setId($model->id)->setActive($model->active);
        if ($model->created_at !== null) {
            $entity->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }
        if ($model->updated_at !== null) {
            $entity->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $entity;
    }
}
