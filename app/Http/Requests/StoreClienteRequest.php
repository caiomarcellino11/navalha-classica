<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'telefone' => ['required', 'regex:/^[0-9]{10,11}$/', 'unique:clientes,telefone'],
            'email' => ['required', 'email', 'max:255', 'unique:clientes,email'],
            'data_nascimento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do cliente.',
            'nome.string' => 'O nome deve ser um texto.',
            'nome.max' => 'O nome deve ter até 255 caracteres.',
            'telefone.required' => 'Informe o telefone do cliente.',
            'telefone.regex' => 'Digite o telefone com DDD, usando 10 ou 11 números.',
            'telefone.unique' => 'Este telefone já está cadastrado.',
            'email.required' => 'Informe o e-mail do cliente.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter até 255 caracteres.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'data_nascimento.required' => 'Informe a data de nascimento.',
            'data_nascimento.date_format' => 'Informe uma data de nascimento válida.',
            'data_nascimento.before_or_equal' => 'A data de nascimento deve ser hoje ou anterior.',
            'observacoes.string' => 'As observações devem ser um texto.',
            'observacoes.max' => 'As observações devem ter até 2000 caracteres.',
        ];
    }
}