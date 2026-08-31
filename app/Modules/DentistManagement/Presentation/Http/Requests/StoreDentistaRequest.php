<?php

namespace App\Modules\DentistManagement\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDentistaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100'],
            'cro' => ['nullable', 'string', 'max:15', 'unique:dentistas,cro'],
            'email' => ['nullable', 'email:rfc', 'max:50', 'unique:dentistas,email'],
            'clinica_id' => [
                'nullable',
                'uuid',
                Rule::exists('clinicas', 'id')->where('active', true),
            ],
            'nova_clinica' => ['nullable', 'array'],
            'nova_clinica.nome' => [Rule::requiredIf(fn (): bool => $this->input('nova_clinica') !== null), 'string', 'max:100'],
            'nova_clinica.numero_endereco' => ['nullable', 'string', 'max:10'],
            'nova_clinica.rua_endereco' => ['nullable', 'string', 'max:50'],
            'nova_clinica.bairro_endereco' => ['nullable', 'string', 'max:50'],
            'nova_clinica.cidade_endereco' => ['nullable', 'string', 'max:50'],
            'contatos' => ['array', 'max:10'],
            'contatos.*.numero' => ['required', 'string', 'regex:/^\d{10,11}$/'],
            'contatos.*.whatsapp' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do dentista.',
            'cro.unique' => 'Este CRO já está cadastrado.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'clinica_id.exists' => 'A clínica selecionada não está disponível.',
            'nova_clinica.nome.required' => 'Informe o nome da nova clínica.',
            'contatos.max' => 'Cadastre no máximo 10 contatos.',
            'contatos.*.numero.required' => 'Informe o número do contato.',
            'contatos.*.numero.regex' => 'Informe DDD e número do telefone.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $contatos = array_map(
            static fn (array $contato): array => [
                ...$contato,
                'numero' => preg_replace('/\D/', '', (string) ($contato['numero'] ?? '')),
            ],
            is_array($this->input('contatos')) ? $this->input('contatos') : [],
        );

        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'cro' => $this->nullableString($this->input('cro'), uppercase: true),
            'email' => $this->nullableString($this->input('email'), lowercase: true),
            'clinica_id' => $this->nullableString($this->input('clinica_id')),
            'contatos' => $contatos,
        ]);
    }

    private function nullableString(mixed $value, bool $uppercase = false, bool $lowercase = false): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if ($uppercase) {
            return mb_strtoupper($value);
        }

        return $lowercase ? mb_strtolower($value) : $value;
    }
}
