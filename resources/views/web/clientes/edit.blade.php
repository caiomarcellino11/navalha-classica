@extends('layouts.app')

@section('titulo', 'Editar cliente')

@section('conteudo')

    <section class="space-y-gutter-xl">

        <div class="space-y-3">

            <a href="{{ route('web.clientes.show', $cliente) }}"
               class="text-body-md text-primary hover:underline">
                &larr; Voltar para detalhes
            </a>

            <h1 class="text-headline-lg-mobile md:text-headline-lg">
                Editar cliente
            </h1>

            <p class="text-body-md text-on-surface-variant">
                Atualize as informações de {{ $cliente->nome }}.
            </p>

        </div>

        <section class="card space-y-6">

            <h2 class="text-headline-md">
                Dados pessoais
            </h2>

            <form method="POST"
                  action="{{ route('web.clientes.update', $cliente) }}"
                  class="space-y-6">

                @csrf
                @method('PUT')

                @include('web.clientes.form')

                <div class="flex flex-wrap justify-end
                            gap-3 border-t border-outline-variant pt-6">

                    <a href="{{ route('web.clientes.show', $cliente) }}"
                       class="btn-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn-primary">
                        Salvar alterações
                    </button>

                </div>

            </form>

        </section>

    </section>

@endsection