<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agendamento extends Model
{
    use HasFactory;

    protected $table = 'agendamentos';

    public const STATUS_PENDENTE = 'pendente';
    public const STATUS_CONFIRMADO = 'confirmado';
    public const STATUS_CONCLUIDO = 'concluido';
    public const STATUS_CANCELADO = 'cancelado';

    protected $fillable = [
        'cliente_id',
        'barbeiro_id',
        'inicio',
        'fim',
        'valor_total',
        'status',
        'observacoes',
    ];

    /**
     * Define os tipos dos atributos.
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'immutable_datetime',
            'fim' => 'immutable_datetime',
            'valor_total' => 'decimal:2',
        ];
    }

    /**
     * Cliente vinculado ao agendamento.
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Profissional responsável pelo atendimento.
     */
    public function barbeiro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barbeiro_id');
    }

    /**
     * Produtos e serviços vinculados ao atendimento.
     */
    public function itens(): HasMany
    {
        return $this->hasMany(AgendamentoItem::class);
    }

    /**
     * Verifica se o agendamento está pendente.
     */
    public function isPendente(): bool
    {
        return $this->status === self::STATUS_PENDENTE;
    }

    /**
     * Verifica se o agendamento está confirmado.
     */
    public function isConfirmado(): bool
    {
        return $this->status === self::STATUS_CONFIRMADO;
    }

    /**
     * Verifica se o atendimento foi concluído.
     */
    public function isConcluido(): bool
    {
        return $this->status === self::STATUS_CONCLUIDO;
    }

    /**
     * Verifica se o agendamento foi cancelado.
     */
    public function isCancelado(): bool
    {
        return $this->status === self::STATUS_CANCELADO;
    }

    /**
     * Verifica se o agendamento está em um estado final.
     */
    public function isFinalizado(): bool
    {
        return $this->isConcluido() || $this->isCancelado();
    }

    /**
     * Verifica se o agendamento ainda reserva um horário.
     */
    public function ocupaHorario(): bool
    {
        return $this->isPendente() || $this->isConfirmado();
    }

    /**
     * Retorna a duração total do atendimento em minutos.
     */
    public function duracaoTotal(): int
    {
        return (int) $this->inicio->diffInMinutes($this->fim);
    }
}