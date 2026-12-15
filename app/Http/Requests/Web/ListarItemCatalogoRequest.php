<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\ListarItemCatalogoRequest as ListarItemCatalogoBaseRequest;

class ListarItemCatalogoRequest extends ListarItemCatalogoBaseRequest
{
    protected $redirectRoute = 'web.catalogo.index';

    /**
     * Permite filtros vazios enviados pelo formulário Web.
     */
    public function rules(): array
    {
        $regras = parent::rules();

        foreach ([
            'tipo',
            'categoria',
            'status',
            'ordenar_preco',
        ] as $campo) {
            $regras[$campo][] = 'nullable';
        }

        return $regras;
    }
}