<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateClienteRequest;
use App\Models\Cliente;
use App\Http\Requests\StoreClienteRequest;
use Illuminate\Http\JsonResponse;

class ClienteController extends Controller
{
    /**
     * Listar todos os clientes.
     */
    public function index(): JsonResponse
    {
        $clientes = Cliente::orderBy('nome')->get();

        return response()->json($clientes, 200);
    }

    /**
     * Cadastrar um novo cliente.
     */
    public function store(StoreClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::create($request->validated());

        return response()->json([
            'message' => 'Cliente cadastrado com sucesso.',
            'cliente' => $cliente
        ], 201);
    }

    /**
 * Consultar um cliente específico.
 */
public function show(Cliente $cliente): JsonResponse
{
    return response()->json($cliente, 200);
}

   /**
 * Atualizar um cliente.
 */
public function update(
    UpdateClienteRequest $request,
    Cliente $cliente
): JsonResponse
{
    $cliente->update($request->validated());

    return response()->json([
        'message' => 'Cliente atualizado com sucesso.',
        'cliente' => $cliente->refresh()
    ], 200);
}

   /**
 * Excluir um cliente.
 */
public function destroy(Cliente $cliente): JsonResponse
{
    $cliente->delete();

    return response()->json([
        'message' => 'Cliente excluído com sucesso.'
    ], 200);
}
}