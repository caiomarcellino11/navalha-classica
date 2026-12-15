<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define as regras de cadastro do agendamento.
     */
    public function rules(): array
    {
        return [
            'cliente_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('clientes', 'id'),
            ],

            'barbeiro_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('users', 'id')
                    ->where('role', 'barbeiro'),
            ],

            'inicio' => [
                'bail',
                'required',
                'date_format:Y-m-d\TH:i:sP',
                'after:now',
            ],

            'observacoes' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'itens' => [
                'required',
                'array',
                'list',
                'min:1',
                'max:20',
            ],

            'itens.*' => [
                'required',
                'array:item_catalogo_id,quantidade',
            ],

            'itens.*.item_catalogo_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'distinct',
                Rule::exists('catalogo_itens', 'id'),
            ],

            'itens.*.quantidade' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            // Campos controlados exclusivamente pelo servidor.
            'fim' => ['missing'],
            'valor_total' => ['missing'],
            'status' => ['missing'],
        ];
    }

    /**
     * Define mensagens de validação em português.
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' =>
                'Selecione um cliente.',

            'cliente_id.exists' =>
                'O cliente informado não existe.',

            'barbeiro_id.required' =>
                'Selecione um barbeiro.',

            'barbeiro_id.exists' =>
                'O profissional informado não é um barbeiro válido.',

            'inicio.required' =>
                'Informe a data e o horário do atendimento.',

            'inicio.date_format' =>
                'Informe a data e o horário com um fuso horário válido.',

            'inicio.after' =>
                'O agendamento deve possuir um horário futuro.',

            'observacoes.string' =>
                'As observações devem ser um texto.',

            'observacoes.max' =>
                'As observações devem ter até 2000 caracteres.',

            'itens.required' =>
                'Selecione pelo menos um item.',

            'itens.array' =>
                'Os itens devem ser enviados em uma lista.',

            'itens.list' =>
                'A lista de itens possui um formato inválido.',

            'itens.min' =>
                'Selecione pelo menos um item.',

            'itens.max' =>
                'O agendamento permite até 20 itens diferentes.',

            'itens.*.array' =>
                'O item possui campos inválidos.',

            'itens.*.item_catalogo_id.required' =>
                'Informe o identificador do item.',

            'itens.*.item_catalogo_id.exists' =>
                'O item informado não existe no catálogo.',

            'itens.*.item_catalogo_id.distinct' =>
                'Não é permitido repetir o mesmo item.',

            'itens.*.quantidade.required' =>
                'Informe a quantidade do item.',

            'itens.*.quantidade.integer' =>
                'A quantidade deve ser um número inteiro.',

            'itens.*.quantidade.min' =>
                'A quantidade deve ser maior que zero.',

            'itens.*.quantidade.max' =>
                'A quantidade não pode ultrapassar 100 unidades.',

            'fim.missing' =>
                'O horário de término é calculado pelo sistema.',

            'valor_total.missing' =>
                'O valor total é calculado pelo sistema.',

            'status.missing' =>
                'O status inicial é definido pelo sistema.',

            'required' =>
                'O campo :attribute é obrigatório.',

            'integer' =>
                'O campo :attribute deve ser um número inteiro.',

            'min' =>
                'O campo :attribute possui um valor inválido.',
        ];
    }

    /**
     * Define os nomes amigáveis dos campos.
     */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'barbeiro_id' => 'barbeiro',
            'inicio' => 'horário de início',
            'itens.*.item_catalogo_id' => 'item do catálogo',
            'itens.*.quantidade' => 'quantidade',
        ];
    }
}