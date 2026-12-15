@extends('layouts.app')

@section('titulo', 'Detalhes do cliente')

@section('conteudo')

<section class="min-w-0 space-y-gutter-xl">

    {{-- Cabeçalho --}}
    <div class="flex flex-col sm:flex-row
                sm:items-end sm:justify-between gap-4">

        <div class="min-w-0 space-y-3">

            <a href="{{ route('web.clientes.index') }}"
               class="text-body-md text-primary hover:underline">

                &larr; Voltar para clientes

            </a>

            <p class="text-label-sm uppercase
                      tracking-widest text-primary">

                Gestão de clientes

            </p>

            <h1 class="text-headline-lg-mobile
                       md:text-headline-lg break-words">

                {{ $cliente->nome }}

            </h1>

            <p class="text-body-md text-on-surface-variant">

                Cliente #{{ $cliente->id }}

            </p>

        </div>

        <a href="{{ route('web.clientes.edit', $cliente) }}"
           class="btn-primary w-full sm:w-auto shrink-0">

            Editar cliente

        </a>

    </div>

    {{-- Indicador de agendamentos --}}
    <x-card-kpi
        titulo="Agendamentos vinculados"
        :valor="$cliente->agendamentos_count"
        descricao="Total de atendimentos registrados"
        class="w-full sm:max-w-sm"
        :compacto="true"
    />

    {{-- Informações pessoais --}}
    <section class="card min-w-0 space-y-6">

        <h2 class="text-headline-md">

            Informações do cliente

        </h2>

        <dl class="grid grid-cols-1 sm:grid-cols-2
                   gap-gutter-lg">

            {{-- Nome --}}
            <div class="min-w-0">

                <dt class="text-label-sm text-on-surface-variant">

                    Nome completo

                </dt>

                <dd class="mt-2 font-semibold break-words">

                    {{ $cliente->nome }}

                </dd>

            </div>

            {{-- Telefone --}}
            <div class="min-w-0">

                <dt class="text-label-sm text-on-surface-variant">

                    Telefone / WhatsApp

                </dt>

                <dd class="mt-2 text-on-surface">

                    <x-telefone :numero="$cliente->telefone" />

                </dd>

            </div>

            {{-- E-mail --}}
            <div class="min-w-0">

                <dt class="text-label-sm text-on-surface-variant">

                    E-mail

                </dt>

                <dd class="mt-2 break-all">

                    {{ $cliente->email }}

                </dd>

            </div>

            {{-- Data de nascimento --}}
            <div class="min-w-0">

                <dt class="text-label-sm text-on-surface-variant">

                    Data de nascimento

                </dt>

                <dd class="mt-2 font-mono">

                    {{ \Carbon\Carbon::parse(
                        $cliente->data_nascimento
                    )->format('d/m/Y') }}

                </dd>

            </div>

        </dl>

        {{-- Observações --}}
        <div class="border-t border-outline-variant pt-5">

            <h3 class="text-title-md">

                Observações e preferências

            </h3>

            <p class="mt-3 whitespace-pre-wrap break-words
                      text-body-md text-on-surface-variant">{{ $cliente->observacoes ?: 'Nenhuma observação registrada.' }}</p>

        </div>

    </section>

    {{-- Exclusão exclusiva do administrador --}}
    @if (auth()->user()->role === 'admin')

        <section class="card min-w-0 border-error/30 space-y-5">

            <h2 class="text-headline-md text-error">

                Excluir cliente

            </h2>

            @if ($cliente->agendamentos_count > 0)

                <div class="rounded-md border border-warning/30
                            bg-warning/10 p-4 space-y-2">

                    <p class="font-semibold text-warning">

                        Exclusão indisponível

                    </p>

                    <p class="text-body-md text-on-surface">

                        Este cliente possui agendamentos vinculados
                        e não pode ser excluído.

                    </p>

                    <p class="text-label-sm text-on-surface-variant">

                        Essa proteção preserva o histórico
                        dos atendimentos da barbearia.

                    </p>

                </div>

            @else

                <p class="text-body-md text-on-surface-variant">

                    A exclusão deste cliente é permanente.
                    Esta operação não poderá ser desfeita.

                </p>

                <details class="space-y-4">

                    <summary class="cursor-pointer font-semibold
                                    text-error">

                        Solicitar exclusão

                    </summary>

                    <form method="POST"
                          action="{{ route('web.clientes.destroy', $cliente) }}"
                          class="rounded-md border border-error/30
                                 bg-error/10 p-4 space-y-4">

                        @csrf
                        @method('DELETE')

                        <p class="text-body-md">

                            Confirma a exclusão deste cliente?

                        </p>

                        <button type="submit"
                                class="btn-danger w-full sm:w-auto">

                            Confirmar exclusão

                        </button>

                    </form>

                </details>

            @endif

        </section>

    @endif

</section>

@endsection