<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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
            fn (ItemCatalogo $item): array =>
                (new ItemCatalogoResource($item))->resolve($request)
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
            $query->whereLike('nome', '%'.$busca.'%');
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
     * Atualiza um produto ou serviço.
     */
    public function update(
        UpdateItemCatalogoRequest $request,
        ItemCatalogo $item
    ): JsonResponse {
        $dados = $this->normalizarDados($request->validated());

        $item->update($dados);

        return response()->json([
            'message' => 'Item atualizado com sucesso.',
            'item' => (new ItemCatalogoResource(
                $item->refresh()
            ))->resolve($request),
        ], 200);
    }

    /**
     * Exclui um item do catálogo.
     */
    public function destroy(ItemCatalogo $item): JsonResponse
    {
        $item->delete();

        return response()->json([
            'message' => 'Item excluído com sucesso.',
        ], 200);
    }
}