<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListarClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Valida os parâmetros da listagem de clientes.
     */
    public function rules(): array
    {
        return [
            'busca' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'busca.string' => 'A busca deve ser um texto.',
            'busca.max' => 'A busca deve ter no máximo 100 caracteres.',

            'page.integer' => 'A página deve ser um número inteiro.',
            'page.min' => 'A página deve ser maior ou igual a 1.',
            'page.max' => 'O número da página excede o limite permitido.',

            'per_page.integer' => 'A quantidade deve ser um número inteiro.',
            'per_page.min' => 'Informe pelo menos 1 registro por página.',
            'per_page.max' => 'O limite é de 100 registros por página.',
        ];
    }
}