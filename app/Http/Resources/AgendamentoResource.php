<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AgendamentoItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgendamentoResource extends JsonResource
{
    /**
     * Define os dados públicos do agendamento.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'barbeiro_id' => $this->barbeiro_id,
            'inicio' => $this->inicio->utc()->toIso8601String(),
            'fim' => $this->fim->utc()->toIso8601String(),
            'duracao_total_minutos' => $this->duracaoTotal(),
            'valor_total' => $this->valor_total,
            'status' => $this->status,
            'observacoes' => $this->observacoes,

            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nome' => $this->cliente->nome,
            ]),

            'barbeiro' => $this->whenLoaded('barbeiro', fn () => [
                'id' => $this->barbeiro->id,
                'nome' => $this->barbeiro->name,
            ]),

            'itens' => $this->whenLoaded(
                'itens',
                fn () => $this->itens
                    ->map(fn (AgendamentoItem $item): array =>
                        $this->formatarItem($item))
                    ->values()
                    ->all()
            ),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Preserva os dados históricos dos itens.
     */
    private function formatarItem(AgendamentoItem $item): array
    {
        return [
            'id' => $item->id,
            'item_catalogo_id' => $item->item_catalogo_id,
            'nome_item' => $item->nome_item,
            'tipo_item' => $item->tipo_item,
            'quantidade' => $item->quantidade,
            'preco_unitario' => $item->preco_unitario,
            'duracao_minutos' => $item->duracao_minutos,
            'subtotal' => $item->subtotal,
        ];
    }
}