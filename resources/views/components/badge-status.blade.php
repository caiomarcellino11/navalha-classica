@props(['status'])

@php
    $rotulo = match ($status) {
        'pendente' => 'Pendente',
        'confirmado' => 'Confirmado',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
        default => 'Desconhecido',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex rounded-full px-3 py-1',
    'text-label-sm font-semibold whitespace-nowrap',

    'bg-warning/10 text-warning' => $status === 'pendente',

    'bg-info/10 text-info' => $status === 'confirmado',

    'bg-success/10 text-success' => $status === 'concluido',

    'bg-error/10 text-error' => $status === 'cancelado',

    'bg-surface-container text-on-surface-variant' =>
        !in_array($status, [
            'pendente',
            'confirmado',
            'concluido',
            'cancelado',
        ], true),
]) }}>

    {{ $rotulo }}

</span>