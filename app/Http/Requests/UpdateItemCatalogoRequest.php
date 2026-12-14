<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ItemCatalogo;

class UpdateItemCatalogoRequest extends ItemCatalogoRequest
{
    /**
     * Completa os atributos ausentes nas atualizações parciais.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->isMethod('PATCH')) {
            return;
        }

        $item = $this->route('item');

        if (!$item instanceof ItemCatalogo) {
            return;
        }

        $this->mergeIfMissing($item->only([
            'nome',
            'descricao',
            'tipo',
            'categoria',
            'preco',
            'status',
            'estoque',
            'duracao_minutos',
        ]));
    }
}