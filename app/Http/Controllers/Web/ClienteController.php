<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Http\Requests\Web\ListarClienteRequest;
use App\Models\Cliente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    /**
     * Lista clientes com busca e paginação.
     */
    public function index(ListarClienteRequest $request): View
    {
        $dados = $request->validated();
        $busca = trim($dados['busca'] ?? '');

        $query = Cliente::query();

        $this->aplicarBusca($query, $busca);

        $clientes = $query
            ->orderBy('nome')
            ->orderBy('id')
            ->paginate(
                (int) ($dados['per_page'] ?? 15),
                ['*'],
                'page',
                (int) ($dados['page'] ?? 1)
            )
            ->appends($dados);

        return view('web.clientes.index', [
            'clientes' => $clientes,
            'busca' => $busca,
        ]);
    }

    /**
     * Exibe o formulário de cadastro.
     */
    public function create(): View
    {
        return view('web.clientes.create', [
            'cliente' => new Cliente(),
        ]);
    }

    /**
     * Cadastra um novo cliente.
     */
    public function store(
        StoreClienteRequest $request
    ): RedirectResponse {
        $cliente = Cliente::create(
            $request->validated()
        );

        return redirect()
            ->route('web.clientes.show', $cliente)
            ->with('success', 'Cliente cadastrado com sucesso.');
    }

    /**
     * Exibe os detalhes do cliente.
     */
    public function show(Cliente $cliente): View
    {
        $cliente->loadCount('agendamentos');

        return view('web.clientes.show', [
            'cliente' => $cliente,
        ]);
    }

    /**
     * Exibe o formulário de edição.
     */
    public function edit(Cliente $cliente): View
    {
        return view('web.clientes.edit', [
            'cliente' => $cliente,
        ]);
    }

    /**
     * Atualiza os dados do cliente.
     */
    public function update(
        UpdateClienteRequest $request,
        Cliente $cliente
    ): RedirectResponse {
        $cliente->update($request->validated());

        return redirect()
            ->route('web.clientes.show', $cliente)
            ->with('success', 'Cliente atualizado com sucesso.');
    }

    /**
     * Exclui clientes sem histórico de agendamentos.
     */
    public function destroy(Cliente $cliente): RedirectResponse
    {
        $excluido = DB::transaction(function () use ($cliente): bool {
            $registro = Cliente::query()
                ->lockForUpdate()
                ->findOrFail($cliente->getKey());

            if ($registro->agendamentos()->exists()) {
                return false;
            }

            return $registro->delete() === true;
        }, 3);

        if (!$excluido) {
            return redirect()
                ->route('web.clientes.show', $cliente)
                ->with('error', 'Não foi possível excluir o cliente. Verifique se existem agendamentos vinculados.');
        }

        return redirect()
            ->route('web.clientes.index')
            ->with('success', 'Cliente excluído com sucesso.');
    }

    /**
     * Filtra clientes pelo nome ou identificador.
     */
    private function aplicarBusca(
        Builder $query,
        string $busca
    ): void {
        if ($busca === '') {
            return;
        }

        $id = filter_var($busca, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id !== false) {
            $query->whereKey($id);
            return;
        }

        $query->whereLike('nome', '%' . $busca . '%');
    }
}