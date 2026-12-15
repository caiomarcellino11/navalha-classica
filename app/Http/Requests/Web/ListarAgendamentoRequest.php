<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\ListarAgendamentoRequest as ListarAgendamentoBaseRequest;

class ListarAgendamentoRequest extends ListarAgendamentoBaseRequest
{
    protected $redirectRoute = 'web.agendamentos.index';

    /**
     * Permite filtros opcionais vazios no formulário Web.
     */
    public function rules(): array
    {
        $regras = parent::rules();

        $campos = [
            'cliente_id',
            'barbeiro_id',
            'status',
            'data_inicio',
            'data_fim',
            'ordenar_horario',
        ];

        foreach ($campos as $campo) {
            $regras[$campo] = array_values(
                array_diff($regras[$campo], ['required'])
            );

            $regras[$campo][] = 'nullable';
        }

        return $regras;
    }
}