<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ItemCatalogo;
use Illuminate\Support\Facades\Validator;

class UpdateItemCatalogoRequest extends ItemCatalogoRequest
{
    private const CAMPOS = [
        'nome',
        'descricao',
        'tipo',
        'categoria',
        'preco',
        'status',
        'estoque',
        'duracao_minutos',
    ];

    private array $dadosOriginais = [];

    /**
     * Preserva os campos enviados na requisição original.
     */
    protected function prepareForValidation(): void
    {
        $this->dadosOriginais = $this->only(self::CAMPOS);

        if (!$this->isMethod('PATCH')) {
            return;
        }

        $item = $this->route('item');

        if (!$item instanceof ItemCatalogo) {
            return;
        }

        $this->mergeIfMissing($item->only(self::CAMPOS));
    }

    /**
     * Revalida o PATCH utilizando o registro bloqueado e atualizado.
     */
    public function dadosParaAtualizacao(ItemCatalogo $item): array
    {
        if (!$this->isMethod('PATCH')) {
            return $this->validated();
        }

        $dados = array_replace(
            $item->only(self::CAMPOS),
            $this->dadosOriginais
        );

        return Validator::make(
            $dados,
            $this->rules(),
            $this->messages(),
            $this->attributes()
        )->validate();
    }
}