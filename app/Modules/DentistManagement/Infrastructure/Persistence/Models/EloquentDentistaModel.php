<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EloquentDentistaModel extends Model
{
    protected $table = 'dentistas';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'nome', 'cro', 'email', 'clinica_id', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(EloquentClinicaModel::class, 'clinica_id');
    }

    public function contatos(): HasMany
    {
        return $this->hasMany(EloquentContatoDentistaModel::class, 'dentista_id');
    }
}
