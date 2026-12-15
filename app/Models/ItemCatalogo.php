<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemCatalogo extends Model
{
    use HasFactory;

    protected $table = 'catalogo_itens';

    public const TIPO_PRODUTO = 'produto';
    public const TIPO_SERVICO = 'servico';

    public const STATUS_ATIVO = 'ativo';
    public const STATUS_INATIVO = 'inativo';

    protected $fillable = [
        'nome',
        'descricao',
        'tipo',
        'categoria',
        'preco',
        'status',
        'duracao_minutos',
        'estoque',
    ];

    /**
     * Define os tipos dos atributos.
     */
    protected function casts(): array
    {
        return [
            'preco' => 'decimal:2',
            'duracao_minutos' => 'integer',
            'estoque' => 'integer',
        ];
    }

    /**
     * Verifica se o item é um produto.
     */
    public function isProduto(): bool
    {
        return $this->tipo === self::TIPO_PRODUTO;
    }

    /**
     * Verifica se o item é um serviço.
     */
    public function isServico(): bool
    {
        return $this->tipo === self::TIPO_SERVICO;
    }

    /**
     * Verifica se o item está ativo.
     */
    public function isAtivo(): bool
    {
        return $this->status === self::STATUS_ATIVO;
    }

    /**
     * Verifica a disponibilidade básica do item.
     */
    public function isDisponivel(): bool
    {
        if (!$this->isAtivo()) {
            return false;
        }

        return $this->isServico()
            || ($this->isProduto() && $this->estoque > 0);
    }

    /**
     * Registros de utilização do item em agendamentos.
     */
    public function agendamentoItens(): HasMany
    {
        return $this->hasMany(
            AgendamentoItem::class,
            'item_catalogo_id'
        );
    }
}