<?php

namespace App\Modules\CaseManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class EloquentEtapaAlinhadoresParesModel extends Model
{
    protected $table = 'etapa_alinhadores_pares';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'etapa', 'caso_id', 'prazo_saida', 'data_saida', 'active'];

    protected function casts(): array
    {
        return [
            'id' => 'string', 'etapa' => 'integer', 'prazo_saida' => 'date',
            'data_saida' => 'date', 'active' => 'boolean',
        ];
    }
}
