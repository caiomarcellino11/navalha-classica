<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Http\Requests\ListarItemCatalogoRequest;
use App\Http\Requests\StoreItemCatalogoRequest;
use App\Http\Requests\UpdateItemCatalogoRequest;
use App\Http\Resources\ItemCatalogoResource;
use App\Models\ItemCatalogo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    /**
     * Lista os itens do catálogo com filtros e paginação.
     */
    public function index(
        ListarItemCatalogoRequest $request
    ): JsonResponse {
        $dados = $request->validated();
        $query = ItemCatalogo::query();

        $this->aplicarFiltros($query, $dados);
        $this->aplicarOrdenacao($query, $dados);

        $itens = $query->paginate(
            (int) ($dados['per_page'] ?? 15),
            ['*'],
            'page',
            (int) ($dados['page'] ?? 1)
        )->appends($dados)->through(
            fn(ItemCatalogo $item): array => (new ItemCatalogoResource($item))->resolve($request)
        );

        return response()->json($itens, 200);
    }

    /**
     * Aplica os filtros disponíveis no catálogo.
     */
    private function aplicarFiltros(
        Builder $query,
        array $dados
    ): void {
        foreach (['tipo', 'categoria', 'status'] as $campo) {
            if (isset($dados[$campo])) {
                $query->where($campo, $dados[$campo]);
            }
        }

        $busca = trim($dados['busca'] ?? '');

        if ($busca !== '') {
            $query->whereLike('nome', '%' . $busca . '%');
        }
    }

    /**
     * Ordena os resultados de maneira consistente.
     */
    private function aplicarOrdenacao(
        Builder $query,
        array $dados
    ): void {
        if (isset($dados['ordenar_preco'])) {
            $query->orderBy('preco', $dados['ordenar_preco']);
        }

        $query->orderBy('nome')->orderBy('id');
    }

    /**
     * Mantém a consistência entre produtos e serviços.
     */
    private function normalizarDados(array $dados): array
    {
        if ($dados['tipo'] === ItemCatalogo::TIPO_PRODUTO) {
            $dados['duracao_minutos'] = null;
        } else {
            $dados['estoque'] = null;
        }

        return $dados;
    }

    /**
     * Cadastra um produto ou serviço.
     */
    public function store(
        StoreItemCatalogoRequest $request
    ): JsonResponse {
        $dados = $this->normalizarDados($request->validated());

        $item = ItemCatalogo::create($dados);

        return response()->json([
            'message' => 'Item cadastrado com sucesso.',
            'item' => (new ItemCatalogoResource(
                $item->refresh()
            ))->resolve($request),
        ], 201);
    }

    /**
     * Consulta um item específico do catálogo.
     */
    public function show(
        Request $request,
        ItemCatalogo $item
    ): JsonResponse {
        return response()->json(
            (new ItemCatalogoResource($item))->resolve($request),
            200
        );
    }

    /**
     * Atualiza um item sem comprometer o estoque ou o histórico.
     */
    public function update(
        UpdateItemCatalogoRequest $request,
        ItemCatalogo $item
    ): JsonResponse {
        return DB::transaction(function () use (
            $request,
            $item
        ): JsonResponse {
            $item = ItemCatalogo::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            $dados = $this->normalizarDados(
                $request->dadosParaAtualizacao($item)
            );

            if ($this->alteracaoTipoInvalida($item, $dados)) {
                return response()->json([
                    'message' =>
                    'Não é possível alterar o tipo de um item vinculado a agendamentos.',
                ], 409);
            }

            $item->update($dados);

            return response()->json([
                'message' => 'Item atualizado com sucesso.',
                'item' => (new ItemCatalogoResource(
                    $item->refresh()
                ))->resolve($request),
            ], 200);
        }, 3);
    }

    /**
     * Exclui apenas itens sem vínculo com agendamentos.
     */
    public function destroy(ItemCatalogo $item): JsonResponse
    {
        return DB::transaction(function () use ($item): JsonResponse {
            $item = ItemCatalogo::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            if ($item->agendamentoItens()->exists()) {
                return response()->json([
                    'message' =>
                    'Não é possível excluir um item vinculado a agendamentos. Desative-o.',
                ], 409);
            }

            $item->delete();

            return response()->json([
                'message' => 'Item excluído com sucesso.',
            ], 200);
        }, 3);
    }

    /**
     * Impede alterações de tipo em itens com histórico.
     */
    private function alteracaoTipoInvalida(
        ItemCatalogo $item,
        array $dados
    ): bool {
        return $item->tipo !== $dados['tipo']
            && $item->agendamentoItens()->exists();
    }
}
