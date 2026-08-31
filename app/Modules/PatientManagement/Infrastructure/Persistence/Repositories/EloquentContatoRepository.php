<?php

namespace App\Modules\PatientManagement\Infrastructure\Persistence\Repositories;

use App\Modules\PatientManagement\Domain\Entities\Contato as DomainContato;
use App\Modules\PatientManagement\Domain\Repositories\ContatoRepositoryInterface;
use App\Modules\PatientManagement\Infrastructure\Persistence\Models\EloquentContatoModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class EloquentContatoRepository implements ContatoRepositoryInterface
{
    public function findById(string $id): ?DomainContato
    {
        $model = EloquentContatoModel::find($id);

        if ($model === null) {
            return null;
        }

        return $this->toDomainEntity($model);
    }

    /**
     * @return array<int, DomainContato>
     */
    public function findByPacienteId(string $pacienteId): array
    {
        $models = EloquentContatoModel::where('paciente_id', $pacienteId)->get();

        return $models->map(fn (EloquentContatoModel $model) => $this->toDomainEntity($model))->all();
    }

    public function save(DomainContato $contato): DomainContato
    {
        $model = EloquentContatoModel::create([
            'id' => $contato->getId() ?? Str::uuid()->toString(),
            'paciente_id' => $contato->getPacienteId(),
            'numero' => $contato->getNumero(),
            'whatsapp' => $contato->isWhatsapp(),
            'active' => $contato->isActive(),
        ]);

        return $this->toDomainEntity($model);
    }

    /**
     * @param  array<int, DomainContato>  $contatos
     * @return array<int, DomainContato>
     */
    public function saveMany(array $contatos): array
    {
        return array_map(fn (DomainContato $contato): DomainContato => $this->save($contato), $contatos);
    }

    public function update(DomainContato $contato): DomainContato
    {
        $model = EloquentContatoModel::findOrFail($contato->getId());

        $model->update([
            'paciente_id' => $contato->getPacienteId(),
            'numero' => $contato->getNumero(),
            'whatsapp' => $contato->isWhatsapp(),
            'active' => $contato->isActive(),
        ]);

        return $this->toDomainEntity($model->fresh());
    }

    public function deactivate(string $id): bool
    {
        return EloquentContatoModel::where('id', $id)->update(['active' => false]) > 0;
    }

    public function deactivateByPacienteId(string $pacienteId): int
    {
        return EloquentContatoModel::where('paciente_id', $pacienteId)
            ->where('active', true)
            ->update(['active' => false]);
    }

    private function toDomainEntity(EloquentContatoModel $model): DomainContato
    {
        $contato = new DomainContato(
            pacienteId: $model->paciente_id,
            numero: $model->numero,
            whatsapp: $model->whatsapp,
        );

        $contato->setId($model->id);
        $contato->setActive($model->active);

        if ($model->created_at !== null) {
            $contato->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }

        if ($model->updated_at !== null) {
            $contato->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $contato;
    }
}
