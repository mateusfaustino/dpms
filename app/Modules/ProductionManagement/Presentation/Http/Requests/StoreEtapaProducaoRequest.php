<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEtapaProducaoRequest extends FormRequest
{
    public function rules(): array
    {
        return ['nome' => ['required', 'string', 'max:50']];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da etapa de produção.',
            'nome.max' => 'O nome pode ter no máximo 50 caracteres.',
        ];
    }
}
