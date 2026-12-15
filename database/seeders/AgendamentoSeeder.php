<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use App\Services\AgendamentoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AgendamentoSeeder extends Seeder
{
    /**
     * Popula o banco com agendamentos fictícios.
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException(
                'Seeder permitido apenas em desenvolvimento e testes.'
            );
        }

        DB::transaction(function (): void {
            $this->criarAgendamentos();
        });
    }

    /**
     * Carrega os registros necessários e gera os atendimentos.
     */
    private function criarAgendamentos(): void
    {
        $clientes = Cliente::query()
            ->orderBy('id')
            ->get();

        $barbeiros = User::query()
            ->where('role', 'barbeiro')
            ->orderBy('id')
            ->get();

        $servicos = ItemCatalogo::query()
            ->where('tipo', ItemCatalogo::TIPO_SERVICO)
            ->where('status', ItemCatalogo::STATUS_ATIVO)
            ->orderBy('id')
            ->get();

        $produtos = ItemCatalogo::query()
            ->where('tipo', ItemCatalogo::TIPO_PRODUTO)
            ->where('status', ItemCatalogo::STATUS_ATIVO)
            ->orderBy('id')
            ->get();

        if (
            $clientes->count() !== 12
            || $barbeiros->count() !== 3
            || $servicos->count() !== 5
            || $produtos->count() !== 5
            || Agendamento::query()->exists()
        ) {
            throw new RuntimeException(
                'O banco não possui os dados iniciais esperados.'
            );
        }

        $service = app(AgendamentoService::class);

        $inicioBase = now('America/Sao_Paulo')
            ->toImmutable()
            ->addDay()
            ->setTime(10, 0);

        for ($indice = 0; $indice < 15; $indice++) {
            $cliente = $clientes[$indice % $clientes->count()];
            $barbeiro = $barbeiros[$indice % $barbeiros->count()];
            $servico = $servicos[$indice % $servicos->count()];

            $inicio = $inicioBase->addDays(
                intdiv($indice, 3)
            );

            $itens = [
                [
                    'item_catalogo_id' => $servico->id,
                    'quantidade' => 1,
                ],
            ];

            // Alguns atendimentos também incluem um produto.
            if ($indice % 2 === 0) {
                $produto = $produtos[
                    intdiv($indice, 2) % $produtos->count()
                ];

                $itens[] = [
                    'item_catalogo_id' => $produto->id,
                    'quantidade' => 1,
                ];
            }

            $agendamento = $service->criar([
                'cliente_id' => $cliente->id,
                'barbeiro_id' => $barbeiro->id,
                'inicio' => $inicio->toIso8601String(),
                'itens' => $itens,
                'observacoes' => $cliente->observacoes,
            ]);

            $this->definirStatus(
                $service,
                $agendamento,
                $indice
            );
        }
    }

    /**
     * Distribui os atendimentos entre os estados disponíveis.
     */
    private function definirStatus(
        AgendamentoService $service,
        Agendamento $agendamento,
        int $indice
    ): void {
        $status = match ($indice % 5) {
            0, 1 => Agendamento::STATUS_CONFIRMADO,
            4 => Agendamento::STATUS_CANCELADO,
            default => Agendamento::STATUS_PENDENTE,
        };

        if ($status !== Agendamento::STATUS_PENDENTE) {
            $service->alterarStatus(
                (int) $agendamento->id,
                $status
            );
        }
    }
}