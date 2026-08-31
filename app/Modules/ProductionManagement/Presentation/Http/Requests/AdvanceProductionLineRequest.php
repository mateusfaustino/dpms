<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdvanceProductionLineRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'concluido_em' => ['required', 'date_format:Y-m-d\TH:i'],
            'proximo_iniciado_em' => ['required', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'concluido_em.required' => 'Informe a data e hora de término da etapa atual.',
            'concluido_em.date_format' => 'Informe uma data e hora de término válidas.',
            'proximo_iniciado_em.required' => 'Informe a data e hora de início da próxima etapa.',
            'proximo_iniciado_em.date_format' => 'Informe uma data e hora de início válidas.',
        ];
    }
}
