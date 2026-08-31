<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class EloquentClinicaModel extends Model
{
    protected $table = 'clinicas';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'nome', 'numero_endereco', 'rua_endereco', 'bairro_endereco', 'cidade_endereco', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
