@props(['item'])

<article class="card flex h-full flex-col gap-4">

    {{-- Tipo e status --}}
    <div class="flex flex-wrap items-center
                justify-between gap-2">

        <span @class([
            'rounded-full px-3 py-1 text-label-sm font-semibold',
            'bg-primary/10 text-primary' => $item->isProduto(),
            'bg-info/10 text-info' => $item->isServico(),
        ])>

            {{ $item->isProduto() ? 'Produto' : 'Serviço' }}

        </span>

        <span @class([
            'rounded-full px-3 py-1 text-label-sm font-semibold',
            'bg-success/10 text-success' => $item->isAtivo(),
            'bg-error/10 text-error' => !$item->isAtivo(),
        ])>

            {{ $item->isAtivo() ? 'Ativo' : 'Inativo' }}

        </span>

    </div>

    {{-- Identificação --}}
    <div class="space-y-2">

        <p class="text-label-sm uppercase
                  tracking-wide text-on-surface-variant">

            {{ $item->categoria }}

        </p>

        <h2 class="text-headline-md break-words">
            {{ $item->nome }}
        </h2>

        <p class="text-body-md text-on-surface-variant
                  line-clamp-3 break-words">

            {{ $item->descricao }}

        </p>

    </div>

    {{-- Preço --}}
    <p class="font-mono text-2xl text-primary">

        R$ {{ number_format(
            (float) $item->preco,
            2,
            ',',
            '.'
        ) }}

    </p>

    {{-- Estoque ou duração --}}
    <div class="rounded-md border border-outline-variant
                bg-surface-container-low p-3">

        @if ($item->isProduto())

            <p class="text-label-sm text-on-surface-variant">
                Estoque disponível
            </p>

            <p class="mt-1 font-mono text-lg">
                {{ $item->estoque }} unidades
            </p>

        @else

            <p class="text-label-sm text-on-surface-variant">
                Duração estimada
            </p>

            <p class="mt-1 font-mono text-lg">
                {{ $item->duracao_minutos }} minutos
            </p>

        @endif

    </div>

    {{-- Disponibilidade --}}
    <p @class([
        'text-label-sm font-semibold',
        'text-success' => $item->isDisponivel(),
        'text-error' => !$item->isDisponivel(),
    ])>

        {{ $item->isDisponivel()
            ? 'Disponível para atendimento'
            : 'Indisponível' }}

    </p>

    {{-- Ações --}}
    <div class="mt-auto flex flex-wrap gap-2
                border-t border-outline-variant pt-4">

        @if (\Illuminate\Support\Facades\Route::has('web.catalogo.show'))

            <a href="{{ route('web.catalogo.show', $item) }}"
               class="btn-secondary flex-1">

                Detalhes

            </a>

        @endif

        @if (
            auth()->user()->role === 'admin'
            && \Illuminate\Support\Facades\Route::has('web.catalogo.edit')
        )

            <a href="{{ route('web.catalogo.edit', $item) }}"
               class="btn-primary flex-1">

                Editar

            </a>

        @endif

    </div>

</article>