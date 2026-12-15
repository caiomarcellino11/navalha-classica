<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemCatalogoRequest;
use App\Http\Requests\UpdateItemCatalogoRequest;
use App\Http\Requests\Web\ListarItemCatalogoRequest;
use App\Models\ItemCatalogo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class CatalogoController extends Controller
{
    /**
     * Lista produtos e serviços com filtros e paginação.
     */
    public function index(
        ListarItemCatalogoRequest $request
    ): View {
        $dados = $request->validated();
        $query = ItemCatalogo::query();

        $this->aplicarFiltros($query, $dados);
        $this->aplicarOrdenacao($query, $dados);

        $itens = $query->paginate(
            (int) ($dados['per_page'] ?? 15),
            ['*'],
            'page',
            (int) ($dados['page'] ?? 1)
        )->appends($dados);

        $categorias = ItemCatalogo::query()
            ->select('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');

        return view('web.catalogo.index', [
            'itens' => $itens,
            'categorias' => $categorias,
            'filtros' => $dados,
        ]);
    }

    /**
     * Exibe o formulário de cadastro.
     */
    public function create(): View
    {
        return view('web.catalogo.create', [
            'item' => new ItemCatalogo([
                'tipo' => ItemCatalogo::TIPO_SERVICO,
                'status' => ItemCatalogo::STATUS_ATIVO,
            ]),
        ]);
    }

    /**
     * Cadastra um produto ou serviço.
     */
    public function store(
        StoreItemCatalogoRequest $request
    ): RedirectResponse {
        $item = ItemCatalogo::create(
            $this->normalizarDados($request->validated())
        );

        return redirect()
            ->route('web.catalogo.show', $item)
            ->with('success', 'Item cadastrado com sucesso.');
    }

    /**
     * Exibe os detalhes de um item.
     */
    public function show(ItemCatalogo $item): View
    {
        $item->loadCount('agendamentoItens');

        return view('web.catalogo.show', [
            'item' => $item,
        ]);
    }

    /**
     * Exibe o formulário de edição.
     */
    public function edit(ItemCatalogo $item): View
    {
        return view('web.catalogo.edit', [
            'item' => $item,
        ]);
    }

    /**
     * Atualiza um item preservando estoque e histórico.
     */
    public function update(
        UpdateItemCatalogoRequest $request,
        ItemCatalogo $item
    ): RedirectResponse {
        $controle = $request->validate([
            'estoque_original' => [
                'present',
                'nullable',
                'integer',
                'min:0',
                'max:2147483647',
            ],
        ]);

        $estoqueOriginal = $controle['estoque_original'] === null
            ? null
            : (int) $controle['estoque_original'];

        $erro = DB::transaction(function () use (
            $request,
            $item,
            $estoqueOriginal
        ): ?string {
            $registro = ItemCatalogo::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            if ($registro->estoque !== $estoqueOriginal) {
                return 'O estoque foi alterado desde a abertura do formulário. Confira os valores atuais.';
            }

            $dados = $this->normalizarDados(
                $request->dadosParaAtualizacao($registro)
            );

            if ($this->alteracaoTipoInvalida($registro, $dados)) {
                return 'Não é possível alterar o tipo de um item vinculado a agendamentos.';
            }

            $registro->update($dados);

            return null;
        }, 3);

        if ($erro !== null) {
            return redirect()
                ->route('web.catalogo.edit', $item)
                ->with('error', $erro);
        }

        return redirect()
            ->route('web.catalogo.show', $item)
            ->with('success', 'Item atualizado com sucesso.');
    }

    /**
     * Exclui apenas itens sem histórico de utilização.
     */
    public function destroy(ItemCatalogo $item): RedirectResponse
    {
        $excluido = DB::transaction(function () use ($item): bool {
            $registro = ItemCatalogo::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            if ($registro->agendamentoItens()->exists()) {
                return false;
            }

            return $registro->delete() === true;
        }, 3);

        if (!$excluido) {
            return redirect()
                ->route('web.catalogo.show', $item)
                ->with(
                    'error',
                    'Não foi possível excluir o item. Itens com histórico devem ser desativados.'
                );
        }

        return redirect()
            ->route('web.catalogo.index')
            ->with('success', 'Item excluído com sucesso.');
    }

    /**
     * Aplica os filtros disponíveis.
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
     * Ordena os resultados.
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
     * Protege o tipo dos itens com histórico.
     */
    private function alteracaoTipoInvalida(
        ItemCatalogo $item,
        array $dados
    ): bool {
        return $item->tipo !== $dados['tipo']
            && $item->agendamentoItens()->exists();
    }
}