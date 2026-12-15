<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#1A1412">

    <meta name="description"
          content="Navalha Clássica — Barbearia e estética masculina.">

    <title>@yield('titulo', 'Início') | Navalha Clássica</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="min-h-screen flex flex-col bg-surface">

    {{-- Navegação pública --}}
    <header class="sticky top-0 z-30 bg-surface
                   border-b border-outline-variant">

        <div class="container-page py-4 flex flex-wrap
                    items-center justify-between gap-4">

            <a href="{{ route('web.home') }}"
               class="flex items-center gap-3 text-primary">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="30"
                     height="30"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.5"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <circle cx="6" cy="6" r="3"/>
                    <circle cx="6" cy="18" r="3"/>
                    <path d="M8.12 8.12 12 12"/>
                    <path d="M20 4 8.12 15.88"/>
                    <path d="M14.8 14.8 20 20"/>

                </svg>

                <div>

                    <span class="block font-headline
                                 text-title-md tracking-wide">
                        NAVALHA CLÁSSICA
                    </span>

                    <span class="block text-label-sm
                                 text-on-surface-variant">
                        Barbearia & Estética Masculina
                    </span>

                </div>

            </a>

            <nav aria-label="Navegação principal"
                 class="flex flex-wrap items-center gap-4">

                <a href="{{ route('web.home') }}#sobre"
                   class="text-label-lg hover:text-primary">
                    Sobre
                </a>

                <a href="{{ route('web.home') }}#servicos"
                   class="text-label-lg hover:text-primary">
                    Serviços
                </a>

                @auth

                    <a href="{{ route('web.painel') }}"
                       class="btn-primary">
                        Meu painel
                    </a>

                @else

                    <a href="{{ route('web.login') }}"
                       class="btn-primary">
                        Área administrativa
                    </a>

                @endauth

            </nav>

        </div>

    </header>

    <main id="conteudo-principal" class="flex-1">

        @yield('conteudo')

    </main>

    {{-- Rodapé --}}
    <footer class="border-t border-outline-variant">

        <div class="container-page py-8 flex flex-wrap
                    items-center justify-between gap-4">

            <div>

                <p class="font-headline text-primary">
                    NAVALHA CLÁSSICA
                </p>

                <p class="mt-2 text-label-sm
                          text-on-surface-variant">
                    Barbearia & Estética Masculina
                </p>

            </div>

            <div class="text-label-sm text-on-surface-variant">

                <p>
                    &copy; {{ now()->year }} Navalha Clássica
                </p>

                <p class="mt-1">
                    Projeto acadêmico — SENAI
                </p>

            </div>

        </div>

    </footer>

    @stack('scripts')

</body>
</html>