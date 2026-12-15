@extends('layouts.app')

@section('titulo', 'Painel Administrativo')

@section('conteudo')

<section class="min-w-0 space-y-gutter-lg">

    {{-- Cabeçalho do painel --}}
    <div class="flex flex-wrap items-end
                justify-between gap-4">

        <div class="min-w-0 space-y-2">

            <span class="text-label-sm uppercase
                         tracking-widest text-primary">

                Painel de gestão

            </span>

            <h1 class="text-headline-lg-mobile
                       md:text-headline-lg break-words">

                Bem-vindo, {{ auth()->user()->name }}!

            </h1>

            <p class="text-body-md text-on-surface-variant">

                Acompanhe os indicadores e atendimentos
                da Navalha Clássica.

            </p>

        </div>

        <div class="rounded-md border border-outline-variant
                    bg-surface-container px-4 py-3">

            <span class="font-mono text-label-lg text-primary">

                {{ $dataAtual }}

            </span>

        </div>

    </div>

    {{-- Indicadores gerais --}}
    <section class="space-y-4">

        <h2 class="text-headline-md">

            Visão geral

        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2
                    lg:grid-cols-4 gap-3">

            @if ($totalClientes !== null)

                <x-card-kpi
                    titulo="Clientes cadastrados"
                    :valor="$totalClientes"
                    descricao="Total de clientes registrados"
                    :compacto="true"
                />

            @endif

            <x-card-kpi
                titulo="Produtos ativos"
                :valor="$totalProdutos"
                descricao="Produtos ativos no catálogo"
                :compacto="true"
            />

            <x-card-kpi
                titulo="Serviços ativos"
                :valor="$totalServicos"
                descricao="Serviços oferecidos"
                :compacto="true"
            />

            <x-card-kpi
                titulo="Agendamentos de hoje"
                :valor="$agendamentosHoje"
                descricao="Todos os status"
                :compacto="true"
            />

        </div>

    </section>

    {{-- Situação dos atendimentos --}}
    <section class="space-y-4">

        <h2 class="text-headline-md">

            Atendimentos de hoje

        </h2>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">

            <x-card-kpi
                titulo="Pendentes"
                :valor="$pendentesHoje"
                :compacto="true"
                class="border-warning/30"
            />

            <x-card-kpi
                titulo="Confirmados"
                :valor="$confirmadosHoje"
                :compacto="true"
                class="border-info/30"
            />

            <x-card-kpi
                titulo="Concluídos"
                :valor="$concluidosHoje"
                :compacto="true"
                class="border-success/30"
            />

            <x-card-kpi
                titulo="Cancelados"
                :valor="$canceladosHoje"
                :compacto="true"
                class="border-error/30"
            />

        </div>

    </section>

    {{-- Próximos atendimentos --}}
    <section class="min-w-0 space-y-4">

        <div class="flex flex-col sm:flex-row
                    sm:items-center sm:justify-between gap-3">

            <h2 id="titulo-proximos-atendimentos"
                class="text-headline-md">

                Próximos atendimentos

            </h2>

            @if (\Illuminate\Support\Facades\Route::has('web.agendamentos.index'))

                <a href="{{ route('web.agendamentos.index') }}"
                   class="btn-secondary w-full sm:w-auto">

                    Ver agenda completa

                </a>

            @endif

        </div>

        <p id="orientacao-proximos"
           class="lg:hidden text-label-sm
                  text-on-surface-variant">

            Deslize a tabela horizontalmente para
            visualizar todas as informações.

        </p>

        <div class="table-wrapper w-full min-w-0"
             role="region"
             aria-labelledby="titulo-proximos-atendimentos"
             aria-describedby="orientacao-proximos"
             tabindex="0">

            <table class="data-table min-w-[760px]">

                <thead>

                    <tr>

                        <th scope="col">
                            Data e horário
                        </th>

                        <th scope="col">
                            Cliente
                        </th>

                        <th scope="col">
                            Barbeiro
                        </th>

                        <th scope="col">
                            Valor
                        </th>

                        <th scope="col">
                            Status
                        </th>

                        <th scope="col">
                            Ações
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($proximosAgendamentos as $agendamento)

                        <tr>

                            {{-- Data e horário --}}
                            <td class="whitespace-nowrap
                                       font-mono text-primary">

                                {{ $agendamento->inicio
                                    ->setTimezone('America/Sao_Paulo')
                                    ->format('d/m/Y H:i') }}

                            </td>

                            {{-- Cliente --}}
                            <td class="min-w-[160px]
                                       font-semibold break-words">

                                {{ $agendamento->cliente->nome }}

                            </td>

                            {{-- Barbeiro --}}
                            <td class="min-w-[150px] break-words">

                                {{ $agendamento->barbeiro->name }}

                            </td>

                            {{-- Valor --}}
                            <td class="whitespace-nowrap
                                       font-mono text-primary">

                                R$ {{ number_format(
                                    (float) $agendamento->valor_total,
                                    2,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                            {{-- Status --}}
                            <td class="whitespace-nowrap">

                                <x-badge-status
                                    :status="$agendamento->status"
                                />

                            </td>

                            {{-- Ações --}}
                            <td class="whitespace-nowrap">

                                @if (\Illuminate\Support\Facades\Route::has('web.agendamentos.show'))

                                    <a href="{{ route('web.agendamentos.show', $agendamento) }}"
                                       class="btn-secondary">

                                        Detalhes

                                    </a>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="py-8 text-center
                                       text-on-surface-variant">

                                Nenhum atendimento futuro encontrado.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

    {{-- Acesso rápido aos módulos --}}
    <section class="space-y-4">

        <h2 class="text-headline-md">

            Módulos do sistema

        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2
                    lg:grid-cols-3 gap-3">

            {{-- Gestão de clientes --}}
            @if (
                in_array(
                    auth()->user()->role,
                    ['admin', 'recepcionista'],
                    true
                )
                && \Illuminate\Support\Facades\Route::has('web.clientes.index')
            )

                <article class="card flex flex-col gap-3">

                    <div class="flex items-center gap-3">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="26"
                             height="26"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.5"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             class="text-primary shrink-0"
                             aria-hidden="true">

                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>

                        </svg>

                        <h3 class="text-title-md">

                            Clientes

                        </h3>

                    </div>

                    <p class="flex-1 text-body-md
                              text-on-surface-variant">

                        Gerencie os clientes e suas
                        preferências de atendimento.

                    </p>

                    <a href="{{ route('web.clientes.index') }}"
                       class="btn-secondary w-full">

                        Acessar clientes

                    </a>

                </article>

            @endif

            {{-- Catálogo --}}
            @if (\Illuminate\Support\Facades\Route::has('web.catalogo.index'))

                <article class="card flex flex-col gap-3">

                    <div class="flex items-center gap-3">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="26"
                             height="26"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.5"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             class="text-primary shrink-0"
                             aria-hidden="true">

                            <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
                            <path d="m3 8 9 5 9-5v8l-9 5-9-5V8Z"/>
                            <path d="M12 13v8"/>

                        </svg>

                        <h3 class="text-title-md">

                            Catálogo

                        </h3>

                    </div>

                    <p class="flex-1 text-body-md
                              text-on-surface-variant">

                        Consulte produtos, serviços,
                        preços e disponibilidades.

                    </p>

                    <a href="{{ route('web.catalogo.index') }}"
                       class="btn-secondary w-full">

                        Acessar catálogo

                    </a>

                </article>

            @endif

            {{-- Agenda --}}
            @if (\Illuminate\Support\Facades\Route::has('web.agendamentos.index'))

                <article class="card flex flex-col gap-3">

                    <div class="flex items-center gap-3">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="26"
                             height="26"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.5"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             class="text-primary shrink-0"
                             aria-hidden="true">

                            <rect x="3" y="5" width="18"
                                  height="16" rx="2"/>

                            <path d="M16 3v4"/>
                            <path d="M8 3v4"/>
                            <path d="M3 10h18"/>

                        </svg>

                        <h3 class="text-title-md">

                            Agendamentos

                        </h3>

                    </div>

                    <p class="flex-1 text-body-md
                              text-on-surface-variant">

                        Acompanhe os horários e
                        atendimentos da barbearia.

                    </p>

                    <a href="{{ route('web.agendamentos.index') }}"
                       class="btn-secondary w-full">

                        Acessar agenda

                    </a>

                </article>

            @endif

        </div>

    </section>

</section>

@endsection