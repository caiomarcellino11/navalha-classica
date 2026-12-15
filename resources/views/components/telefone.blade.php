@props(['numero'])

@php
    $telefone = (string) $numero;

    $formatado = match (true) {
        preg_match('/^\d{11}$/D', $telefone) === 1 =>
            preg_replace(
                '/^(\d{2})(\d{5})(\d{4})$/',
                '($1) $2-$3',
                $telefone
            ),

        preg_match('/^\d{10}$/D', $telefone) === 1 =>
            preg_replace(
                '/^(\d{2})(\d{4})(\d{4})$/',
                '($1) $2-$3',
                $telefone
            ),

        default => $telefone,
    };
@endphp

<span {{ $attributes->merge([
    'class' => 'whitespace-nowrap font-mono',
]) }}>
    {{ $formatado }}
</span>