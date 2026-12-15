<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendamentoService
{
    private const DURACAO_MAXIMA_MINUTOS = 720;

    /**
     * Cria um agendamento de maneira transacional.
     */
    public function criar(array $dados): Agendamento
    {
        return DB::transaction(function () use ($dados): Agendamento {
            $this->bloquearCliente((int) $dados['cliente_id']);
            $this->bloquearBarbeiro((int) $dados['barbeiro_id']);

            $catalogo = $this->buscarItens($dados['itens']);

            $calculo = $this->calcularItens(
                $dados['itens'],
                $catalogo
            );

            $inicio = CarbonImmutable::parse($dados['inicio'])->utc();
            $fim = $inicio->addMinutes($calculo['duracao']);

            $this->validarHorario(
                (int) $dados['barbeiro_id'],
                $inicio,
                $fim
            );

            $agendamento = $this->persistirAgendamento(
                $dados,
                $inicio,
                $fim,
                $calculo
            );

            $this->reservarEstoque($calculo['itens'], $catalogo);

            return $agendamento->load([
                'cliente',
                'barbeiro',
                'itens',
            ]);
        }, 3);
    }

    /**
     * Confirma e protege o cliente durante a operação.
     */
    private function bloquearCliente(int $id): void
    {
        $cliente = Cliente::query()
            ->lockForUpdate()
            ->find($id);

        if (!$cliente) {
            throw ValidationException::withMessages([
                'cliente_id' => 'O cliente informado não existe.',
            ]);
        }
    }

    /**
     * Bloqueia o profissional para serializar agendamentos.
     */
    private function bloquearBarbeiro(int $id): void
    {
        $barbeiro = User::query()
            ->where('role', 'barbeiro')
            ->lockForUpdate()
            ->find($id);

        if (!$barbeiro) {
            throw ValidationException::withMessages([
                'barbeiro_id' => 'O barbeiro informado não está disponível.',
            ]);
        }
    }

    /**
     * Busca e bloqueia os itens em ordem consistente.
     */
    private function buscarItens(array $itens): Collection
    {
        $ids = array_map(
            static fn(array $item): int =>
            (int) $item['item_catalogo_id'],
            $itens
        );

        return ItemCatalogo::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Calcula valores e duração utilizando o catálogo.
     */
    private function calcularItens(
        array $itens,
        Collection $catalogo
    ): array {
        $registros = [];
        $totalCentavos = 0;
        $duracao = 0;

        foreach ($itens as $indice => $dados) {
            $item = $catalogo->get((int) $dados['item_catalogo_id']);
            $quantidade = (int) $dados['quantidade'];

            $this->validarItem($item, $quantidade, $indice);

            $subtotal = $this->paraCentavos($item->preco)
                * $quantidade;

            $totalCentavos += $subtotal;

            if ($item->isServico()) {
                $duracao += $item->duracao_minutos * $quantidade;
            }

            $registros[] = $this->montarItem(
                $item,
                $quantidade,
                $subtotal
            );
        }

        $this->validarDuracao($duracao);

        return [
            'itens' => $registros,
            'total' => $this->formatarCentavos($totalCentavos),
            'duracao' => $duracao,
        ];
    }

    /**
     * Verifica existência, status e estoque do item.
     */
    private function validarItem(
        ?ItemCatalogo $item,
        int $quantidade,
        int $indice
    ): void {
        if (!$item || !$item->isAtivo()) {
            throw ValidationException::withMessages([
                "itens.{$indice}.item_catalogo_id" =>
                'O item informado não está disponível.',
            ]);
        }

        if ($item->isProduto() && $item->estoque < $quantidade) {
            throw ValidationException::withMessages([
                "itens.{$indice}.quantidade" =>
                'Quantidade superior ao estoque disponível.',
            ]);
        }
    }

    /**
     * Preserva os dados originais do catálogo.
     */
    private function montarItem(
        ItemCatalogo $item,
        int $quantidade,
        int $subtotal
    ): array {
        return [
            'item_catalogo_id' => $item->id,
            'nome_item' => $item->nome,
            'tipo_item' => $item->tipo,
            'quantidade' => $quantidade,
            'preco_unitario' => $item->preco,
            'duracao_minutos' => $item->duracao_minutos,
            'subtotal' => $this->formatarCentavos($subtotal),
        ];
    }

    /**
     * Exige pelo menos um serviço e limita a duração.
     */
    private function validarDuracao(int $duracao): void
    {
        if ($duracao <= 0) {
            throw ValidationException::withMessages([
                'itens' => 'Selecione pelo menos um serviço.',
            ]);
        }

        if ($duracao > self::DURACAO_MAXIMA_MINUTOS) {
            throw ValidationException::withMessages([
                'itens' => 'O atendimento não pode ultrapassar 12 horas.',
            ]);
        }
    }

    /**
     * Impede horários retroativos e sobrepostos.
     */
    private function validarHorario(
        int $barbeiroId,
        CarbonImmutable $inicio,
        CarbonImmutable $fim
    ): void {
        if ($inicio->lessThanOrEqualTo(now('UTC'))) {
            throw ValidationException::withMessages([
                'inicio' => 'O horário do atendimento deve ser futuro.',
            ]);
        }

        $conflito = Agendamento::query()
            ->where('barbeiro_id', $barbeiroId)
            ->whereIn('status', [
                Agendamento::STATUS_PENDENTE,
                Agendamento::STATUS_CONFIRMADO,
            ])
            ->where('inicio', '<', $fim)
            ->where('fim', '>', $inicio)
            ->exists();

        if ($conflito) {
            throw ValidationException::withMessages([
                'inicio' => 'O barbeiro já possui um atendimento nesse período.',
            ]);
        }
    }

    /**
     * Persiste o agendamento e seus itens.
     */
    private function persistirAgendamento(
        array $dados,
        CarbonImmutable $inicio,
        CarbonImmutable $fim,
        array $calculo
    ): Agendamento {
        $agendamento = Agendamento::create([
            'cliente_id' => $dados['cliente_id'],
            'barbeiro_id' => $dados['barbeiro_id'],
            'inicio' => $inicio,
            'fim' => $fim,
            'valor_total' => $calculo['total'],
            'status' => Agendamento::STATUS_PENDENTE,
            'observacoes' => $dados['observacoes'] ?? null,
        ]);

        $agendamento->itens()->createMany($calculo['itens']);

        return $agendamento;
    }

    /**
     * Reserva as unidades dos produtos selecionados.
     */
    private function reservarEstoque(
        array $itens,
        Collection $catalogo
    ): void {
        foreach ($itens as $dados) {
            $item = $catalogo->get($dados['item_catalogo_id']);

            if ($item->isProduto()) {
                $item->decrement(
                    'estoque',
                    $dados['quantidade']
                );
            }
        }
    }

    /**
     * Converte um valor decimal em centavos.
     */
    private function paraCentavos(string $valor): int
    {
        [$inteiro, $decimal] = explode('.', $valor);

        return ((int) $inteiro * 100) + (int) $decimal;
    }

    /**
     * Converte centavos para uma string monetária.
     */
    private function formatarCentavos(int $centavos): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($centavos, 100),
            $centavos % 100
        );
    }

    /**
     * Altera o status de maneira transacional.
     */
    public function alterarStatus(
        int $agendamentoId,
        string $novoStatus
    ): Agendamento {
        return DB::transaction(function () use (
            $agendamentoId,
            $novoStatus
        ): Agendamento {
            $agendamento = Agendamento::query()
                ->lockForUpdate()
                ->findOrFail($agendamentoId);

            $this->validarTransicao($agendamento, $novoStatus);

            if ($novoStatus === Agendamento::STATUS_CANCELADO) {
                $this->devolverEstoque($agendamento);
            }

            $agendamento->update(['status' => $novoStatus]);

            return $agendamento->refresh()->load([
                'cliente',
                'barbeiro',
                'itens',
            ]);
        }, 3);
    }

    /**
     * Verifica se a transição de status é permitida.
     */
    private function validarTransicao(
        Agendamento $agendamento,
        string $novoStatus
    ): void {
        $permitidos = match ($agendamento->status) {
            Agendamento::STATUS_PENDENTE => [
                Agendamento::STATUS_CONFIRMADO,
                Agendamento::STATUS_CANCELADO,
            ],

            Agendamento::STATUS_CONFIRMADO => [
                Agendamento::STATUS_CONCLUIDO,
                Agendamento::STATUS_CANCELADO,
            ],

            default => [],
        };

        if (!in_array($novoStatus, $permitidos, true)) {
            throw ValidationException::withMessages([
                'status' => 'Esta alteração de status não é permitida.',
            ]);
        }

        if (
            $novoStatus === Agendamento::STATUS_CONCLUIDO
            && $agendamento->fim->greaterThan(now('UTC'))
        ) {
            throw ValidationException::withMessages([
                'status' =>
                'O atendimento não pode ser concluído antes do horário de término.',
            ]);
        }
    }

    /**
     * Devolve os produtos reservados no agendamento.
     */
    private function devolverEstoque(
        Agendamento $agendamento
    ): void {
        $itens = $agendamento->itens()
            ->where('tipo_item', ItemCatalogo::TIPO_PRODUTO)
            ->orderBy('item_catalogo_id')
            ->get();

        $produtos = ItemCatalogo::query()
            ->whereIn('id', $itens->pluck('item_catalogo_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($itens as $item) {
            $produto = $produtos->get($item->item_catalogo_id);

            $this->validarDevolucao($produto, $item->quantidade);

            $produto->increment('estoque', $item->quantidade);
        }
    }

    /**
     * Garante a consistência da devolução de estoque.
     */
    private function validarDevolucao(
        ?ItemCatalogo $produto,
        int $quantidade
    ): void {
        if (
            !$produto
            || !$produto->isProduto()
            || $produto->estoque === null
        ) {
            throw ValidationException::withMessages([
                'status' =>
                'Não foi possível devolver o produto ao estoque.',
            ]);
        }

        if ($produto->estoque > 2147483647 - $quantidade) {
            throw ValidationException::withMessages([
                'status' =>
                'A devolução ultrapassaria o limite de estoque permitido.',
            ]);
        }
    }
}
