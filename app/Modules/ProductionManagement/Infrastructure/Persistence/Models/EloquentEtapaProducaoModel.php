<?php

namespace App\Modules\ProductionManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class EloquentEtapaProducaoModel extends Model
{
    protected $table = 'etapa_producao';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'nome', 'indice_etapa', 'active'];

    protected function casts(): array
    {
        return ['id' => 'string', 'indice_etapa' => 'integer', 'active' => 'boolean'];
    }
}
