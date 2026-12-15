@extends('layouts.app')

@section('titulo', 'Novo cliente')

@section('conteudo')

    <section class="space-y-gutter-xl">

        <div class="space-y-3">

            <a href="{{ route('web.clientes.index') }}"
               class="text-body-md text-primary hover:underline">
                &larr; Voltar para clientes
            </a>

            <h1 class="text-headline-lg-mobile md:text-headline-lg">
                Novo cliente
            </h1>

            <p class="text-body-md text-on-surface-variant">
                Cadastre as informações e preferências do cliente.
            </p>

        </div>

        <section class="card space-y-6">

            <h2 class="text-headline-md">
                Dados pessoais
            </h2>

            <form method="POST"
                  action="{{ route('web.clientes.store') }}"
                  class="space-y-6">

                @csrf

                @include('web.clientes.form')

                <div class="flex flex-wrap justify-end
                            gap-3 border-t border-outline-variant pt-6">

                    <a href="{{ route('web.clientes.index') }}"
                       class="btn-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn-primary">
                        Cadastrar cliente
                    </button>

                </div>

            </form>

        </section>

    </section>

@endsection