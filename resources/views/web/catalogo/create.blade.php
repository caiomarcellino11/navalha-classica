@extends('layouts.app')

@section('titulo', 'Novo item')

@section('conteudo')

    <section class="space-y-gutter-xl">

        <div class="space-y-3">

            <a href="{{ route('web.catalogo.index') }}"
               class="text-body-md text-primary hover:underline">

                &larr; Voltar para catálogo

            </a>

            <h1 class="text-headline-lg-mobile md:text-headline-lg">
                Novo item
            </h1>

            <p class="text-body-md text-on-surface-variant">
                Cadastre um novo produto ou serviço.
            </p>

        </div>

        <section class="card space-y-6">

            <h2 class="text-headline-md">
                Informações do item
            </h2>

            <form method="POST"
                  action="{{ route('web.catalogo.store') }}"
                  class="space-y-6">

                @csrf

                @include('web.catalogo.form')

                <div class="flex flex-wrap justify-end gap-3
                            border-t border-outline-variant pt-6">

                    <a href="{{ route('web.catalogo.index') }}"
                       class="btn-secondary">

                        Cancelar

                    </a>

                    <button type="submit" class="btn-primary">

                        Cadastrar item

                    </button>

                </div>

            </form>

        </section>

    </section>

@endsection