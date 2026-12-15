<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta name="theme-color" content="#1A1412">

    <title>
        @yield('titulo', 'Painel') | Navalha Clássica
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="min-h-screen flex flex-col bg-surface text-on-surface">

    {{-- Cabeçalho compartilhado --}}
    <x-navbar />

    {{-- Conteúdo principal --}}
    <main id="conteudo-principal"
          class="container-page flex-1 py-gutter-xl">

        <x-alert />

        @yield('conteudo')

    </main>

    {{-- Rodapé compartilhado --}}
    <footer class="border-t border-outline-variant bg-surface">

        <div class="container-page py-gutter-md
                    flex flex-col sm:flex-row items-center
                    justify-between gap-gutter-sm">

            <p class="text-label-sm text-on-surface-variant">
                Navalha Clássica • Painel Administrativo
            </p>

            <p class="text-label-sm text-outline">
                Sistema de Gestão da Barbearia
                &copy; {{ now()->year }}
            </p>

        </div>

    </footer>

    @stack('scripts')

</body>
</html>