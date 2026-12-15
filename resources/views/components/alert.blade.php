{{-- Mensagem de sucesso --}}
@if (session('success'))

    <div role="status"
         class="mb-6 rounded-md border border-success/30
                bg-success/10 p-4 text-success">

        <p class="font-semibold">
            Operação realizada com sucesso
        </p>

        <p class="mt-1 text-body-md">
            {{ session('success') }}
        </p>

    </div>

@endif

{{-- Mensagem de erro --}}
@if (session('error'))

    <div role="alert"
         class="mb-6 rounded-md border border-error/30
                bg-error/10 p-4 text-error">

        <p class="font-semibold">
            Não foi possível concluir a operação
        </p>

        <p class="mt-1 text-body-md">
            {{ session('error') }}
        </p>

    </div>

@endif

{{-- Erros de validação --}}
@if ($errors->any())

    <div role="alert"
         class="mb-6 rounded-md border border-error/30
                bg-error/10 p-4 text-error">

        <p class="font-semibold">
            Verifique as informações preenchidas:
        </p>

        <ul class="mt-2 list-disc space-y-1 pl-5 text-body-md">

            @foreach ($errors->all() as $erro)

                <li>{{ $erro }}</li>

            @endforeach

        </ul>

    </div>

@endif