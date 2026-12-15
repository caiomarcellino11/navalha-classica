@extends('layouts.app')

@section('titulo', 'Agendamentos')

@section('conteudo')

    <section class="space-y-gutter-xl">

        {{-- Cabeçalho --}}
        <div class="flex flex-wrap items-end
                    justify-between gap-4">

            <div class="space-y-2">

                <span class="text-label-sm text-primary
                             uppercase tracking-widest">

                    Gestão de atendimentos

                </span>

                <h1 class="text-headline-lg-mobile
                           md:text-headline-lg">

                    Agenda

                </h1>

                <p class="text-body-md text-on-surface-variant">

                    @if ($isBarbeiro)

                        Consulte seus horários e atendimentos.

                    @else

                        Organize os horários e acompanhe
                        os atendimentos da barbearia.

                    @endif

                </p>

            </div>

            @if (
                !$isBarbeiro
                && \Illuminate\Support\Facades\Route::has('web.agendamentos.create')
            )

                <a href="{{ route('web.agendamentos.create') }}"
                   class="btn-primary">

                    + Novo agendamento

                </a>

            @endif

        </div>

        {{-- Filtros --}}
        <section class="card space-y-5">

            <h2 class="text-headline-md">
                Filtrar atendimentos
            </h2>

            <form method="GET"
                  action="{{ route('web.agendamentos.index') }}"
                  class="space-y-5">

                <div class="grid grid-cols-1 sm:grid-cols-2
                            lg:grid-cols-3 gap-4">

                    @if (!$isBarbeiro)

                        {{-- Cliente --}}
                        <div>

                            <label for="cliente_id"
                                   class="form-label">

                                Cliente

                            </label>

                            <select id="cliente_id"
                                    name="cliente_id"
                                    class="form-input">

                                <option value="">
                                    Todos os clientes
                                </option>

                                @foreach ($clientes as $cliente)

                                    <option value="{{ $cliente->id }}"
                                        @selected((string) ($filtros['cliente_id'] ?? '') === (string) $cliente->id)>

                                        {{ $cliente->nome }}

                                    </option>

                                @endforeach

                            </select>

                            <x-input-error name="cliente_id" />

                        </div>

                        {{-- Barbeiro --}}
                        <div>

                            <label for="barbeiro_id"
                                   class="form-label">

                                Barbeiro

                            </label>

                            <select id="barbeiro_id"
                                    name="barbeiro_id"
                                    class="form-input">

                                <option value="">
                                    Todos os barbeiros
                                </option>

                                @foreach ($barbeiros as $barbeiro)

                                    <option value="{{ $barbeiro->id }}"
                                        @selected((string) ($filtros['barbeiro_id'] ?? '') === (string) $barbeiro->id)>

                                        {{ $barbeiro->name }}

                                    </option>

                                @endforeach

                            </select>

                            <x-input-error name="barbeiro_id" />

                        </div>

                    @endif

                    {{-- Status --}}
                    <div>

                        <label for="status" class="form-label">
                            Status
                        </label>

                        <select id="status"
                                name="status"
                                class="form-input">

                            <option value="">Todos</option>

                            @foreach ([
                                'pendente' => 'Pendente',
                                'confirmado' => 'Confirmado',
                                'concluido' => 'Concluído',
                                'cancelado' => 'Cancelado',
                            ] as $valor => $rotulo)

                                <option value="{{ $valor }}"
                                    @selected(($filtros['status'] ?? '') === $valor)>

                                    {{ $rotulo }}

                                </option>

                            @endforeach

                        </select>

                        <x-input-error name="status" />

                    </div>

                    {{-- Data inicial --}}
                    <div>

                        <label for="data_inicio"
                               class="form-label">

                            Data inicial

                        </label>

                        <input
                            type="date"
                            id="data_inicio"
                            name="data_inicio"
                            value="{{ $filtros['data_inicio'] ?? '' }}"
                            class="form-input"
                        >

                        <x-input-error name="data_inicio" />

                    </div>

                    {{-- Data final --}}
                    <div>

                        <label for="data_fim"
                               class="form-label">

                            Data final

                        </label>

                        <input
                            type="date"
                            id="data_fim"
                            name="data_fim"
                            value="{{ $filtros['data_fim'] ?? '' }}"
                            class="form-input"
                        >

                        <x-input-error name="data_fim" />

                    </div>

                    {{-- Ordenação --}}
                    <div>

                        <label for="ordenar_horario"
                               class="form-label">

                            Ordenação

                        </label>

                        <select id="ordenar_horario"
                                name="ordenar_horario"
                                class="form-input">

                            <option value="asc"
                                @selected(($filtros['ordenar_horario'] ?? 'asc') === 'asc')>

                                Horário crescente

                            </option>

                            <option value="desc"
                                @selected(($filtros['ordenar_horario'] ?? '') === 'desc')>

                                Horário decrescente

                            </option>

                        </select>

                        <x-input-error name="ordenar_horario" />

                    </div>

                </div>

                <div class="flex flex-wrap gap-3">

                    <button type="submit" class="btn-primary">
                        Aplicar filtros
                    </button>

                    <a href="{{ route('web.agendamentos.index') }}"
                       class="btn-secondary">

                        Limpar filtros

                    </a>

                </div>

            </form>

        </section>

        {{-- Total de resultados --}}
        <x-card-kpi
            titulo="Agendamentos encontrados"
            :valor="$agendamentos->total()"
            descricao="Registros correspondentes aos filtros"
            class="max-w-sm"
        />

        {{-- Tabela de atendimentos --}}
        <section class="space-y-4">

            <div class="flex flex-wrap items-center
                        justify-between gap-3">

                <h2 class="text-headline-md">

                    Atendimentos

                </h2>

                <span class="text-label-sm text-on-surface-variant">

                    {{ $agendamentos->total() }} registro(s)

                </span>

            </div>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>

                        <tr>
                            <th>Horário</th>
                            <th>Cliente</th>
                            <th>Barbeiro</th>
                            <th>Itens</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($agendamentos as $agendamento)

                            <tr>

                                {{-- Data e horário --}}
                                <td class="whitespace-nowrap">

                                    <p class="font-mono text-primary">

                                        {{ $agendamento->inicio
                                            ->setTimezone('America/Sao_Paulo')
                                            ->format('d/m/Y') }}

                                    </p>

                                    <p class="mt-1 font-mono text-sm">

                                        {{ $agendamento->inicio
                                            ->setTimezone('America/Sao_Paulo')
                                            ->format('H:i') }}

                                        -

                                        {{ $agendamento->fim
                                            ->setTimezone('America/Sao_Paulo')
                                            ->format('H:i') }}

                                    </p>

                                </td>

                                {{-- Cliente --}}
                                <td class="font-semibold">

                                    {{ $agendamento->cliente->nome }}

                                </td>

                                {{-- Barbeiro --}}
                                <td>

                                    {{ $agendamento->barbeiro->name }}

                                </td>

                                {{-- Produtos e serviços --}}
                                <td>

                                    <ul class="space-y-1">

                                        @foreach ($agendamento->itens as $item)

                                            <li class="text-sm">

                                                {{ $item->quantidade }}x
                                                {{ $item->nome_item }}

                                            </li>

                                        @endforeach

                                    </ul>

                                </td>

                                {{-- Valor total --}}
                                <td class="font-mono whitespace-nowrap
                                           text-primary">

                                    R$ {{ number_format(
                                        (float) $agendamento->valor_total,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                                {{-- Status --}}
                                <td>

                                    <x-badge-status
                                        :status="$agendamento->status"
                                    />

                                </td>

                                {{-- Ações --}}
                                <td>

                                    @if (\Illuminate\Support\Facades\Route::has('web.agendamentos.show'))

                                        <a href="{{ route('web.agendamentos.show', $agendamento) }}"
                                           class="btn-secondary">

                                            Detalhes

                                        </a>

                                    @else

                                        <span class="text-label-sm text-outline">

                                            Em integração

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7"
                                    class="py-10 text-center
                                           text-on-surface-variant">

                                    Nenhum agendamento encontrado.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Paginação --}}
            @if ($agendamentos->hasPages())

                <div class="card">

                    {{ $agendamentos->links() }}

                </div>

            @endif

        </section>

    </section>

@endsection