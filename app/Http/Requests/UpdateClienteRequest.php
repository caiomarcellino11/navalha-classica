<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $cliente = $this->route('cliente');

        return [
            'nome' => [
                'sometimes',
                'required',
                'string',
                'max:255'
            ],

            'telefone' => [
                'sometimes',
                'required',
                'regex:/^[0-9]{10,11}$/',
                Rule::unique('clientes', 'telefone')->ignore($cliente)
            ],

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('clientes', 'email')->ignore($cliente)
            ],

            'data_nascimento' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today'
            ],

            'observacoes' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome é obrigatório.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',

            'telefone.required' => 'O telefone é obrigatório.',
            'telefone.regex' => 'O telefone deve possuir 10 ou 11 números.',
            'telefone.unique' => 'Este telefone já está cadastrado.',

            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',

            'data_nascimento.required' => 'A data de nascimento é obrigatória.',
            'data_nascimento.date_format' => 'Utilize o formato AAAA-MM-DD.',
            'data_nascimento.before_or_equal' => 'A data de nascimento não pode ser futura.',

            'observacoes.string' => 'As observações devem ser um texto.',
            'observacoes.max' => 'As observações devem ter até 2000 caracteres.',
        ];
    }
}