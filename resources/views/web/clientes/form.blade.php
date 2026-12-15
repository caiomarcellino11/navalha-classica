{{-- Campos compartilhados entre cadastro e edição --}}

@php
    $campos = [
        'nome' => [
            'label' => 'Nome completo',
            'type' => 'text',
            'maxlength' => 255,
        ],
        'telefone' => [
            'label' => 'Telefone / WhatsApp',
            'type' => 'tel',
            'maxlength' => 11,
        ],
        'email' => [
            'label' => 'E-mail',
            'type' => 'email',
            'maxlength' => 255,
        ],
        'data_nascimento' => [
            'label' => 'Data de nascimento',
            'type' => 'date',
        ],
    ];
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">

    @foreach ($campos as $nome => $campo)

        @php
            $valor = old($nome, $cliente->{$nome});
            $valor = is_scalar($valor) ? $valor : '';
        @endphp

        <div>

            <label for="{{ $nome }}" class="form-label">

                {{ $campo['label'] }}

                <span class="text-error">*</span>

            </label>

            <input
                type="{{ $campo['type'] }}"
                id="{{ $nome }}"
                name="{{ $nome }}"
                value="{{ $valor }}"
                required

                @if (isset($campo['maxlength']))
                    maxlength="{{ $campo['maxlength'] }}"
                @endif

                @if ($nome === 'telefone')
                    inputmode="numeric"
                    pattern="[0-9]{10,11}"
                    placeholder="DDD + número"
                @endif

                @if ($nome === 'data_nascimento')
                    max="{{ now()->toDateString() }}"
                @endif

                @class([
                    'form-input',
                    'form-input-invalid' => $errors->has($nome),
                ])

                aria-invalid="{{ $errors->has($nome) ? 'true' : 'false' }}"

                @error($nome)
                    aria-describedby="{{ $nome }}-error"
                @enderror
            >

            @if ($nome === 'telefone')

                <p class="mt-1 text-label-sm text-on-surface-variant">
                    Informe 10 ou 11 números, incluindo o DDD.
                </p>

            @endif

            <x-input-error :name="$nome" />

        </div>

    @endforeach

    {{-- Preferências e observações --}}
    <div class="md:col-span-2">

        <label for="observacoes" class="form-label">
            Observações e preferências
        </label>

        @php
            $observacoes = old('observacoes', $cliente->observacoes);
        @endphp

        <textarea
            id="observacoes"
            name="observacoes"
            rows="5"
            maxlength="2000"
            placeholder="Preferências de corte, barba e outras informações..."
            @class([
                'form-input',
                'resize-y',
                'form-input-invalid' => $errors->has('observacoes'),
            ])
        >{{ is_scalar($observacoes) ? $observacoes : '' }}</textarea>

        <x-input-error name="observacoes" />

    </div>

</div>

<p class="mt-4 text-label-sm text-on-surface-variant">

    <span class="text-error">*</span>
    Campos obrigatórios.

</p>