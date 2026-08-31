<?php

namespace App\Modules\DentistManagement\Presentation\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateDentistaRequest extends StoreDentistaRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $id = $this->route('id');
        $rules['cro'] = ['nullable', 'string', 'max:15', Rule::unique('dentistas', 'cro')->ignore($id)];
        $rules['email'] = ['nullable', 'email:rfc', 'max:50', Rule::unique('dentistas', 'email')->ignore($id)];
        $rules['contatos.*.id'] = ['nullable', 'uuid'];

        return $rules;
    }
}
