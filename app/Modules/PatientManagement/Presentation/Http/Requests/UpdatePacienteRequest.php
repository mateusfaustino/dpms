<?php

namespace App\Modules\PatientManagement\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePacienteRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pacienteId = $this->route('id');

        return [
            'nome' => ['required', 'string', 'max:100'],
            'primeiro_caso' => ['nullable', 'string', 'max:255'],
            'cpf' => ['nullable', 'string', 'max:14', 'unique:pacientes,cpf,'.$pacienteId],
            'email' => ['nullable', 'email', 'max:50', 'unique:pacientes,email,'.$pacienteId],
            'data_nascimento' => ['nullable', 'date'],
            'numero_endereco' => ['nullable', 'string', 'max:10'],
            'rua_endereco' => ['nullable', 'string', 'max:50'],
            'bairro_endereco' => ['nullable', 'string', 'max:50'],
            'cidade_endereco' => ['nullable', 'string', 'max:50'],
            'contatos' => ['nullable', 'array'],
            'contatos.*.id' => ['nullable', 'string', 'uuid'],
            'contatos.*.numero' => ['required_with:contatos', 'string', 'max:20'],
            'contatos.*.whatsapp' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.required' => 'O nome e obrigatorio.',
            'nome.max' => 'O nome nao pode ter mais de 100 caracteres.',
            'cpf.unique' => 'Este CPF ja esta cadastrado.',
            'email.unique' => 'Este email ja esta cadastrado.',
            'email.email' => 'O email deve ser valido.',
            'numero_endereco.max' => 'O numero do endereco nao pode ter mais de 10 caracteres.',
            'rua_endereco.max' => 'A rua nao pode ter mais de 50 caracteres.',
            'bairro_endereco.max' => 'O bairro nao pode ter mais de 50 caracteres.',
            'cidade_endereco.max' => 'A cidade nao pode ter mais de 50 caracteres.',
            'contatos.*.id.uuid' => 'O contato informado e invalido.',
            'contatos.*.numero.required_with' => 'O numero do contato e obrigatorio.',
            'contatos.*.numero.max' => 'O numero nao pode ter mais de 20 caracteres.',
        ];
    }
}
