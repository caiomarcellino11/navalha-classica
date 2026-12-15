@php
    $usuario = auth()->user();

    $perfil = match ($usuario?->role) {
        'admin' => 'Administrador',
        'recepcionista' => 'Recepcionista',
        'barbeiro' => 'Barbeiro',
        default => 'Usuário',
    };

    $links = [
        [
            'titulo' => 'Painel',
            'rota' => 'web.painel',
            'ativo' => 'web.painel',
            'permitido' => true,
        ],
        [
            'titulo' => 'Agenda',
            'rota' => 'web.agendamentos.index',
            'ativo' => 'web.agendamentos.*',
            'permitido' => true,
        ],
        [
            'titulo' => 'Catálogo',
            'rota' => 'web.catalogo.index',
            'ativo' => 'web.catalogo.*',
            'permitido' => true,
        ],
        [
            'titulo' => 'Clientes',
            'rota' => 'web.clientes.index',
            'ativo' => 'web.clientes.*',
            'permitido' => in_array(
                $usuario?->role,
                ['admin', 'recepcionista'],
                true
            ),
        ],
    ];
@endphp

<header class="sticky top-0 z-40 bg-surface
               border-b border-outline-variant">

    <div class="container-page py-4">

        <div class="flex items-center justify-between gap-4">

            {{-- Identidade visual --}}
            <a href="{{ route('web.painel') }}"
               class="flex min-w-0 items-center gap-3 text-primary">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="30"
                     height="30"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.5"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     class="shrink-0"
                     aria-hidden="true">

                    <circle cx="6" cy="6" r="3"/>
                    <circle cx="6" cy="18" r="3"/>
                    <path d="M8.12 8.12 12 12"/>
                    <path d="M20 4 8.12 15.88"/>
                    <path d="M14.8 14.8 20 20"/>

                </svg>

                <div class="min-w-0">

                    <span class="block font-headline
                                 text-title-md tracking-wide">
                        NAVALHA CLÁSSICA
                    </span>

                    <span class="block text-label-sm
                                 text-on-surface-variant">
                        GESTÃO DA BARBEARIA
                    </span>

                </div>

            </a>

            @auth

                {{-- Navegação desktop --}}
                <nav aria-label="Navegação principal"
                     class="hidden lg:flex flex-wrap
                            items-center gap-1 rounded-md
                            border border-outline-variant
                            bg-surface-container p-1">

                    @foreach ($links as $link)

                        @if (
                            $link['permitido']
                            && \Illuminate\Support\Facades\Route::has($link['rota'])
                        )

                            <a href="{{ route($link['rota']) }}"
                               @class([
                                   'rounded-md px-4 py-2.5 text-label-lg',
                                   'transition-colors',
                                   'bg-primary text-on-primary' =>
                                       request()->routeIs($link['ativo']),
                                   'text-on-surface-variant hover:text-primary' =>
                                       !request()->routeIs($link['ativo']),
                               ])
                               @if (request()->routeIs($link['ativo']))
                                   aria-current="page"
                               @endif>

                                {{ $link['titulo'] }}

                            </a>

                        @endif

                    @endforeach

                </nav>

                {{-- Usuário desktop --}}
                <div class="hidden lg:flex items-center gap-4">

                    <div class="max-w-48">

                        <p class="text-label-lg break-words">
                            {{ $usuario->name }}
                        </p>

                        <p class="text-label-sm
                                  text-on-surface-variant">
                            {{ $perfil }}
                        </p>

                    </div>

                    <form method="POST"
                          action="{{ route('web.logout') }}">

                        @csrf

                        <button type="submit"
                                class="btn-secondary">
                            Sair
                        </button>

                    </form>

                </div>

                {{-- Menu mobile --}}
                <details class="group shrink-0 lg:hidden">

                    <summary class="btn-secondary cursor-pointer
                                    list-none
                                    [&::-webkit-details-marker]:hidden">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="22"
                             height="22"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             class="group-open:hidden"
                             aria-hidden="true">

                            <path d="M4 6h16"/>
                            <path d="M4 12h16"/>
                            <path d="M4 18h16"/>

                        </svg>

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="22"
                             height="22"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             class="hidden group-open:block"
                             aria-hidden="true">

                            <path d="m18 6-12 12"/>
                            <path d="m6 6 12 12"/>

                        </svg>

                        <span class="sr-only">
                            Menu de navegação
                        </span>

                    </summary>

                    <div class="absolute left-0 right-0 top-full
                                bg-surface border-b
                                border-outline-variant
                                shadow-lg max-h-[75dvh]
                                overflow-y-auto">

                        <div class="container-page py-4 space-y-4">

                            <nav aria-label="Navegação mobile"
                                 class="flex flex-col gap-2">

                                @foreach ($links as $link)

                                    @if (
                                        $link['permitido']
                                        && \Illuminate\Support\Facades\Route::has($link['rota'])
                                    )

                                        <a href="{{ route($link['rota']) }}"
                                           @class([
                                               'rounded-md px-4 py-3',
                                               'text-label-lg',
                                               'bg-primary text-on-primary' =>
                                                   request()->routeIs($link['ativo']),
                                               'bg-surface-container text-on-surface' =>
                                                   !request()->routeIs($link['ativo']),
                                           ])
                                           @if (request()->routeIs($link['ativo']))
                                               aria-current="page"
                                           @endif>

                                            {{ $link['titulo'] }}

                                        </a>

                                    @endif

                                @endforeach

                            </nav>

                            <div class="border-t border-outline-variant
                                        pt-4 space-y-3">

                                <div>

                                    <p class="font-semibold break-words">
                                        {{ $usuario->name }}
                                    </p>

                                    <p class="text-label-sm
                                              text-on-surface-variant">
                                        {{ $perfil }}
                                    </p>

                                </div>

                                <form method="POST"
                                      action="{{ route('web.logout') }}">

                                    @csrf

                                    <button type="submit"
                                            class="btn-secondary w-full">

                                        Sair do sistema

                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                </details>

            @endauth

        </div>

    </div>

</header>