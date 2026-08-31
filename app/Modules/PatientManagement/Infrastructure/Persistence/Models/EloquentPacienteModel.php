<?php

namespace App\Modules\PatientManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $nome
 * @property string|null $primeiro_caso
 * @property string|null $cpf
 * @property string|null $email
 * @property string|null $data_nascimento
 * @property string|null $numero_endereco
 * @property string|null $rua_endereco
 * @property string|null $bairro_endereco
 * @property string|null $cidade_endereco
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentPacienteModel extends Model
{
    protected $table = 'pacientes';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'nome',
        'primeiro_caso',
        'cpf',
        'email',
        'data_nascimento',
        'numero_endereco',
        'rua_endereco',
        'bairro_endereco',
        'cidade_endereco',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'active' => 'boolean',
            'data_nascimento' => 'date',
        ];
    }

    /**
     * @return HasMany<EloquentContatoModel, $this>
     */
    public function contatos(): HasMany
    {
        return $this->hasMany(EloquentContatoModel::class, 'paciente_id');
    }
}
