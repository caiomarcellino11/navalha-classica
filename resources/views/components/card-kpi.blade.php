@props([
    'titulo',
    'valor',
    'descricao' => null,
    'compacto' => false,
])

<article {{ $attributes->class([
    'card min-w-0',
    'space-y-3' => !$compacto,
    'space-y-1 p-3!' => $compacto,
]) }}>

    <p class="text-label-sm uppercase break-words
              text-on-surface-variant">

        {{ $titulo }}

    </p>

    <p @class([
        'font-mono font-semibold text-primary break-words',
        'text-3xl' => !$compacto,
        'text-2xl' => $compacto,
    ])>

        {{ $valor }}

    </p>

    @if ($descricao)

        <p class="text-label-sm break-words
                  text-on-surface-variant">

            {{ $descricao }}

        </p>

    @endif

</article>