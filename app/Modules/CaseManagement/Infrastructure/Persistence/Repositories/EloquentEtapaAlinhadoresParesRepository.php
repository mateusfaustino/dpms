<?php

namespace App\Modules\CaseManagement\Infrastructure\Persistence\Repositories;

use App\Modules\CaseManagement\Domain\Entities\EtapaAlinhadoresPares;
use App\Modules\CaseManagement\Domain\Repositories\EtapaAlinhadoresParesRepositoryInterface;
use App\Modules\CaseManagement\Infrastructure\Persistence\Models\EloquentEtapaAlinhadoresParesModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EloquentEtapaAlinhadoresParesRepository implements EtapaAlinhadoresParesRepositoryInterface
{
    public function findById(string $id): ?EtapaAlinhadoresPares
    {
        $model = EloquentEtapaAlinhadoresParesModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByIdForUpdate(string $id): ?EtapaAlinhadoresPares
    {
        $model = EloquentEtapaAlinhadoresParesModel::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByCasoId(string $casoId): array
    {
        return EloquentEtapaAlinhadoresParesModel::query()
            ->where('caso_id', $casoId)->orderBy('etapa')->get()
            ->map(fn (EloquentEtapaAlinhadoresParesModel $model): EtapaAlinhadoresPares => $this->toDomain($model))
            ->all();
    }

    public function findAllActivePending(): array
    {
        return EloquentEtapaAlinhadoresParesModel::query()
            ->where('active', true)
            ->whereNull('data_saida')
            ->orderBy('prazo_saida')
            ->orderBy('etapa')
            ->get()
            ->map(fn (EloquentEtapaAlinhadoresParesModel $model): EtapaAlinhadoresPares => $this->toDomain($model))
            ->all();
    }

    public function findAllActive(): array
    {
        return EloquentEtapaAlinhadoresParesModel::query()
            ->where('active', true)
            ->orderBy('prazo_saida')
            ->orderBy('etapa')
            ->get()
            ->map(fn (EloquentEtapaAlinhadoresParesModel $model): EtapaAlinhadoresPares => $this->toDomain($model))
            ->all();
    }

    public function replaceForCaso(string $casoId, array $etapas): void
    {
        $existingByNumber = EloquentEtapaAlinhadoresParesModel::query()
            ->where('caso_id', $casoId)
            ->get()
            ->keyBy('etapa');
        $submittedNumbers = [];

        foreach ($etapas as $etapa) {
            $submittedNumbers[] = $etapa->getEtapa();
            $values = [
                'etapa' => $etapa->getEtapa(), 'caso_id' => $casoId,
                'prazo_saida' => $etapa->getPrazoSaida()->format('Y-m-d'),
                'data_saida' => $etapa->getDataSaida()?->format('Y-m-d'), 'active' => $etapa->isActive(),
            ];
            $existing = $existingByNumber->get($etapa->getEtapa());

            if ($existing instanceof EloquentEtapaAlinhadoresParesModel) {
                $existing->update($values);
            } else {
                EloquentEtapaAlinhadoresParesModel::query()->create([
                    ...$values,
                    'id' => (string) Str::uuid(),
                ]);
            }
        }

        try {
            EloquentEtapaAlinhadoresParesModel::query()
                ->where('caso_id', $casoId)
                ->when(
                    $submittedNumbers !== [],
                    fn ($query) => $query->whereNotIn('etapa', $submittedNumbers),
                )
                ->delete();
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                throw ValidationException::withMessages([
                    'etapas' => ['Não é possível remover uma etapa que já possui histórico de produção.'],
                ]);
            }

            throw $exception;
        }
    }

    public function deactivateByCasoId(string $casoId): void
    {
        EloquentEtapaAlinhadoresParesModel::query()->where('caso_id', $casoId)->update(['active' => false]);
    }

    public function registerDataSaida(string $id, \DateTimeImmutable $dataSaida): void
    {
        EloquentEtapaAlinhadoresParesModel::query()
            ->whereKey($id)
            ->update([
                'data_saida' => $dataSaida
                    ->setTimezone(new \DateTimeZone((string) config('app.business_timezone')))
                    ->format('Y-m-d'),
            ]);
    }

    private function toDomain(EloquentEtapaAlinhadoresParesModel $model): EtapaAlinhadoresPares
    {
        $entity = (new EtapaAlinhadoresPares(
            $model->etapa, $model->caso_id, CarbonImmutable::parse($model->prazo_saida),
            $model->data_saida === null ? null : CarbonImmutable::parse($model->data_saida),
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
