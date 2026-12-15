@extends('layouts.app')

@section('titulo', 'Detalhes do agendamento')

@section('conteudo')

    @php
        $podeGerenciar = in_array(
            auth()->user()->role,
            ['admin', 'recepcionista'],
            true
        );
    @endphp

    <section class="space-y-gutter-xl">

        {{-- Cabeçalho --}}
        <div class="flex flex-wrap items-end
                    justify-between gap-4">

            <div class="space-y-3">

                <a href="{{ route('web.agendamentos.index') }}"
                   class="text-body-md text-primary hover:underline">
                    &larr; Voltar para agenda
                </a>

                <h1 class="text-headline-lg-mobile md:text-headline-lg">

                    Agendamento #{{ $agendamento->id }}

                </h1>

                <p class="text-body-md text-on-surface-variant">

                    Informações do atendimento e histórico
                    dos itens selecionados.

                </p>

            </div>

            <x-badge-status :status="$agendamento->status" />

        </div>

        {{-- Indicadores --}}
        <div class="grid grid-cols-1 sm:grid-cols-2
                    lg:grid-cols-3 gap-4">

            <x-card-kpi
                titulo="Valor total"
                :valor="'R$ ' . number_format((float) $agendamento->valor_total, 2, ',', '.')"
            />

            <x-card-kpi
                titulo="Duração"
                :valor="$agendamento->duracaoTotal() . ' min'"
            />

            <x-card-kpi
                titulo="Itens selecionados"
                :valor="$agendamento->itens->count()"
            />

        </div>

        {{-- Informações principais --}}
        <section class="card space-y-6">

            <h2 class="text-headline-md">
                Informações do atendimento
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2
                       gap-gutter-lg">

                <div>

                    <dt class="text-label-sm text-on-surface-variant">
                        Cliente
                    </dt>

                    <dd class="mt-2 font-semibold">
                        {{ $agendamento->cliente->nome }}
                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm text-on-surface-variant">
                        Barbeiro
                    </dt>

                    <dd class="mt-2 font-semibold">
                        {{ $agendamento->barbeiro->name }}
                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm text-on-surface-variant">
                        Início
                    </dt>

                    <dd class="mt-2 font-mono">

                        {{ $agendamento->inicio
                            ->setTimezone('America/Sao_Paulo')
                            ->format('d/m/Y H:i') }}

                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm text-on-surface-variant">
                        Término
                    </dt>

                    <dd class="mt-2 font-mono">

                        {{ $agendamento->fim
                            ->setTimezone('America/Sao_Paulo')
                            ->format('d/m/Y H:i') }}

                    </dd>

                </div>

            </dl>

            <div class="border-t border-outline-variant pt-4">

                <h3 class="text-title-md">
                    Observações
                </h3>

                <p class="mt-3 whitespace-pre-wrap break-words
                          text-body-md text-on-surface-variant">{{ $agendamento->observacoes ?: 'Nenhuma observação registrada.' }}</p>

            </div>

        </section>

        {{-- Histórico de produtos e serviços --}}
        <section class="space-y-4">

            <h2 class="text-headline-md">
                Produtos e serviços
            </h2>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Tipo</th>
                            <th>Quantidade</th>
                            <th>Preço unitário</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($agendamento->itens as $item)

                            <tr>

                                <td class="font-semibold">
                                    {{ $item->nome_item }}
                                </td>

                                <td>
                                    {{ $item->tipo_item === 'produto'
                                        ? 'Produto'
                                        : 'Serviço' }}
                                </td>

                                <td class="font-mono">
                                    {{ $item->quantidade }}
                                </td>

                                <td class="font-mono whitespace-nowrap">

                                    R$ {{ number_format(
                                        (float) $item->preco_unitario,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                                <td class="font-mono whitespace-nowrap
                                           text-primary">

                                    R$ {{ number_format(
                                        (float) $item->subtotal,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <p class="text-label-sm text-on-surface-variant">
                Os preços apresentados correspondem ao momento
                em que o agendamento foi registrado.
            </p>

        </section>

        {{-- Gerenciamento administrativo --}}
        @if ($podeGerenciar)

            <section class="card space-y-5">

                <h2 class="text-headline-md">
                    Gerenciar atendimento
                </h2>

                <x-input-error name="status" />

                @if ($agendamento->isFinalizado())

                    <p class="text-body-md text-on-surface-variant">

                        Este atendimento está finalizado e
                        não permite novas alterações de status.

                    </p>

                @else

                    <div class="flex flex-wrap gap-3">

                        @if ($agendamento->isPendente())

                            <form method="POST"
                                  action="{{ route('web.agendamentos.status', $agendamento) }}">

                                @csrf
                                @method('PATCH')

                                <input type="hidden"
                                       name="status"
                                       value="confirmado">

                                <button type="submit"
                                        class="btn-primary">

                                    Confirmar atendimento

                                </button>

                            </form>

                        @endif

                        @if ($agendamento->isConfirmado())

                            <form method="POST"
                                  action="{{ route('web.agendamentos.status', $agendamento) }}">

                                @csrf
                                @method('PATCH')

                                <input type="hidden"
                                       name="status"
                                       value="concluido">

                                <button
                                    type="submit"
                                    class="btn-primary disabled:opacity-50
                                           disabled:cursor-not-allowed"
                                    @disabled($agendamento->fim->isFuture())
                                >

                                    Concluir atendimento

                                </button>

                            </form>

                        @endif

                    </div>

                    @if (
                        $agendamento->isConfirmado()
                        && $agendamento->fim->isFuture()
                    )

                        <p class="text-label-sm text-on-surface-variant">
                            A conclusão será permitida após
                            o horário de término.
                        </p>

                    @endif

                    <details class="border-t border-outline-variant pt-5">

                        <summary class="cursor-pointer
                                        font-semibold text-error">

                            Cancelar agendamento

                        </summary>

                        <form method="POST"
                              action="{{ route('web.agendamentos.destroy', $agendamento) }}"
                              class="mt-4 space-y-4">

                            @csrf
                            @method('DELETE')

                            <p class="text-body-md">

                                Confirma o cancelamento?
                                O histórico será preservado e
                                os produtos reservados serão
                                devolvidos ao estoque.

                            </p>

                            <button type="submit" class="btn-danger">

                                Confirmar cancelamento

                            </button>

                        </form>

                    </details>

                @endif

            </section>

        @endif

    </section>

@endsection