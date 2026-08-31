<?php

namespace App\Modules\CaseManagement\Presentation\Http\Requests;

use App\Modules\CaseManagement\Domain\Enums\FormaPagamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCasoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dentista_id' => ['required', 'uuid'],
            'tratamento' => ['required', 'string', 'max:100'],
            'paciente_id' => ['required', 'uuid'],
            'valor' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'forma_de_pagamento' => ['required', Rule::enum(FormaPagamento::class)],
            'prazo_de_entrega' => ['required', 'date_format:Y-m-d'],
            'nota_fiscal' => ['nullable', 'string', 'max:100'],
            'observacoes' => ['nullable', 'string', 'max:255'],
            'quantidade_etapas' => ['required', 'integer', 'min:0', 'max:50'],
            'etapas' => ['present', 'array', 'max:50', 'size:'.$this->integer('quantidade_etapas')],
            'etapas.*.etapa' => ['required', 'integer', 'min:1', 'distinct'],
            'etapas.*.prazo_saida' => ['required', 'date_format:Y-m-d'],
            'etapas.*.data_saida' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'dentista_id.required' => 'Selecione o dentista responsável.',
            'paciente_id.required' => 'Selecione o paciente.',
            'tratamento.required' => 'Informe o tratamento.',
            'valor.required' => 'Informe o valor do caso.',
            'forma_de_pagamento.required' => 'Selecione a forma de pagamento.',
            'prazo_de_entrega.required' => 'Informe o prazo de entrega.',
            'etapas.size' => 'Gere novamente as etapas para corresponder à quantidade informada.',
            'etapas.*.prazo_saida.required' => 'Informe o Prazo de entrega desta etapa.',
        ];
    }
}
