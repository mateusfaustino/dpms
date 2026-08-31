<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class EloquentContatoDentistaModel extends Model
{
    protected $table = 'contatos_dentista';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'dentista_id', 'numero', 'whatsapp', 'active'];

    protected function casts(): array
    {
        return ['whatsapp' => 'boolean', 'active' => 'boolean'];
    }
}
