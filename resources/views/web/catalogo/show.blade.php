@extends('layouts.app')

@section('titulo', 'Detalhes do item')

@section('conteudo')

    <section class="space-y-gutter-xl">

        {{-- Cabeçalho --}}
        <div class="flex flex-wrap items-end
                    justify-between gap-4">

            <div class="space-y-3">

                <a href="{{ route('web.catalogo.index') }}"
                   class="text-body-md text-primary hover:underline">

                    &larr; Voltar para catálogo

                </a>

                <h1 class="text-headline-lg-mobile md:text-headline-lg">

                    {{ $item->nome }}

                </h1>

                <p class="font-mono text-body-md text-primary">

                    Item #{{ $item->id }}

                </p>

            </div>

            @if (auth()->user()->role === 'admin')

                <a href="{{ route('web.catalogo.edit', $item) }}"
                   class="btn-primary">

                    Editar item

                </a>

            @endif

        </div>

        {{-- Indicadores --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">

            <x-card-kpi
                titulo="Preço"
                :valor="'R$ ' . number_format((float) $item->preco, 2, ',', '.')"
            />

            @if ($item->isProduto())

                <x-card-kpi
                    titulo="Estoque"
                    :valor="$item->estoque"
                    descricao="Unidades disponíveis"
                />

            @else

                <x-card-kpi
                    titulo="Duração"
                    :valor="$item->duracao_minutos . ' min'"
                    descricao="Tempo estimado de atendimento"
                />

            @endif

            <x-card-kpi
                titulo="Status"
                :valor="$item->isAtivo() ? 'Ativo' : 'Inativo'"
            />

        </div>

        {{-- Informações --}}
        <section class="card space-y-6">

            <h2 class="text-headline-md">
                Informações do catálogo
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-lg">

                <div>

                    <dt class="text-label-sm uppercase
                               text-on-surface-variant">
                        Nome
                    </dt>

                    <dd class="mt-2 font-semibold">
                        {{ $item->nome }}
                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm uppercase
                               text-on-surface-variant">
                        Tipo
                    </dt>

                    <dd class="mt-2">
                        {{ $item->isProduto() ? 'Produto' : 'Serviço' }}
                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm uppercase
                               text-on-surface-variant">
                        Categoria
                    </dt>

                    <dd class="mt-2">
                        {{ $item->categoria }}
                    </dd>

                </div>

                <div>

                    <dt class="text-label-sm uppercase
                               text-on-surface-variant">
                        Disponibilidade
                    </dt>

                    <dd @class([
                        'mt-2 font-semibold',
                        'text-success' => $item->isDisponivel(),
                        'text-error' => !$item->isDisponivel(),
                    ])>

                        {{ $item->isDisponivel()
                            ? 'Disponível'
                            : 'Indisponível' }}

                    </dd>

                </div>

            </dl>

            <div class="border-t border-outline-variant pt-5">

                <h3 class="text-title-md">
                    Descrição
                </h3>

                <p class="mt-3 whitespace-pre-wrap break-words
                          text-body-md text-on-surface-variant">{{ $item->descricao }}</p>

            </div>

        </section>

        {{-- Operações administrativas --}}
        @if (auth()->user()->role === 'admin')

            <section class="card border-error/30 space-y-4">

                <h2 class="text-headline-md text-error">
                    Excluir item
                </h2>

                @if ($item->agendamento_itens_count > 0)

                    <p class="text-body-md text-on-surface-variant">

                        Este item possui histórico de utilização
                        em agendamentos e não pode ser excluído.

                        Caso necessário, altere seu status
                        para inativo.

                    </p>

                    <a href="{{ route('web.catalogo.edit', $item) }}"
                       class="btn-secondary">

                        Gerenciar status

                    </a>

                @else

                    <p class="text-body-md text-on-surface-variant">

                        A exclusão é permanente e não poderá
                        ser desfeita.

                    </p>

                    <details>

                        <summary class="cursor-pointer
                                        text-error font-semibold">

                            Solicitar exclusão

                        </summary>

                        <form method="POST"
                              action="{{ route('web.catalogo.destroy', $item) }}"
                              class="mt-4 space-y-4">

                            @csrf
                            @method('DELETE')

                            <p class="text-body-md">
                                Confirma a exclusão deste item?
                            </p>

                            <button type="submit" class="btn-danger">

                                Confirmar exclusão

                            </button>

                        </form>

                    </details>

                @endif

            </section>

        @endif

    </section>

@endsection