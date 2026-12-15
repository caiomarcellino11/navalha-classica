@extends('layouts.app')

@section('titulo', 'Novo agendamento')

@section('conteudo')

    @php
        $valorSeguro = static function ($valor): string {
            return is_scalar($valor) ? (string) $valor : '';
        };

        $linhas = old('itens', [
            [
                'item_catalogo_id' => '',
                'quantidade' => 1,
            ],
        ]);

        $linhas = is_array($linhas)
            ? array_slice(array_values($linhas), 0, 20)
            : [];

        if ($linhas === []) {
            $linhas = [
                [
                    'item_catalogo_id' => '',
                    'quantidade' => 1,
                ],
            ];
        }

        $podeCadastrar = $clientes->isNotEmpty()
            && $barbeiros->isNotEmpty()
            && $catalogo->contains(
                fn ($item) => $item->isServico()
            );
    @endphp

    <section class="space-y-gutter-xl">

        {{-- Cabeçalho --}}
        <div class="space-y-3">

            <a href="{{ route('web.agendamentos.index') }}"
               class="text-primary text-body-md hover:underline">
                &larr; Voltar para agenda
            </a>

            <h1 class="text-headline-lg-mobile md:text-headline-lg">
                Novo agendamento
            </h1>

            <p class="text-body-md text-on-surface-variant">
                Organize um novo atendimento da Navalha Clássica.
            </p>

        </div>

        @if (!$podeCadastrar)

            <div class="card border-warning/30 text-warning">
                É necessário cadastrar clientes, barbeiros e
                serviços disponíveis antes de criar um atendimento.
            </div>

        @endif

        <form method="POST"
              action="{{ route('web.agendamentos.store') }}"
              class="space-y-gutter-xl">

            @csrf

            {{-- Informações principais --}}
            <section class="card space-y-5">

                <h2 class="text-headline-md">
                    Informações do atendimento
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2
                            gap-gutter-lg">

                    <div>

                        <label for="cliente_id" class="form-label">
                            Cliente *
                        </label>

                        <select id="cliente_id"
                                name="cliente_id"
                                class="form-input"
                                required>

                            <option value="">
                                Selecione um cliente
                            </option>

                            @foreach ($clientes as $cliente)

                                <option value="{{ $cliente->id }}"
                                    @selected($valorSeguro(old('cliente_id')) === (string) $cliente->id)>
                                    {{ $cliente->nome }}
                                </option>

                            @endforeach

                        </select>

                        <x-input-error name="cliente_id" />

                    </div>

                    <div>

                        <label for="barbeiro_id" class="form-label">
                            Barbeiro *
                        </label>

                        <select id="barbeiro_id"
                                name="barbeiro_id"
                                class="form-input"
                                required>

                            <option value="">
                                Selecione um barbeiro
                            </option>

                            @foreach ($barbeiros as $barbeiro)

                                <option value="{{ $barbeiro->id }}"
                                    @selected($valorSeguro(old('barbeiro_id')) === (string) $barbeiro->id)>
                                    {{ $barbeiro->name }}
                                </option>

                            @endforeach

                        </select>

                        <x-input-error name="barbeiro_id" />

                    </div>

                    <div class="md:col-span-2">

                        <label for="inicio_local" class="form-label">
                            Data e horário *
                        </label>

                        <input
                            type="datetime-local"
                            id="inicio_local"
                            name="inicio_local"
                            value="{{ $valorSeguro(old('inicio_local')) }}"
                            min="{{ now('America/Sao_Paulo')->format('Y-m-d\TH:i') }}"
                            class="form-input"
                            required
                        >

                        <p class="mt-2 text-label-sm text-on-surface-variant">
                            Horário de Brasília.
                        </p>

                        <x-input-error name="inicio_local" />
                        <x-input-error name="inicio" />

                    </div>

                </div>

            </section>

            {{-- Produtos e serviços --}}
            <section class="card space-y-5">

                <div class="flex flex-wrap items-center
                            justify-between gap-3">

                    <div>

                        <h2 class="text-headline-md">
                            Produtos e serviços
                        </h2>

                        <p class="mt-2 text-body-md
                                  text-on-surface-variant">
                            Selecione pelo menos um serviço.
                        </p>

                    </div>

                    <button type="button"
                            id="adicionar-item"
                            class="btn-secondary">

                        + Adicionar item

                    </button>

                </div>

                <x-input-error name="itens" />

                <div id="lista-itens" class="space-y-4">

                    @foreach ($linhas as $indice => $linha)

                        @php
                            $linha = is_array($linha) ? $linha : [];
                        @endphp

                        <div data-item
                             class="rounded-md border
                                    border-outline-variant
                                    bg-surface-container-low p-4">

                            <div class="grid grid-cols-1
                                        md:grid-cols-12
                                        items-start gap-3">

                                <div class="md:col-span-8">

                                    <label class="block">

                                        <span class="form-label">
                                            Produto ou serviço *
                                        </span>

                                        <select
                                            name="itens[{{ $indice }}][item_catalogo_id]"
                                            data-catalogo
                                            class="form-input"
                                            required
                                        >

                                            <option value="">
                                                Selecione um item
                                            </option>

                                            @foreach ($catalogo as $item)

                                                <option
                                                    value="{{ $item->id }}"
                                                    data-centavos="{{ str_replace('.', '', $item->preco) }}"
                                                    data-duracao="{{ $item->duracao_minutos ?? 0 }}"
                                                    data-tipo="{{ $item->tipo }}"
                                                    data-estoque="{{ $item->estoque ?? '' }}"
                                                    @selected($valorSeguro($linha['item_catalogo_id'] ?? '') === (string) $item->id)
                                                >

                                                    {{ $item->nome }}

                                                    —
                                                    R$ {{ number_format(
                                                        (float) $item->preco,
                                                        2,
                                                        ',',
                                                        '.'
                                                    ) }}

                                                    @if ($item->isProduto())
                                                        ({{ $item->estoque }} un.)
                                                    @else
                                                        ({{ $item->duracao_minutos }} min)
                                                    @endif

                                                </option>

                                            @endforeach

                                        </select>

                                    </label>

                                    <div data-erros>

                                        <x-input-error
                                            :name="'itens.' . $indice . '.item_catalogo_id'"
                                        />

                                    </div>

                                </div>

                                <div class="md:col-span-2">

                                    <label class="block">

                                        <span class="form-label">
                                            Qtd. *
                                        </span>

                                        <input
                                            type="number"
                                            name="itens[{{ $indice }}][quantidade]"
                                            data-quantidade
                                            value="{{ $valorSeguro($linha['quantidade'] ?? 1) }}"
                                            min="1"
                                            max="100"
                                            step="1"
                                            class="form-input"
                                            required
                                        >

                                    </label>

                                    <div data-erros>

                                        <x-input-error
                                            :name="'itens.' . $indice . '.quantidade'"
                                        />

                                    </div>

                                </div>

                                <div class="md:col-span-2 md:pt-7">

                                    <button type="button"
                                            data-remover
                                            class="btn-danger w-full">

                                        Remover

                                    </button>

                                </div>

                            </div>

                            <p data-subtotal
                               class="mt-3 font-mono text-primary">

                                Subtotal: R$ 0,00

                            </p>

                        </div>

                    @endforeach

                </div>

                <noscript>
                    <p class="text-warning text-sm">
                        Ative o JavaScript para adicionar
                        múltiplos itens e visualizar estimativas.
                    </p>
                </noscript>

                <p class="text-label-sm text-on-surface-variant">
                    Limite de 20 itens diferentes por atendimento.
                </p>

            </section>

            {{-- Resumo automático --}}
            <section class="card space-y-5">

                <h2 class="text-headline-md">
                    Resumo do atendimento
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div class="rounded-md border
                                border-outline-variant
                                bg-surface-container-low p-4">

                        <p class="text-label-sm
                                  text-on-surface-variant">
                            Valor estimado
                        </p>

                        <p id="valor-estimado"
                           class="mt-2 font-mono text-2xl text-primary"
                           aria-live="polite">

                            R$ 0,00

                        </p>

                    </div>

                    <div class="rounded-md border
                                border-outline-variant
                                bg-surface-container-low p-4">

                        <p class="text-label-sm
                                  text-on-surface-variant">
                            Duração estimada
                        </p>

                        <p id="duracao-estimada"
                           class="mt-2 font-mono text-2xl"
                           aria-live="polite">

                            0 minutos

                        </p>

                    </div>

                </div>

                <p id="aviso-itens"
                   class="text-label-sm text-warning"
                   role="status"></p>

                <p class="text-label-sm text-on-surface-variant">

                    Os valores definitivos e a disponibilidade
                    serão confirmados pelo servidor.

                </p>

            </section>

            {{-- Observações --}}
            <section class="card space-y-4">

                <label for="observacoes" class="form-label">
                    Observações do atendimento
                </label>

                <textarea
                    id="observacoes"
                    name="observacoes"
                    maxlength="2000"
                    rows="4"
                    class="form-input resize-y"
                    placeholder="Preferências ou informações adicionais..."
                >{{ $valorSeguro(old('observacoes')) }}</textarea>

                <x-input-error name="observacoes" />

            </section>

            {{-- Ações --}}
            <div class="flex flex-wrap justify-end gap-3">

                <a href="{{ route('web.agendamentos.index') }}"
                   class="btn-secondary">
                    Cancelar
                </a>

                <button
                    type="submit"
                    class="btn-primary disabled:opacity-50
                           disabled:cursor-not-allowed"
                    @disabled(!$podeCadastrar)
                >
                    Cadastrar agendamento
                </button>

            </div>

        </form>

    </section>

