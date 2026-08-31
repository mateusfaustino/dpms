<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Repositories;

use App\Modules\DentistManagement\Domain\Entities\Clinica;
use App\Modules\DentistManagement\Domain\Repositories\ClinicaRepositoryInterface;
use App\Modules\DentistManagement\Infrastructure\Persistence\Models\EloquentClinicaModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class EloquentClinicaRepository implements ClinicaRepositoryInterface
{
    public function findById(string $id): ?Clinica
    {
        $model = EloquentClinicaModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return EloquentClinicaModel::query()
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (EloquentClinicaModel $model): array => [
                $model->id => $this->toDomain($model),
            ])
            ->all();
    }

    public function findAllActive(): array
    {
        return EloquentClinicaModel::query()->where('active', true)->orderBy('nome')->get()
            ->map(fn (EloquentClinicaModel $model): Clinica => $this->toDomain($model))->all();
    }

    public function save(Clinica $clinica): Clinica
    {
        $model = EloquentClinicaModel::query()->create([
            'id' => $clinica->getId() ?? (string) Str::uuid(),
            'nome' => $clinica->getNome(),
            'numero_endereco' => $clinica->getNumeroEndereco(),
            'rua_endereco' => $clinica->getRuaEndereco(),
            'bairro_endereco' => $clinica->getBairroEndereco(),
            'cidade_endereco' => $clinica->getCidadeEndereco(),
            'active' => $clinica->isActive(),
        ]);

        return $this->toDomain($model);
    }

    private function toDomain(EloquentClinicaModel $model): Clinica
    {
        $entity = (new Clinica(
            $model->nome,
            $model->numero_endereco,
            $model->rua_endereco,
            $model->bairro_endereco,
            $model->cidade_endereco,
        ))
            ->setId($model->id)->setActive($model->active);
        if ($model->created_at !== null) {
            $entity->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }
        if ($model->updated_at !== null) {
            $entity->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $entity;
    }
}
