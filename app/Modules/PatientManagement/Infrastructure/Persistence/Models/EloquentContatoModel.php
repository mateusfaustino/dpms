<?php

namespace App\Modules\PatientManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $paciente_id
 * @property string $numero
 * @property bool $whatsapp
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EloquentContatoModel extends Model
{
    protected $table = 'contatos';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'paciente_id',
        'numero',
        'whatsapp',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'paciente_id' => 'string',
            'whatsapp' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<EloquentPacienteModel, $this>
     */
    public function paciente(): BelongsTo
    {
        return $this->belongsTo(EloquentPacienteModel::class, 'paciente_id');
    }
}
