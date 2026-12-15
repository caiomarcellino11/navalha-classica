@php
    $valor = function (string $campo, mixed $padrao = null) use ($item) {
        $dado = old($campo, $item->{$campo} ?? $padrao);

        return is_scalar($dado) ? $dado : '';
    };
@endphp

@if ($item->exists)

    <input
        type="hidden"
        name="estoque_original"
        value="{{ $valor('estoque_original', $item->estoque) }}"
    >

    <x-input-error name="estoque_original" />

@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">

    {{-- Nome --}}
    <div>

        <label for="nome" class="form-label">
            Nome do item *
        </label>

        <input
            type="text"
            id="nome"
            name="nome"
            value="{{ $valor('nome') }}"
            maxlength="150"
            required
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('nome'),
            ])
        >

        <x-input-error name="nome" />

    </div>

    {{-- Categoria --}}
    <div>

        <label for="categoria" class="form-label">
            Categoria *
        </label>

        <input
            type="text"
            id="categoria"
            name="categoria"
            value="{{ $valor('categoria') }}"
            maxlength="100"
            placeholder="Ex.: Cortes, Barba ou Finalização"
            required
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('categoria'),
            ])
        >

        <x-input-error name="categoria" />

    </div>

    {{-- Tipo --}}
    <div>

        <label for="tipo" class="form-label">
            Tipo *
        </label>

        <select
            id="tipo"
            name="tipo"
            required
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('tipo'),
            ])
        >

            <option value="servico"
                @selected($valor('tipo') === 'servico')>
                Serviço
            </option>

            <option value="produto"
                @selected($valor('tipo') === 'produto')>
                Produto
            </option>

        </select>

        <x-input-error name="tipo" />

    </div>

    {{-- Status --}}
    <div>

        <label for="status" class="form-label">
            Status *
        </label>

        <select
            id="status"
            name="status"
            required
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('status'),
            ])
        >

            <option value="ativo"
                @selected($valor('status') === 'ativo')>
                Ativo
            </option>

            <option value="inativo"
                @selected($valor('status') === 'inativo')>
                Inativo
            </option>

        </select>

        <x-input-error name="status" />

    </div>

    {{-- Preço --}}
    <div>

        <label for="preco" class="form-label">
            Preço (R$) *
        </label>

        <input
            type="number"
            id="preco"
            name="preco"
            value="{{ $valor('preco') }}"
            min="0.01"
            max="99999999.99"
            step="0.01"
            required
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('preco'),
            ])
        >

        <x-input-error name="preco" />

    </div>

    {{-- Estoque exclusivo de produtos --}}
    <div id="campo-estoque">

        <label for="estoque" class="form-label">
            Estoque *
        </label>

        <input
            type="number"
            id="estoque"
            name="estoque"
            value="{{ $valor('estoque') }}"
            min="0"
            max="2147483647"
            step="1"
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('estoque'),
            ])
        >

        <p class="mt-1 text-label-sm text-on-surface-variant">
            Preencha somente para produtos.
        </p>

        <x-input-error name="estoque" />

    </div>

    {{-- Duração exclusiva de serviços --}}
    <div id="campo-duracao">

        <label for="duracao_minutos" class="form-label">
            Duração em minutos *
        </label>

        <input
            type="number"
            id="duracao_minutos"
            name="duracao_minutos"
            value="{{ $valor('duracao_minutos') }}"
            min="1"
            max="720"
            step="1"
            @class([
                'form-input',
                'form-input-invalid' => $errors->has('duracao_minutos'),
            ])
        >

        <p class="mt-1 text-label-sm text-on-surface-variant">
            Preencha somente para serviços.
        </p>

        <x-input-error name="duracao_minutos" />

    </div>

    {{-- Descrição --}}
    <div class="md:col-span-2">

        <label for="descricao" class="form-label">
            Descrição *
        </label>

        <textarea
            id="descricao"
            name="descricao"
            rows="5"
            maxlength="2000"
            required
            @class([
                'form-input',
                'resize-y',
                'form-input-invalid' => $errors->has('descricao'),
            ])
        >{{ $valor('descricao') }}</textarea>

        <x-input-error name="descricao" />

    </div>

</div>

<p class="mt-4 text-label-sm text-on-surface-variant">
    * Campos obrigatórios.
</p>

@push('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tipo = document.getElementById('tipo');
            const estoque = document.getElementById('estoque');
            const duracao = document.getElementById('duracao_minutos');

            const campoEstoque = document.getElementById('campo-estoque');
            const campoDuracao = document.getElementById('campo-duracao');

            function atualizarCampos() {
                const produto = tipo.value === 'produto';

                campoEstoque.hidden = !produto;
                estoque.disabled = !produto;
                estoque.required = produto;

                campoDuracao.hidden = produto;
                duracao.disabled = produto;
                duracao.required = !produto;
            }

            tipo.addEventListener('change', atualizarCampos);

            atualizarCampos();
        });
    </script>

@endpush