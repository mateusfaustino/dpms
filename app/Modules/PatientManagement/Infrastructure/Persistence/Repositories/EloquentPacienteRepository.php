<?php

namespace App\Modules\PatientManagement\Infrastructure\Persistence\Repositories;

use App\Modules\PatientManagement\Domain\Entities\Paciente as DomainPaciente;
use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use App\Modules\PatientManagement\Domain\ValueObjects\Endereco;
use App\Modules\PatientManagement\Domain\ValueObjects\PacienteListFilters;
use App\Modules\PatientManagement\Infrastructure\Persistence\Models\EloquentPacienteModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EloquentPacienteRepository implements PacienteRepositoryInterface
{
    public function findById(string $id): ?DomainPaciente
    {
        $model = EloquentPacienteModel::find($id);

        if ($model === null) {
            return null;
        }

        return $this->toDomainEntity($model);
    }

    public function findByIds(array $ids): array
    {
        return EloquentPacienteModel::query()
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (EloquentPacienteModel $model): array => [
                $model->id => $this->toDomainEntity($model),
            ])
            ->all();
    }

    /**
     * @return array<int, DomainPaciente>
     */
    public function findAll(): array
    {
        $models = EloquentPacienteModel::all();

        return $models->map(fn (EloquentPacienteModel $model) => $this->toDomainEntity($model))->all();
    }

    /**
     * @return array<int, DomainPaciente>
     */
    public function findAllActive(): array
    {
        $models = EloquentPacienteModel::where('active', true)->get();

        return $models->map(fn (EloquentPacienteModel $model) => $this->toDomainEntity($model))->all();
    }

    /**
     * @return array{data: array<int, DomainPaciente>, total: int, per_page: int, current_page: int}
     */
    public function paginate(int $perPage = 15, int $page = 1, ?PacienteListFilters $filters = null): array
    {
        $query = $this->filteredQuery($filters);
        $this->applySorting($query, $filters ?? new PacienteListFilters);

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())
                ->map(fn (EloquentPacienteModel $model) => $this->toDomainEntity($model))
                ->all(),
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'current_page' => $paginator->currentPage(),
        ];
    }

    /**
     * @param  array<int, string>|null  $ids
     * @return array<int, DomainPaciente>
     */
    public function findForExport(?PacienteListFilters $filters = null, ?array $ids = null): array
    {
        $query = $this->filteredQuery($filters);

        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        return $query
            ->orderBy('nome')
            ->get()
            ->map(fn (EloquentPacienteModel $model) => $this->toDomainEntity($model))
            ->all();
    }

    /**
     * @return array{total: int, active: int, with_clinical_cases: int, missing_complete_address: int}
     */
    public function summary(): array
    {
        return [
            'total' => EloquentPacienteModel::query()->count(),
            'active' => EloquentPacienteModel::query()
                ->where('active', true)
                ->count(),
            'with_clinical_cases' => EloquentPacienteModel::query()
                ->whereExists(fn ($query) => $this->clinicalCaseExistsQuery($query))
                ->count(),
            'missing_complete_address' => EloquentPacienteModel::query()
                ->where(fn ($query) => $this->missingCompleteAddressQuery($query))
                ->count(),
        ];
    }

    private function clinicalCaseExistsQuery(mixed $query): void
    {
        $query->selectRaw('1')
            ->from('casos')
            ->whereColumn('casos.paciente_id', 'pacientes.id')
            ->where('casos.active', true);
    }

    private function missingCompleteAddressQuery(mixed $query): void
    {
        $query
            ->whereNull('numero_endereco')
            ->orWhere('numero_endereco', '')
            ->orWhereNull('rua_endereco')
            ->orWhere('rua_endereco', '')
            ->orWhereNull('bairro_endereco')
            ->orWhere('bairro_endereco', '')
            ->orWhereNull('cidade_endereco')
            ->orWhere('cidade_endereco', '');
    }

    private function applySearchFilter(mixed $query, string $search): void
    {
        $likeSearch = $this->likeTerm($search);
        $cpfSearch = preg_replace('/\D/', '', $search);

        $query->where(function ($searchQuery) use ($likeSearch, $cpfSearch): void {
            $searchQuery
                ->where('nome', 'like', $likeSearch)
                ->orWhere('email', 'like', $likeSearch)
                ->orWhere('rua_endereco', 'like', $likeSearch)
                ->orWhere('bairro_endereco', 'like', $likeSearch)
                ->orWhere('cidade_endereco', 'like', $likeSearch);

            if ($cpfSearch !== '') {
                $searchQuery->orWhere('cpf', 'like', $this->likeTerm($cpfSearch));
            }
        });
    }

    private function likeTerm(string $term): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
    }

    public function save(DomainPaciente $paciente): DomainPaciente
    {
        $model = EloquentPacienteModel::create([
            'id' => $paciente->getId() ?? Str::uuid()->toString(),
            'nome' => $paciente->getNome(),
            'primeiro_caso' => $paciente->getPrimeiroCaso(),
            'cpf' => $paciente->getCpf(),
            'email' => $paciente->getEmail(),
            'data_nascimento' => $paciente->getDataNascimento()?->format('Y-m-d'),
            'numero_endereco' => $paciente->getEndereco()?->numero,
            'rua_endereco' => $paciente->getEndereco()?->rua,
            'bairro_endereco' => $paciente->getEndereco()?->bairro,
            'cidade_endereco' => $paciente->getEndereco()?->cidade,
            'active' => $paciente->isActive(),
        ]);

        return $this->toDomainEntity($model);
    }

    public function update(DomainPaciente $paciente): DomainPaciente
    {
        $model = EloquentPacienteModel::findOrFail($paciente->getId());

        $model->update([
            'nome' => $paciente->getNome(),
            'primeiro_caso' => $paciente->getPrimeiroCaso(),
            'cpf' => $paciente->getCpf(),
            'email' => $paciente->getEmail(),
            'data_nascimento' => $paciente->getDataNascimento()?->format('Y-m-d'),
            'numero_endereco' => $paciente->getEndereco()?->numero,
            'rua_endereco' => $paciente->getEndereco()?->rua,
            'bairro_endereco' => $paciente->getEndereco()?->bairro,
            'cidade_endereco' => $paciente->getEndereco()?->cidade,
            'active' => $paciente->isActive(),
        ]);

        return $this->toDomainEntity($model->fresh());
    }

    public function findByCpf(string $cpf): ?DomainPaciente
    {
        $model = EloquentPacienteModel::where('cpf', $cpf)->first();

        if ($model === null) {
            return null;
        }

        return $this->toDomainEntity($model);
    }

    public function findByEmail(string $email): ?DomainPaciente
    {
        $model = EloquentPacienteModel::where('email', $email)->first();

        if ($model === null) {
            return null;
        }

        return $this->toDomainEntity($model);
    }

    public function updateActiveByIds(array $ids, bool $active): int
    {
        return EloquentPacienteModel::query()
            ->whereIn('id', $ids)
            ->update(['active' => $active]);
    }

    private function filteredQuery(?PacienteListFilters $filters = null): Builder
    {
        $filters ??= new PacienteListFilters;
        $query = EloquentPacienteModel::query();

        if ($filters->status === PacienteListFilters::STATUS_ACTIVE) {
            $query->where('active', true);
        }

        if ($filters->status === PacienteListFilters::STATUS_INACTIVE) {
            $query->where('active', false);
        }

        if ($filters->clinicalCase === PacienteListFilters::CLINICAL_CASE_YES) {
            $query->whereExists(fn ($subQuery) => $this->clinicalCaseExistsQuery($subQuery));
        }

        if ($filters->clinicalCase === PacienteListFilters::CLINICAL_CASE_NO) {
            $query->whereNotExists(fn ($subQuery) => $this->clinicalCaseExistsQuery($subQuery));
        }

        if ($filters->addressCompleteness === PacienteListFilters::ADDRESS_COMPLETE) {
            $query->whereNot(fn ($subQuery) => $this->missingCompleteAddressQuery($subQuery));
        }

        if ($filters->addressCompleteness === PacienteListFilters::ADDRESS_INCOMPLETE) {
            $query->where(fn ($subQuery) => $this->missingCompleteAddressQuery($subQuery));
        }

        if ($filters->hasSearch()) {
            $this->applySearchFilter($query, $filters->search);
        }

        return $query;
    }

    private function applySorting(Builder $query, PacienteListFilters $filters): void
    {
        $column = match ($filters->sort) {
            PacienteListFilters::SORT_BIRTH_DATE => 'data_nascimento',
            PacienteListFilters::SORT_CREATED_AT => 'created_at',
            PacienteListFilters::SORT_UPDATED_AT => 'updated_at',
            default => 'nome',
        };
        $direction = $filters->direction === PacienteListFilters::DIRECTION_DESC ? 'desc' : 'asc';

        $query
            ->orderBy($column, $direction)
            ->orderBy('nome')
            ->orderBy('id');
    }

    private function toDomainEntity(EloquentPacienteModel $model): DomainPaciente
    {
        $paciente = new DomainPaciente(
            nome: $model->nome,
            primeiroCaso: $model->primeiro_caso,
            cpf: $model->cpf,
            email: $model->email,
            dataNascimento: $model->data_nascimento !== null
                ? CarbonImmutable::parse($model->data_nascimento)
                : null,
            endereco: new Endereco(
                numero: $model->numero_endereco,
                rua: $model->rua_endereco,
                bairro: $model->bairro_endereco,
                cidade: $model->cidade_endereco,
            ),
        );

        $paciente->setId($model->id);
        $paciente->setActive($model->active);

        if ($model->created_at !== null) {
            $paciente->setCreatedAt(CarbonImmutable::parse($model->created_at));
        }

        if ($model->updated_at !== null) {
            $paciente->setUpdatedAt(CarbonImmutable::parse($model->updated_at));
        }

        return $paciente;
    }
}