@endsection

@push('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const lista = document.getElementById('lista-itens');
            const adicionar = document.getElementById('adicionar-item');
            const total = document.getElementById('valor-estimado');
            const duracao = document.getElementById('duracao-estimada');
            const aviso = document.getElementById('aviso-itens');

            const limite = 20;

            const moeda = new Intl.NumberFormat('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });

            function obterLinhas() {
                return [...lista.querySelectorAll('[data-item]')];
            }

            // Mantém os índices consecutivos exigidos pelo Laravel.
            function reorganizar() {
                const linhas = obterLinhas();

                linhas.forEach((linha, indice) => {
                    linha.querySelector('[data-catalogo]').name =
                        `itens[${indice}][item_catalogo_id]`;

                    linha.querySelector('[data-quantidade]').name =
                        `itens[${indice}][quantidade]`;

                    linha.querySelector('[data-remover]').disabled =
                        linhas.length <= 1;
                });

                adicionar.disabled = linhas.length >= limite;
            }

            // Calcula apenas estimativas para a interface.
            function calcular() {
                let centavos = 0;
                let minutos = 0;
                let possuiServico = false;

                const selecionados = new Set();
                const mensagens = new Set();

                obterLinhas().forEach(linha => {
                    const select = linha.querySelector('[data-catalogo]');
                    const opcao = select.selectedOptions[0];

                    const quantidade = Number(
                        linha.querySelector('[data-quantidade]').value
                    );

                    const subtotal = linha.querySelector('[data-subtotal]');

                    subtotal.textContent = 'Subtotal: ' + moeda.format(0);

                    if (!opcao || !opcao.value) {
                        return;
                    }

                    if (!Number.isInteger(quantidade)
                        || quantidade < 1
                        || quantidade > 100) {
                        mensagens.add('Confira as quantidades informadas.');
                        return;
                    }

                    if (selecionados.has(opcao.value)) {
                        mensagens.add('Não selecione itens duplicados.');
                    }

                    selecionados.add(opcao.value);

                    const preco = Number(opcao.dataset.centavos || 0);
                    const tempo = Number(opcao.dataset.duracao || 0);

                    const valorItem = preco * quantidade;

                    centavos += valorItem;

                    subtotal.textContent =
                        'Subtotal: ' + moeda.format(valorItem / 100);

                    if (opcao.dataset.tipo === 'servico') {
                        possuiServico = true;
                        minutos += tempo * quantidade;
                    }

                    if (
                        opcao.dataset.tipo === 'produto'
                        && quantidade > Number(opcao.dataset.estoque)
                    ) {
                        mensagens.add('Existe um produto com estoque insuficiente.');
                    }
                });

                if (!possuiServico) {
                    mensagens.add('Selecione pelo menos um serviço.');
                }

                if (minutos > 720) {
                    mensagens.add('O atendimento não pode ultrapassar 12 horas.');
                }

                total.textContent = moeda.format(centavos / 100);

                duracao.textContent = `${minutos} minutos`;

                aviso.textContent = [...mensagens].join(' ');
            }

            adicionar.addEventListener('click', () => {
                if (obterLinhas().length >= limite) {
                    return;
                }

                const nova = obterLinhas()[0].cloneNode(true);

                nova.querySelector('[data-catalogo]').value = '';
                nova.querySelector('[data-quantidade]').value = '1';

                nova.querySelectorAll('[data-erros]')
                    .forEach(elemento => elemento.remove());

                lista.appendChild(nova);

                reorganizar();
                calcular();
            });

            lista.addEventListener('click', evento => {
                const botao = evento.target.closest('[data-remover]');

                if (!botao || obterLinhas().length <= 1) {
                    return;
                }

                botao.closest('[data-item]').remove();

                reorganizar();
                calcular();
            });

            lista.addEventListener('input', calcular);
            lista.addEventListener('change', calcular);

            reorganizar();
            calcular();
        });
    </script>

@endpush