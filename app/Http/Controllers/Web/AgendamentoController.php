<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStatusAgendamentoRequest;
use App\Http\Requests\Web\ListarAgendamentoRequest;
use App\Http\Requests\Web\StoreAgendamentoRequest;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use App\Models\User;
use App\Services\AgendamentoService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    public function __construct(
        private readonly AgendamentoService $service
    ) {}

    /**
     * Lista agendamentos conforme o perfil autenticado.
     */
    public function index(
        ListarAgendamentoRequest $request
    ): View {
        $usuario = $request->user();
        $dados = $request->validated();

        $isBarbeiro = $usuario->role === 'barbeiro';

        $query = Agendamento::query()->with([
            'cliente:id,nome',
            'barbeiro:id,name',
            'itens',
        ]);

        if ($isBarbeiro) {
            $query->where('barbeiro_id', $usuario->id);
        }

        $this->aplicarFiltros($query, $dados);

        $agendamentos = $query
            ->orderBy(
                'inicio',
                $dados['ordenar_horario'] ?? 'asc'
            )
            ->orderBy('id')
            ->paginate(
                (int) ($dados['per_page'] ?? 15),
                ['*'],
                'page',
                (int) ($dados['page'] ?? 1)
            )
            ->appends($dados);

        $clientes = $isBarbeiro
            ? collect()
            : $this->listarClientes();

        $barbeiros = $isBarbeiro
            ? collect()
            : $this->listarBarbeiros();

        return view('web.agendamentos.index', [
            'agendamentos' => $agendamentos,
            'clientes' => $clientes,
            'barbeiros' => $barbeiros,
            'filtros' => $dados,
            'isBarbeiro' => $isBarbeiro,
        ]);
    }

    /**
     * Exibe o formulário de novo atendimento.
     */
    public function create(): View
    {
        $catalogo = ItemCatalogo::query()
            ->where('status', ItemCatalogo::STATUS_ATIVO)
            ->where(function (Builder $query): void {
                $query->where(
                    'tipo',
                    ItemCatalogo::TIPO_SERVICO
                )->orWhere(function (Builder $query): void {
                    $query->where(
                        'tipo',
                        ItemCatalogo::TIPO_PRODUTO
                    )->where('estoque', '>', 0);
                });
            })
            ->orderBy('tipo')
            ->orderBy('nome')
            ->orderBy('id')
            ->get();

        return view('web.agendamentos.create', [
            'clientes' => $this->listarClientes(),
            'barbeiros' => $this->listarBarbeiros(),
            'catalogo' => $catalogo,
        ]);
    }

    /**
     * Cadastra utilizando as regras do serviço existente.
     */
    public function store(
        StoreAgendamentoRequest $request
    ): RedirectResponse {
        $dados = $request->safe()->except([
            'inicio_local',
        ]);

        $agendamento = $this->service->criar($dados);

        return redirect()
            ->route('web.agendamentos.show', $agendamento)
            ->with(
                'success',
                'Agendamento cadastrado com sucesso.'
            );
    }

    /**
     * Consulta os detalhes de um atendimento autorizado.
     */
    public function show(
        Request $request,
        Agendamento $agendamento
    ): View {
        $this->autorizarConsulta($request, $agendamento);

        $agendamento->load([
            'cliente:id,nome',
            'barbeiro:id,name',
            'itens',
        ]);

        return view('web.agendamentos.show', [
            'agendamento' => $agendamento,
        ]);
    }

    /**
     * Altera o status utilizando o serviço existente.
     */
    public function update(
        UpdateStatusAgendamentoRequest $request,
        Agendamento $agendamento
    ): RedirectResponse {
        $resultado = $this->service->alterarStatus(
            (int) $agendamento->id,
            $request->validated('status')
        );

        return redirect()
            ->route('web.agendamentos.show', $resultado)
            ->with('success', 'Status atualizado com sucesso.');
    }

    /**
     * Cancela o atendimento sem excluir seu histórico.
     */
    public function destroy(
        Agendamento $agendamento
    ): RedirectResponse {
        $resultado = $this->service->alterarStatus(
            (int) $agendamento->id,
            Agendamento::STATUS_CANCELADO
        );

        return redirect()
            ->route('web.agendamentos.show', $resultado)
            ->with(
                'success',
                'Agendamento cancelado com sucesso.'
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
            $usuario->role,
            ['admin', 'recepcionista'],
            true
        )) {
            return;
        }

        abort_unless(
            $usuario->role === 'barbeiro'
                && (int) $usuario->id
                    === (int) $agendamento->barbeiro_id,
            404,
            'Recurso não encontrado.'
        );
    }

    /**
     * Lista clientes para seleção nos formulários.
     */
    private function listarClientes()
    {
        return Cliente::query()
            ->orderBy('nome')
            ->orderBy('id')
            ->get(['id', 'nome']);
    }

    /**
     * Lista profissionais com perfil de barbeiro.
     */
    private function listarBarbeiros()
    {
        return User::query()
            ->where('role', 'barbeiro')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    /**
     * Aplica os filtros disponíveis na agenda.
     */
    private function aplicarFiltros(
        Builder $query,
        array $dados
    ): void {
        foreach ([
            'cliente_id',
            'barbeiro_id',
            'status',
        ] as $campo) {
            if (isset($dados[$campo])) {
                $query->where($campo, $dados[$campo]);
            }
        }

        $this->aplicarFiltroPeriodo($query, $dados);
    }

    /**
     * Converte o período brasileiro para UTC.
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
}