<?php

namespace App\Modules\ProductionManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $id_etapa_alinhador
 * @property string $id_etapa_producao
 * @property Carbon $iniciado_em
 * @property Carbon|null $concluido_em
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentEtapaProducaoAlinhadorModel extends Model
{
    protected $table = 'etapa_producao_alinhadores';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'id_etapa_alinhador',
        'id_etapa_producao',
        'iniciado_em',
        'concluido_em',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'id_etapa_alinhador' => 'string',
            'id_etapa_producao' => 'string',
            'iniciado_em' => 'immutable_datetime',
            'concluido_em' => 'immutable_datetime',
        ];
    }
}
