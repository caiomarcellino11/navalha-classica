<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ItemCatalogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarItemCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Valida os filtros e parâmetros de paginação.
     */
    public function rules(): array
    {
        return [
            'busca' => ['nullable', 'string', 'max:100'],

            'tipo' => [
                'sometimes',
                Rule::in([
                    ItemCatalogo::TIPO_PRODUTO,
                    ItemCatalogo::TIPO_SERVICO,
                ]),
            ],

            'categoria' => ['sometimes', 'string', 'max:100'],

            'status' => [
                'sometimes',
                Rule::in([
                    ItemCatalogo::STATUS_ATIVO,
                    ItemCatalogo::STATUS_INATIVO,
                ]),
            ],

            'ordenar_preco' => [
                'sometimes',
                Rule::in(['asc', 'desc']),
            ],

            'page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:1000000',
            ],

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    /**
     * Define mensagens dos filtros inválidos.
     */
    public function messages(): array
    {
        return [
            'busca.string' => 'A busca deve ser um texto.',
            'busca.max' => 'A busca deve ter até 100 caracteres.',

            'tipo.in' => 'Filtre por produto ou serviço.',

            'categoria.string' => 'A categoria deve ser um texto.',
            'categoria.max' => 'A categoria deve ter até 100 caracteres.',

            'status.in' => 'Filtre pelo status ativo ou inativo.',

            'ordenar_preco.in' =>
                'A ordenação deve ser asc ou desc.',

            'page.integer' => 'A página deve ser um número inteiro.',
            'page.min' => 'A página deve ser maior ou igual a 1.',
            'page.max' => 'O número da página excede o limite permitido.',

            'per_page.integer' =>
                'A quantidade por página deve ser um número inteiro.',

            'per_page.min' =>
                'Informe pelo menos um registro por página.',

            'per_page.max' =>
                'O limite é de 100 registros por página.',
        ];
    }
}