<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Repositories;

use App\Modules\DentistManagement\Domain\Entities\Dentista;
use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use App\Modules\DentistManagement\Domain\ValueObjects\DentistaListFilters;
use App\Modules\DentistManagement\Infrastructure\Persistence\Models\EloquentDentistaModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EloquentDentistaRepository implements DentistaRepositoryInterface
{
    public function findById(string $id): ?Dentista
    {
        $model = EloquentDentistaModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return EloquentDentistaModel::query()
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (EloquentDentistaModel $model): array => [
                $model->id => $this->toDomain($model),
            ])
            ->all();
    }

    public function findAllActive(): array
    {
        return EloquentDentistaModel::query()
            ->where('active', true)
            ->orderBy('nome')
            ->get()
            ->map(fn (EloquentDentistaModel $model): Dentista => $this->toDomain($model))
            ->all();
    }

    public function paginate(int $perPage, int $page, ?DentistaListFilters $filters = null): array
    {
        $paginator = $this->filteredQuery($filters)
            ->orderBy('nome')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())->map(fn (EloquentDentistaModel $model): array => [
                'dentista' => $this->toDomain($model), 'clinica_nome' => $model->clinica?->nome,
            ])->all(),
            'total' => $paginator->total(), 'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
        ];
    }

    public function findForExport(?DentistaListFilters $filters = null, ?array $ids = null): array
    {
        $query = $this->filteredQuery($filters);

        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        return $query
            ->orderBy('nome')
            ->get()
            ->map(fn (EloquentDentistaModel $model): array => [
                'dentista' => $this->toDomain($model),
                'clinica_nome' => $model->clinica?->nome,
            ])
            ->all();
    }

    public function summary(): array
    {
        return [
            'total' => EloquentDentistaModel::query()->count(),
            'active' => EloquentDentistaModel::query()->where('active', true)->count(),
            'with_clinic' => EloquentDentistaModel::query()->whereNotNull('clinica_id')->count(),
            'missing_email' => EloquentDentistaModel::query()
                ->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))
                ->count(),
        ];
    }

    public function findByCro(string $cro): ?Dentista
    {
        return $this->findOneBy('cro', $cro);
    }

    public function findByEmail(string $email): ?Dentista
    {
        return $this->findOneBy('email', $email);
    }

    private function findOneBy(string $column, string $value): ?Dentista
    {
        $model = EloquentDentistaModel::query()->where($column, $value)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function save(Dentista $dentista): Dentista
    {
        $model = EloquentDentistaModel::query()->create($this->values($dentista) + ['id' => $dentista->getId() ?? (string) Str::uuid()]);

        return $this->toDomain($model);
    }

    public function update(Dentista $dentista): Dentista
    {
        $model = EloquentDentistaModel::query()->findOrFail($dentista->getId());
        $model->update($this->values($dentista));

        return $this->toDomain($model->refresh());
    }

    public function updateActiveByIds(array $ids, bool $active): int
    {
        return EloquentDentistaModel::query()
            ->whereIn('id', $ids)
            ->update(['active' => $active]);
    }

    private function filteredQuery(?DentistaListFilters $filters = null): Builder
    {
        $filters ??= new DentistaListFilters;
        $query = EloquentDentistaModel::query()->with('clinica');

        if ($filters->status === DentistaListFilters::STATUS_ACTIVE) {
            $query->where('active', true);
        }

        if ($filters->status === DentistaListFilters::STATUS_INACTIVE) {
            $query->where('active', false);
        }

        if ($filters->clinic === DentistaListFilters::CLINIC_YES) {
            $query->whereNotNull('clinica_id');
        }

        if ($filters->clinic === DentistaListFilters::CLINIC_NO) {
            $query->whereNull('clinica_id');
        }

        if ($filters->hasSearch()) {
            $this->applySearchFilter($query, $filters->search);
        }

        return $query;
    }

    private function applySearchFilter(Builder $query, string $search): void
    {
        $likeSearch = $this->likeTerm($search);

        $query->where(function (Builder $searchQuery) use ($likeSearch): void {
            $searchQuery
                ->where('nome', 'like', $likeSearch)
                ->orWhere('cro', 'like', $likeSearch)
                ->orWhere('email', 'like', $likeSearch)
                ->orWhereHas('clinica', fn (Builder $clinicQuery) => $clinicQuery->where('nome', 'like', $likeSearch));
        });
    }

    private function likeTerm(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }

    private function values(Dentista $d): array
    {
        return ['nome' => $d->getNome(), 'cro' => $d->getCro(), 'email' => $d->getEmail(),
            'clinica_id' => $d->getClinicaId(), 'active' => $d->isActive()];
    }

    private function toDomain(EloquentDentistaModel $model): Dentista
    {
        $entity = (new Dentista($model->nome, $model->cro, $model->email, $model->clinica_id))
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
