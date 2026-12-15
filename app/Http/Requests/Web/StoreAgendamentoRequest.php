<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\StoreAgendamentoRequest as StoreAgendamentoBaseRequest;
use DateTimeImmutable;
use DateTimeZone;

class StoreAgendamentoRequest extends StoreAgendamentoBaseRequest
{
    /**
     * Converte o horário local para o formato utilizado pelo serviço.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'inicio' => $this->converterHorario(
                $this->input('inicio_local')
            ),
        ]);
    }

    /**
     * Reaproveita as regras originais do cadastro.
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),

            'inicio_local' => [
                'bail',
                'required',
                'string',
                'date_format:Y-m-d\TH:i',
            ],
        ];
    }

    /**
     * Personaliza as mensagens da interface Web.
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),

            'inicio_local.required' =>
                'Informe a data e o horário do atendimento.',

            'inicio_local.date_format' =>
                'Informe uma data e um horário válidos.',
        ];
    }

    /**
     * Interpreta o horário no fuso de São Paulo.
     */
    private function converterHorario(mixed $valor): ?string
    {
        if (!is_string($valor) || !preg_match(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D',
            $valor
        )) {
            return null;
        }

        $data = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $valor,
            new DateTimeZone('America/Sao_Paulo')
        );

        if (!$data || $data->format('Y-m-d\TH:i') !== $valor) {
            return null;
        }

        return $data->format('Y-m-d\TH:i:sP');
    }
}