<?php

namespace App\Modules\CaseManagement\Infrastructure\Persistence\Models;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use Illuminate\Database\Eloquent\Model;

class EloquentCasoModel extends Model
{
    protected $table = 'casos';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id', 'dentista_id', 'tratamento', 'paciente_id', 'valor', 'forma_de_pagamento',
        'prazo_de_entrega', 'nota_fiscal', 'observacoes', 'active',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'string', 'valor' => 'decimal:2', 'forma_de_pagamento' => FormaPagamento::class,
            'prazo_de_entrega' => 'date', 'active' => 'boolean',
        ];
    }
}
