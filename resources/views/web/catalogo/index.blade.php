@extends('layouts.app')

@section('titulo', 'Catálogo')

@section('conteudo')

    <section class="space-y-gutter-xl">

        {{-- Cabeçalho --}}
        <div class="flex flex-wrap items-end
                    justify-between gap-4">

            <div class="space-y-2">

                <span class="text-label-sm text-primary
                             uppercase tracking-widest">

                    Produtos e serviços

                </span>

                <h1 class="text-headline-lg-mobile
                           md:text-headline-lg">

                    Catálogo

                </h1>

                <p class="text-body-md text-on-surface-variant">

                    Consulte os produtos, serviços, preços
                    e disponibilidades da Navalha Clássica.

                </p>

            </div>

            @if (
                auth()->user()->role === 'admin'
                && \Illuminate\Support\Facades\Route::has('web.catalogo.create')
            )

                <a href="{{ route('web.catalogo.create') }}"
                   class="btn-primary">

                    + Novo item

                </a>

            @endif

        </div>

        {{-- Filtros --}}
        <section class="card space-y-5">

            <h2 class="text-headline-md">
                Filtrar catálogo
            </h2>

            <form method="GET"
                  action="{{ route('web.catalogo.index') }}"
                  class="space-y-5">

                <div class="grid grid-cols-1 sm:grid-cols-2
                            lg:grid-cols-3 gap-4">

                    {{-- Busca --}}
                    <div>

                        <label for="busca" class="form-label">
                            Nome do item
                        </label>

                        <input
                            type="search"
                            id="busca"
                            name="busca"
                            value="{{ $filtros['busca'] ?? '' }}"
                            maxlength="100"
                            placeholder="Pesquisar..."
                            class="form-input"
                        >

                        <x-input-error name="busca" />

                    </div>

                    {{-- Tipo --}}
                    <div>

                        <label for="tipo" class="form-label">
                            Tipo
                        </label>

                        <select id="tipo"
                                name="tipo"
                                class="form-input">

                            <option value="">
                                Todos os tipos
                            </option>

                            <option value="produto"
                                @selected(($filtros['tipo'] ?? '') === 'produto')>

                                Produtos

                            </option>

                            <option value="servico"
                                @selected(($filtros['tipo'] ?? '') === 'servico')>

                                Serviços

                            </option>

                        </select>

                        <x-input-error name="tipo" />

                    </div>

                    {{-- Categoria --}}
                    <div>

                        <label for="categoria" class="form-label">
                            Categoria
                        </label>

                        <select id="categoria"
                                name="categoria"
                                class="form-input">

                            <option value="">
                                Todas as categorias
                            </option>

                            @foreach ($categorias as $categoria)

                                <option value="{{ $categoria }}"
                                    @selected(($filtros['categoria'] ?? '') === $categoria)>

                                    {{ $categoria }}

                                </option>

                            @endforeach

                        </select>

                        <x-input-error name="categoria" />

                    </div>

                    {{-- Status --}}
                    <div>

                        <label for="status" class="form-label">
                            Status
                        </label>

                        <select id="status"
                                name="status"
                                class="form-input">

                            <option value="">Todos</option>

                            <option value="ativo"
                                @selected(($filtros['status'] ?? '') === 'ativo')>

                                Ativos

                            </option>

                            <option value="inativo"
                                @selected(($filtros['status'] ?? '') === 'inativo')>

                                Inativos

                            </option>

                        </select>

                        <x-input-error name="status" />

                    </div>

                    {{-- Ordenação --}}
                    <div>

                        <label for="ordenar_preco"
                               class="form-label">

                            Ordenação

                        </label>

                        <select id="ordenar_preco"
                                name="ordenar_preco"
                                class="form-input">

                            <option value="">
                                Ordem alfabética
                            </option>

                            <option value="asc"
                                @selected(($filtros['ordenar_preco'] ?? '') === 'asc')>

                                Menor preço

                            </option>

                            <option value="desc"
                                @selected(($filtros['ordenar_preco'] ?? '') === 'desc')>

                                Maior preço

                            </option>

                        </select>

                        <x-input-error name="ordenar_preco" />

                    </div>

                </div>

                <div class="flex flex-wrap gap-3">

                    <button type="submit"
                            class="btn-primary">

                        Aplicar filtros

                    </button>

                    <a href="{{ route('web.catalogo.index') }}"
                       class="btn-secondary">

                        Limpar filtros

                    </a>

                </div>

            </form>

        </section>

        {{-- Resultados --}}
        <section class="space-y-5">

            <div class="flex flex-wrap items-center
                        justify-between gap-3">

                <h2 class="text-headline-md">
                    Produtos e serviços
                </h2>

                <span class="text-label-sm text-on-surface-variant">

                    {{ $itens->total() }} item(ns) encontrado(s)

                </span>

            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2
                        lg:grid-cols-3 gap-gutter-lg">

                @forelse ($itens as $item)

                    <x-card-catalogo :item="$item" />

                @empty

                    <div class="card col-span-full
                                py-10 text-center">

                        <p class="text-on-surface-variant">

                            Nenhum produto ou serviço encontrado.

                        </p>

                        <a href="{{ route('web.catalogo.index') }}"
                           class="mt-4 inline-block
                                  text-primary hover:underline">

                            Limpar filtros

                        </a>

                    </div>

                @endforelse

            </div>

            @if ($itens->hasPages())

                <div class="card">

                    {{ $itens->links() }}

                </div>

            @endif

        </section>

    </section>

@endsection