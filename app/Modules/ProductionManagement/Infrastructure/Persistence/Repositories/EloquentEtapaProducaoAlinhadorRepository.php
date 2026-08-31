<?php

namespace App\Modules\ProductionManagement\Infrastructure\Persistence\Repositories;

use App\Modules\ProductionManagement\Domain\Entities\EtapaProducaoAlinhador;
use App\Modules\ProductionManagement\Domain\Repositories\EtapaProducaoAlinhadorRepositoryInterface;
use App\Modules\ProductionManagement\Infrastructure\Persistence\Models\EloquentEtapaProducaoAlinhadorModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class EloquentEtapaProducaoAlinhadorRepository implements EtapaProducaoAlinhadorRepositoryInterface
{
    /**
     * @param  array<int, string>  $etapaAlinhadorIds
     * @return array<int, EtapaProducaoAlinhador>
     */
    public function findByEtapaAlinhadorIds(array $etapaAlinhadorIds): array
    {
        if ($etapaAlinhadorIds === []) {
            return [];
        }

        return EloquentEtapaProducaoAlinhadorModel::query()
            ->whereIn('id_etapa_alinhador', $etapaAlinhadorIds)
            ->orderBy('iniciado_em')
            ->orderBy('created_at')
            ->get()
            ->map(fn (EloquentEtapaProducaoAlinhadorModel $model): EtapaProducaoAlinhador => $this->toDomain($model))
            ->all();
    }

    public function findHistory(string $etapaAlinhadorId): array
    {
        return EloquentEtapaProducaoAlinhadorModel::query()
            ->where('id_etapa_alinhador', $etapaAlinhadorId)
            ->orderBy('iniciado_em')
            ->orderBy('created_at')
            ->get()
            ->map(fn (EloquentEtapaProducaoAlinhadorModel $model): EtapaProducaoAlinhador => $this->toDomain($model))
            ->all();
    }

    public function findCurrentForUpdate(string $etapaAlinhadorId): ?EtapaProducaoAlinhador
    {
        $model = EloquentEtapaProducaoAlinhadorModel::query()
            ->where('id_etapa_alinhador', $etapaAlinhadorId)
            ->whereNull('concluido_em')
            ->orderByDesc('iniciado_em')
            ->orderByDesc('created_at')
            ->lockForUpdate()
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function hasHistoryForUpdate(string $etapaAlinhadorId): bool
    {
        return EloquentEtapaProducaoAlinhadorModel::query()
            ->where('id_etapa_alinhador', $etapaAlinhadorId)
            ->lockForUpdate()
            ->exists();
    }

    public function save(EtapaProducaoAlinhador $movimento): EtapaProducaoAlinhador
    {
        $model = EloquentEtapaProducaoAlinhadorModel::query()->create([
            ...$this->values($movimento),
            'id' => $movimento->getId() ?? (string) Str::uuid(),
        ]);

        return $this->toDomain($model);
    }

    public function update(EtapaProducaoAlinhador $movimento): EtapaProducaoAlinhador
    {
        $model = EloquentEtapaProducaoAlinhadorModel::query()
            ->findOrFail($movimento->getId());
        $model->update($this->values($movimento));

        return $this->toDomain($model->refresh());
    }

    /** @return array<string, mixed> */
    private function values(EtapaProducaoAlinhador $movimento): array
    {
        return [
            'id_etapa_alinhador' => $movimento->getEtapaAlinhadorId(),
            'id_etapa_producao' => $movimento->getEtapaProducaoId(),
            'iniciado_em' => $movimento->getIniciadoEm()->format('Y-m-d H:i:s'),
            'concluido_em' => $movimento->getConcluidoEm()?->format('Y-m-d H:i:s'),
        ];
    }

    private function toDomain(EloquentEtapaProducaoAlinhadorModel $model): EtapaProducaoAlinhador
    {
        $movimento = (new EtapaProducaoAlinhador(
            etapaAlinhadorId: $model->id_etapa_alinhador,
            etapaProducaoId: $model->id_etapa_producao,
            iniciadoEm: CarbonImmutable::parse($model->iniciado_em),
            concluidoEm: $model->concluido_em === null
                ? null
                : CarbonImmutable::parse($model->concluido_em),
        ))->setId($model->id);

        if ($model->created_at !== null) {
            $movimento->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }

        if ($model->updated_at !== null) {
            $movimento->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $movimento;
    }
}
