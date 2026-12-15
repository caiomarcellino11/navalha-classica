<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ItemCatalogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ItemCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define as regras comuns de cadastro e atualização.
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],

            'descricao' => ['required', 'string', 'max:2000'],

            'tipo' => [
                'required',
                Rule::in([
                    ItemCatalogo::TIPO_PRODUTO,
                    ItemCatalogo::TIPO_SERVICO,
                ]),
            ],

            'categoria' => ['required', 'string', 'max:100'],

            'preco' => [
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],

            'status' => [
                'required',
                Rule::in([
                    ItemCatalogo::STATUS_ATIVO,
                    ItemCatalogo::STATUS_INATIVO,
                ]),
            ],

            'estoque' => [
                'required_if:tipo,produto',
                'prohibited_unless:tipo,produto',
                'nullable',
                'integer',
                'min:0',
                'max:2147483647',
            ],

            'duracao_minutos' => [
                'required_if:tipo,servico',
                'prohibited_unless:tipo,servico',
                'nullable',
                'integer',
                'min:1',
                'max:720',
            ],
        ];
    }

    /**
     * Define mensagens de validação em português.
     */
    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser um texto.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'max' => 'O campo :attribute excede o limite permitido.',

            'tipo.in' => 'O tipo deve ser produto ou serviço.',

            'status.in' => 'O status deve ser ativo ou inativo.',

            'preco.numeric' => 'O preço deve ser um valor numérico.',
            'preco.decimal' => 'O preço deve ter até duas casas decimais.',
            'preco.min' => 'O preço deve ser maior que zero.',
            'preco.max' => 'O preço excede o limite permitido.',

            'estoque.required_if' =>
                'O estoque é obrigatório para produtos.',

            'estoque.prohibited_unless' =>
                'Serviços não devem possuir estoque.',

            'estoque.min' =>
                'O estoque não pode ser negativo.',

            'duracao_minutos.required_if' =>
                'A duração é obrigatória para serviços.',

            'duracao_minutos.prohibited_unless' =>
                'Produtos não devem possuir duração.',

            'duracao_minutos.min' =>
                'A duração deve ser de pelo menos um minuto.',
            'duracao_minutos.max' => 'A duração não pode ultrapassar 720 minutos.',
        ];
    }

    /**
     * Define nomes amigáveis para os campos.
     */
    public function attributes(): array
    {
        return [
            'nome' => 'nome',
            'descricao' => 'descrição',
            'tipo' => 'tipo',
            'categoria' => 'categoria',
            'preco' => 'preço',
            'status' => 'status',
            'estoque' => 'estoque',
            'duracao_minutos' => 'duração em minutos',
        ];
    }
}