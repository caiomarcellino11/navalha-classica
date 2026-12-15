@extends('layouts.app')

@section('titulo', 'Clientes')

@section('conteudo')

<section class="min-w-0 space-y-gutter-xl">

    {{-- Cabeçalho --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">

        <div class="min-w-0 space-y-2">

            <span class="text-label-sm uppercase tracking-widest text-primary">
                Gestão de clientes
            </span>

            <h1 class="text-headline-lg-mobile md:text-headline-lg">
                Clientes
            </h1>

            <p class="text-body-md text-on-surface-variant">
                Gerencie os clientes e suas preferências de atendimento.
            </p>

        </div>

        @if (\Illuminate\Support\Facades\Route::has('web.clientes.create'))

            <a href="{{ route('web.clientes.create') }}"
               class="btn-primary w-full sm:w-auto shrink-0">
                + Novo cliente
            </a>

        @endif

    </div>

    {{-- Indicador --}}
    <x-card-kpi
        titulo="Clientes encontrados"
        :valor="$clientes->total()"
        descricao="Registros correspondentes à busca"
        class="w-full sm:max-w-sm"
    />

    {{-- Busca responsiva --}}
    <section class="card min-w-0 space-y-4">

        <h2 class="text-headline-md">
            Buscar clientes
        </h2>

        <form method="GET"
              action="{{ route('web.clientes.index') }}"
              class="flex flex-col sm:flex-row sm:items-end gap-3">

            <div class="min-w-0 flex-1">

                <label for="busca" class="form-label">
                    Nome ou identificador
                </label>

                <input
                    type="search"
                    id="busca"
                    name="busca"
                    value="{{ $busca }}"
                    maxlength="100"
                    placeholder="Pesquisar cliente..."
                    class="form-input"
                >

                <x-input-error name="busca" />

            </div>

            <div class="grid grid-cols-2 sm:flex gap-3">

                <button type="submit" class="btn-primary">
                    Buscar
                </button>

                <a href="{{ route('web.clientes.index') }}"
                   class="btn-secondary">
                    Limpar
                </a>

            </div>

        </form>

    </section>

    {{-- Listagem de clientes --}}
    <section class="min-w-0 space-y-4">

        <div class="flex flex-wrap items-center justify-between gap-3">

            <h2 id="titulo-listagem" class="text-headline-md">
                Clientes cadastrados
            </h2>

            <span class="text-label-sm text-on-surface-variant">
                {{ $clientes->total() }} registro(s)
            </span>

        </div>

        {{-- Orientação para telas menores --}}
        <p id="orientacao-tabela"
           class="lg:hidden text-label-sm text-on-surface-variant">

            Deslize a tabela horizontalmente para
            visualizar todas as informações.

        </p>

        <div class="table-wrapper w-full min-w-0"
             role="region"
             aria-labelledby="titulo-listagem"
             aria-describedby="orientacao-tabela"
             tabindex="0">

            <table class="data-table min-w-[760px]">

                <thead>

                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Telefone / WhatsApp</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Ações</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($clientes as $cliente)

                        <tr>

                            {{-- Identificador --}}
                            <td class="font-mono text-primary whitespace-nowrap">
                                #{{ $cliente->id }}
                            </td>

                            {{-- Nome --}}
                            <td class="min-w-[180px] font-semibold break-words">
                                {{ $cliente->nome }}
                            </td>

                            {{-- Telefone formatado --}}
                            <td>
                                <x-telefone :numero="$cliente->telefone" />
                            </td>

                            {{-- E-mail --}}
                            <td class="min-w-[200px] break-all">
                                {{ $cliente->email }}
                            </td>

                            {{-- Ações --}}
                            <td>

                                <div class="flex flex-wrap gap-2">

                                    @if (\Illuminate\Support\Facades\Route::has('web.clientes.show'))

                                        <a href="{{ route('web.clientes.show', $cliente) }}"
                                           class="btn-secondary">
                                            Detalhes
                                        </a>

                                    @endif

                                    @if (\Illuminate\Support\Facades\Route::has('web.clientes.edit'))

                                        <a href="{{ route('web.clientes.edit', $cliente) }}"
                                           class="btn-secondary">
                                            Editar
                                        </a>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="py-10 text-center text-on-surface-variant">

                                Nenhum cliente encontrado.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Paginação --}}
        @if ($clientes->hasPages())

            <div class="card min-w-0">

                {{ $clientes->links() }}

            </div>

        @endif

    </section>

</section>

@endsection