<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendamentoItem extends Model
{
    use HasFactory;

    protected $table = 'agendamento_itens';

    protected $fillable = [
        'agendamento_id',
        'item_catalogo_id',
        'nome_item',
        'tipo_item',
        'quantidade',
        'preco_unitario',
        'duracao_minutos',
        'subtotal',
    ];

    /**
     * Define os tipos dos atributos.
     */
    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
            'preco_unitario' => 'decimal:2',
            'duracao_minutos' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Agendamento ao qual o item pertence.
     */
    public function agendamento(): BelongsTo
    {
        return $this->belongsTo(Agendamento::class);
    }

    /**
     * Referência ao item original do catálogo.
     */
    public function itemCatalogo(): BelongsTo
    {
        return $this->belongsTo(
            ItemCatalogo::class,
            'item_catalogo_id'
        );
    }

    /**
     * Verifica se o item registrado é um produto.
     */
    public function isProduto(): bool
    {
        return $this->tipo_item === ItemCatalogo::TIPO_PRODUTO;
    }

    /**
     * Verifica se o item registrado é um serviço.
     */
    public function isServico(): bool
    {
        return $this->tipo_item === ItemCatalogo::TIPO_SERVICO;
    }

    /**
     * Calcula a duração considerando a quantidade.
     */
    public function duracaoTotal(): int
    {
        if (!$this->isServico()) {
            return 0;
        }

        return $this->duracao_minutos * $this->quantidade;
    }
}