<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ItemCatalogo;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Exibe os indicadores e próximos atendimentos.
     */
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $isBarbeiro = $usuario->role === 'barbeiro';

        $agenda = Agendamento::query();

        // O barbeiro consulta somente seus próprios atendimentos.
        if ($isBarbeiro) {
            $agenda->where('barbeiro_id', $usuario->id);
        }

        $agora = CarbonImmutable::now('America/Sao_Paulo');

        $inicioDia = $agora->startOfDay()->utc();
        $fimDia = $agora->addDay()->startOfDay()->utc();

        $statusHoje = (clone $agenda)
            ->where('inicio', '>=', $inicioDia)
            ->where('inicio', '<', $fimDia)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $catalogo = ItemCatalogo::query()
            ->where('status', ItemCatalogo::STATUS_ATIVO);

        $proximosAgendamentos = (clone $agenda)
            ->with([
                'cliente:id,nome',
                'barbeiro:id,name',
            ])
            ->where('inicio', '>=', $agora->utc())
            ->whereIn('status', [
                Agendamento::STATUS_PENDENTE,
                Agendamento::STATUS_CONFIRMADO,
            ])
            ->orderBy('inicio')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return view('web.painel', [
            'totalClientes' => $isBarbeiro
                ? null
                : Cliente::count(),

            'totalProdutos' => (clone $catalogo)
                ->where('tipo', ItemCatalogo::TIPO_PRODUTO)
                ->count(),

            'totalServicos' => (clone $catalogo)
                ->where('tipo', ItemCatalogo::TIPO_SERVICO)
                ->count(),

            'agendamentosHoje' => (int) $statusHoje->sum(),

            'pendentesHoje' => (int) $statusHoje
                ->get(Agendamento::STATUS_PENDENTE, 0),

            'confirmadosHoje' => (int) $statusHoje
                ->get(Agendamento::STATUS_CONFIRMADO, 0),

            'concluidosHoje' => (int) $statusHoje
                ->get(Agendamento::STATUS_CONCLUIDO, 0),

            'canceladosHoje' => (int) $statusHoje
                ->get(Agendamento::STATUS_CANCELADO, 0),

            'proximosAgendamentos' => $proximosAgendamentos,

            'dataAtual' => $agora->format('d/m/Y'),
        ]);
    }
}
