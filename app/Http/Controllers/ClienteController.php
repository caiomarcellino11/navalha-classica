<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ListarClienteRequest;
use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Models\Cliente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ClienteController extends Controller
{
    /**
     * Lista clientes com busca e paginação.
     */
    public function index(ListarClienteRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $query = Cliente::query();

        $this->aplicarBusca($query, $dados['busca'] ?? '');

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

        return response()->json($clientes, 200);
    }

    /**
     * Filtra clientes pelo nome ou identificador.
     */
    private function aplicarBusca(Builder $query, string $busca): void
    {
        $busca = trim($busca);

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

        $query->whereLike('nome', '%'.$busca.'%');
    }

    /**
     * Cadastra um novo cliente.
     */
    public function store(StoreClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::create($request->validated());

        return response()->json([
            'message' => 'Cliente cadastrado com sucesso.',
            'cliente' => $cliente,
        ], 201);
    }

    /**
     * Consulta um cliente específico.
     */
    public function show(Cliente $cliente): JsonResponse
    {
        return response()->json($cliente, 200);
    }

    /**
     * Atualiza os dados de um cliente.
     */
    public function update(
        UpdateClienteRequest $request,
        Cliente $cliente
    ): JsonResponse {
        $cliente->update($request->validated());

        return response()->json([
            'message' => 'Cliente atualizado com sucesso.',
            'cliente' => $cliente->refresh(),
        ], 200);
    }

    /**
     * Exclui um cliente.
     */
    public function destroy(Cliente $cliente): JsonResponse
    {
        $cliente->delete();

        return response()->json([
            'message' => 'Cliente excluído com sucesso.',
        ], 200);
    }
}