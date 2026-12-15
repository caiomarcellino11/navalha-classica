@extends('layouts.publico')

@section('titulo', 'Barbearia & Estética Masculina')

@section('conteudo')

    {{-- Apresentação principal --}}
    <section class="relative overflow-hidden
                    border-b border-outline-variant
                    bg-linear-to-br from-surface
                    via-surface-container to-secondary">

        <div class="container-page py-20 md:py-28">

            <div class="grid grid-cols-1 md:grid-cols-2
                        items-center gap-12">

                <div class="space-y-6">

                    <p class="uppercase tracking-widest
                              text-label-sm text-primary">

                        Tradição, estilo e cuidado

                    </p>

                    <h1 class="font-display text-display-lg-mobile
                               md:text-display-lg">

                        Muito além
                        <span class="text-primary">
                            de um corte.
                        </span>

                    </h1>

                    <p class="max-w-lg text-body-lg
                              text-on-surface-variant">

                        Uma proposta de barbearia que reúne
                        tradição, personalidade e atenção aos
                        detalhes em cada atendimento.

                    </p>

                    <div class="flex flex-wrap gap-3">

                        <a href="#servicos" class="btn-primary">
                            Conheça os serviços
                        </a>

                        <a href="#sobre" class="btn-secondary">
                            Sobre a Navalha
                        </a>

                    </div>

                </div>

                {{-- Composição visual da marca --}}
                <div class="flex justify-center">

                    <div class="w-full max-w-sm aspect-square
                                rounded-full border border-primary/30
                                bg-surface/60 flex flex-col
                                items-center justify-center
                                gap-6 p-8 text-center">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="0.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             class="w-24 h-24 text-primary"
                             aria-hidden="true">

                            <circle cx="6" cy="6" r="3"/>
                            <circle cx="6" cy="18" r="3"/>
                            <path d="M8.12 8.12 12 12"/>
                            <path d="M20 4 8.12 15.88"/>
                            <path d="M14.8 14.8 20 20"/>

                        </svg>

                        <div class="space-y-3">

                            <p class="font-headline
                                      text-headline-lg text-primary">

                                Navalha<br>Clássica

                            </p>

                            <p class="text-label-sm uppercase
                                      tracking-widest
                                      text-on-surface-variant">

                                Estilo & Tradição

                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

    {{-- Sobre --}}
    <section id="sobre"
             class="scroll-mt-32 bg-surface-container-low">

        <div class="container-page py-section">

            <div class="max-w-3xl mx-auto text-center space-y-5">

                <p class="text-label-sm uppercase
                          tracking-widest text-primary">

                    Nossa proposta

                </p>

                <h2 class="text-headline-lg-mobile
                           md:text-headline-lg">

                    Clássico, moderno e sem pressa.

                </h2>

                <p class="text-body-lg text-on-surface-variant">

                    A Navalha Clássica combina a identidade
                    das barbearias tradicionais com uma
                    experiência organizada de atendimento,
                    valorizando o cuidado pessoal e as
                    preferências de cada cliente.

                </p>

            </div>

        </div>

    </section>

    {{-- Apresentação dos serviços --}}
    <section id="servicos" class="scroll-mt-32">

        <div class="container-page py-section space-y-8">

            <div class="space-y-3">

                <p class="text-label-sm uppercase
                          tracking-widest text-primary">

                    Cuidados masculinos

                </p>

                <h2 class="text-headline-lg-mobile
                           md:text-headline-lg">

                    Conheça nossos serviços

                </h2>

                <p class="text-body-md text-on-surface-variant">

                    Cortes, barba e produtos para diferentes
                    estilos e preferências.

                </p>

            </div>

            @php
                $servicos = [
                    [
                        'numero' => '01',
                        'titulo' => 'Cortes masculinos',
                        'descricao' => 'Estilos clássicos e modernos, com atenção ao acabamento e às preferências do cliente.',
                    ],
                    [
                        'numero' => '02',
                        'titulo' => 'Barba e acabamento',
                        'descricao' => 'Alinhamento, modelagem e cuidados para diferentes estilos de barba.',
                    ],
                    [
                        'numero' => '03',
                        'titulo' => 'Produtos e cuidados',
                        'descricao' => 'Produtos de finalização e cuidados pessoais para complementar o atendimento.',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-3
                        gap-gutter-lg">

                @foreach ($servicos as $servico)

                    <article class="card space-y-5">

                        <div class="bg-surface-container-low
                                    border border-outline-variant
                                    rounded-md p-6">

                            <span class="font-headline
                                         text-5xl text-primary">

                                {{ $servico['numero'] }}

                            </span>

                        </div>

                        <h3 class="text-headline-md">

                            {{ $servico['titulo'] }}

                        </h3>

                        <p class="text-body-md
                                  text-on-surface-variant">

                            {{ $servico['descricao'] }}

                        </p>

                    </article>

                @endforeach

            </div>

        </div>

    </section>

    {{-- Acesso ao sistema --}}
    <section class="border-t border-outline-variant
                    bg-surface-container">

        <div class="container-page py-section">

            <div class="max-w-2xl mx-auto
                        text-center space-y-5">

                <p class="text-label-sm uppercase
                          tracking-widest text-primary">

                    Sistema de gestão

                </p>

                <h2 class="text-headline-lg-mobile
                           md:text-headline-lg">

                    Organização em cada atendimento.

                </h2>

                <p class="text-body-lg text-on-surface-variant">

                    Gestão integrada de clientes, produtos,
                    serviços e agendamentos em uma única
                    plataforma.

                </p>

                @auth

                    <a href="{{ route('web.painel') }}"
                       class="btn-primary">
                        Acessar painel
                    </a>

                @else

                    <a href="{{ route('web.login') }}"
                       class="btn-primary">
                        Acesso da equipe
                    </a>

                @endauth

                <p class="text-label-sm text-on-surface-variant">

                    Área exclusiva para profissionais autorizados.

                </p>

            </div>

        </div>

    </section>

@endsection