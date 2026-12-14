<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Agendamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusAgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Valida o novo status do agendamento.
     */
    public function rules(): array
    {
        return [
            'status' => [
                'bail',
                'required',
                'string',
                Rule::in([
                    Agendamento::STATUS_CONFIRMADO,
                    Agendamento::STATUS_CONCLUIDO,
                    Agendamento::STATUS_CANCELADO,
                ]),
            ],

            // Impede alterações de outros dados nesta operação.
            'cliente_id' => ['missing'],
            'barbeiro_id' => ['missing'],
            'inicio' => ['missing'],
            'fim' => ['missing'],
            'valor_total' => ['missing'],
            'itens' => ['missing'],
            'observacoes' => ['missing'],
        ];
    }

    /**
     * Define mensagens de validação em português.
     */
    public function messages(): array
    {
        return [
            'status.required' =>
                'Informe o novo status do agendamento.',

            'status.string' =>
                'O status deve ser um texto.',

            'status.in' =>
                'O status deve ser confirmado, concluído ou cancelado.',

            'missing' =>
                'O campo :attribute não pode ser alterado nesta operação.',
        ];
    }
}