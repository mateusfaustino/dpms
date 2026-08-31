<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteProductionLineRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'concluido_em' => ['required', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'concluido_em.required' => 'Informe a data e hora de conclusão.',
            'concluido_em.date_format' => 'Informe uma data e hora de conclusão válidas.',
        ];
    }
}
