<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#1A1412">

    <title>
        @yield('titulo', 'Acesso') | Navalha Clássica
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="min-h-screen flex flex-col
             bg-surface text-on-surface">

    <main class="flex flex-1 items-center
                 justify-center px-4 py-12">

        <div class="w-full max-w-md">

            @yield('conteudo')

        </div>

    </main>

    <footer class="border-t border-outline-variant py-5">

        <p class="text-center text-label-sm
                  text-on-surface-variant">

            Navalha Clássica &copy; {{ now()->year }}
            — Sistema de Gestão

        </p>

    </footer>

    @stack('scripts')

</body>
</html>