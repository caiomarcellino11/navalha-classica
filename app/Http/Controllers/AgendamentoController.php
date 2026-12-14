<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ListarAgendamentoRequest;
use App\Http\Requests\StoreAgendamentoRequest;
use App\Http\Requests\UpdateStatusAgendamentoRequest;
use App\Http\Resources\AgendamentoResource;
use App\Models\Agendamento;
use App\Services\AgendamentoService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    public function __construct(
        private readonly AgendamentoService $service
    ) {}

    /**
     * Lista agendamentos com filtros, paginação e controle de acesso.
     */
    public function index(
        ListarAgendamentoRequest $request
    ): JsonResponse {
        $dados = $request->validated();

        $query = Agendamento::query()->with([
            'cliente:id,nome',
            'barbeiro:id,name',
            'itens',
        ]);

        $this->restringirListagem($request, $query);
        $this->aplicarFiltros($query, $dados);
        $this->aplicarOrdenacao($query, $dados);

        $agendamentos = $query->paginate(
            (int) ($dados['per_page'] ?? 15),
            ['*'],
            'page',
            (int) ($dados['page'] ?? 1)
        )->appends($dados)->through(
            fn(Agendamento $agendamento): array => (new AgendamentoResource(
                $agendamento
            ))->resolve($request)
        );

        return response()->json($agendamentos, 200);
    }

    /**
     * Cadastra um novo agendamento.
     */
    public function store(
        StoreAgendamentoRequest $request
    ): JsonResponse {
        $this->autorizarGerenciamento($request);

        $agendamento = $this->service->criar(
            $request->validated()
        );

        return response()->json([
            'message' => 'Agendamento cadastrado com sucesso.',
            'agendamento' => (new AgendamentoResource(
                $agendamento
            ))->resolve($request),
        ], 201);
    }

    /**
     * Consulta um agendamento específico.
     */
    public function show(
        Request $request,
        Agendamento $agendamento
    ): JsonResponse {
        $this->autorizarConsulta($request, $agendamento);

        $agendamento->load([
            'cliente',
            'barbeiro',
            'itens',
        ]);

        return response()->json(
            (new AgendamentoResource(
                $agendamento
            ))->resolve($request),
            200
        );
    }

    /**
     * Altera o status de um agendamento.
     */
    public function update(
        UpdateStatusAgendamentoRequest $request,
        Agendamento $agendamento
    ): JsonResponse {
        $this->autorizarGerenciamento($request);

        $resultado = $this->service->alterarStatus(
            (int) $agendamento->id,
            $request->validated('status')
        );

        return response()->json([
            'message' => 'Status atualizado com sucesso.',
            'agendamento' => (new AgendamentoResource(
                $resultado
            ))->resolve($request),
        ], 200);
    }

    /**
     * Cancela o atendimento sem excluir seu histórico.
     */
    public function destroy(
        Request $request,
        Agendamento $agendamento
    ): JsonResponse {
        $this->autorizarGerenciamento($request);

        $resultado = $this->service->alterarStatus(
            (int) $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        return response()->json([
            'message' => 'Agendamento cancelado com sucesso.',
            'agendamento' => (new AgendamentoResource(
                $resultado
            ))->resolve($request),
        ], 200);
    }

    /**
     * Restringe operações administrativas.
     */
    private function autorizarGerenciamento(
        Request $request
    ): void {
        abort_unless(
            in_array(
                $request->user()?->role,
                ['admin', 'recepcionista'],
                true
            ),
            403,
            'Você não possui permissão para realizar esta operação.'
        );
    }

    /**
     * Restringe barbeiros aos próprios atendimentos.
     */
    private function autorizarConsulta(
        Request $request,
        Agendamento $agendamento
    ): void {
        $usuario = $request->user();

        if (in_array(
            $usuario?->role,
            ['admin', 'recepcionista'],
            true
        )) {
            return;
        }

        abort_unless(
            $usuario?->role === 'barbeiro'
                && (int) $usuario->id === (int) $agendamento->barbeiro_id,
            404,
            'Recurso não encontrado.'
        );
    }

    /**
     * Restringe a listagem conforme o perfil do usuário.
     */
    private function restringirListagem(
        Request $request,
        Builder $query
    ): void {
        $usuario = $request->user();

        abort_unless(
            in_array(
                $usuario?->role,
                ['admin', 'recepcionista', 'barbeiro'],
                true
            ),
            403,
            'Você não possui permissão para realizar esta operação.'
        );

        if ($usuario->role === 'barbeiro') {
            $query->where('barbeiro_id', $usuario->id);
        }
    }

    /**
     * Aplica os filtros de agendamento.
     */
    private function aplicarFiltros(
        Builder $query,
        array $dados
    ): void {
        foreach (['cliente_id', 'barbeiro_id', 'status'] as $campo) {
            if (isset($dados[$campo])) {
                $query->where($campo, $dados[$campo]);
            }
        }

        $this->aplicarFiltroPeriodo($query, $dados);
    }

    /**
     * Converte os limites do período local para UTC.
     */
    private function aplicarFiltroPeriodo(
        Builder $query,
        array $dados
    ): void {
        if (isset($dados['data_inicio'])) {
            $inicio = CarbonImmutable::parse(
                $dados['data_inicio'],
                'America/Sao_Paulo'
            )->startOfDay()->utc();

            $query->where('inicio', '>=', $inicio);
        }

        if (isset($dados['data_fim'])) {
            $fim = CarbonImmutable::parse(
                $dados['data_fim'],
                'America/Sao_Paulo'
            )->startOfDay()->addDay()->utc();

            $query->where('inicio', '<', $fim);
        }
    }

    /**
     * Ordena os agendamentos de maneira consistente.
     */
    private function aplicarOrdenacao(
        Builder $query,
        array $dados
    ): void {
        $query
            ->orderBy(
                'inicio',
                $dados['ordenar_horario'] ?? 'asc'
            )
            ->orderBy('id');
    }
}
