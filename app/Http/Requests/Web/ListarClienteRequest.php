<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\ListarClienteRequest as ListarClienteBaseRequest;

class ListarClienteRequest extends ListarClienteBaseRequest
{
    // Retorna à listagem sem filtros inválidos.
    protected $redirectRoute = 'web.clientes.index';
}