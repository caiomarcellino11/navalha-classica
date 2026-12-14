<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Agendamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarAgendamentoRequest extends FormRequest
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
            'cliente_id' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'barbeiro_id' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'status' => [
                'sometimes',
                'string',
                Rule::in([
                    Agendamento::STATUS_PENDENTE,
                    Agendamento::STATUS_CONFIRMADO,
                    Agendamento::STATUS_CONCLUIDO,
                    Agendamento::STATUS_CANCELADO,
                ]),
            ],

            'data_inicio' => [
                'sometimes',
                'bail',
                'required',
                'date_format:Y-m-d',
            ],

            'data_fim' => [
                'sometimes',
                'bail',
                'required',
                'date_format:Y-m-d',
                ...($this->filled('data_inicio')
                    ? ['after_or_equal:data_inicio']
                    : []),
            ],

            'ordenar_horario' => [
                'sometimes',
                'string',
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
     * Define mensagens de validação em português.
     */
    public function messages(): array
    {
        return [
            'cliente_id.integer' =>
                'O identificador do cliente deve ser um número inteiro.',

            'cliente_id.min' =>
                'Informe um identificador de cliente válido.',

            'barbeiro_id.integer' =>
                'O identificador do barbeiro deve ser um número inteiro.',

            'barbeiro_id.min' =>
                'Informe um identificador de barbeiro válido.',

            'status.string' =>
                'O status deve ser um texto.',

            'status.in' =>
                'Informe um status de agendamento válido.',

            'data_inicio.required' =>
                'Informe a data inicial do filtro.',

            'data_inicio.date_format' =>
                'A data inicial deve utilizar o formato AAAA-MM-DD.',

            'data_fim.required' =>
                'Informe a data final do filtro.',

            'data_fim.date_format' =>
                'A data final deve utilizar o formato AAAA-MM-DD.',

            'data_fim.after_or_equal' =>
                'A data final não pode ser anterior à data inicial.',

            'ordenar_horario.string' =>
                'A ordenação deve ser um texto.',

            'ordenar_horario.in' =>
                'A ordenação deve ser asc ou desc.',

            'page.integer' =>
                'A página deve ser um número inteiro.',

            'page.min' =>
                'A página deve ser maior ou igual a 1.',

            'page.max' =>
                'O número da página excede o limite permitido.',

            'per_page.integer' =>
                'A quantidade por página deve ser um número inteiro.',

            'per_page.min' =>
                'Informe pelo menos um registro por página.',

            'per_page.max' =>
                'O limite é de 100 registros por página.',
        ];
    }
}