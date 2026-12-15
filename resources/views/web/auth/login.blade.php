@extends('layouts.guest')

@section('titulo', 'Entrar')

@section('conteudo')

    {{-- Identidade visual da barbearia --}}
    <div class="mb-8 text-center">

        <div class="mx-auto mb-5 flex h-16 w-16
                    items-center justify-center rounded-full
                    border border-primary/40
                    bg-surface-container text-primary">

            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-8 w-8"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.5"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <circle cx="6" cy="6" r="3" />
                <circle cx="6" cy="18" r="3" />
                <path d="M8.1 8.1 21 21" />
                <path d="M14 14 21 7" />
                <path d="M8.1 15.9 12 12" />

            </svg>

        </div>

        <h1 class="font-headline text-headline-lg
                   text-primary">

            Navalha Clássica

        </h1>

        <p class="mt-2 text-label-sm uppercase
                  tracking-widest text-on-surface-variant">

            Sistema de Gestão da Barbearia

        </p>

    </div>

    {{-- Formulário de autenticação --}}
    <section class="card p-6 sm:p-8">

        <div class="mb-6">

            <h2 class="text-headline-md">
                Acesse sua conta
            </h2>

            <p class="mt-2 text-body-md
                      text-on-surface-variant">

                Informe suas credenciais para acessar
                o painel de gestão.

            </p>

        </div>

        <x-alert />

        <form method="POST"
              action="{{ route('web.login.store') }}"
              class="space-y-5">

            @csrf

            {{-- E-mail --}}
            <div>

                <label for="email" class="form-label">
                    E-mail
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    maxlength="255"
                    placeholder="Digite seu e-mail"
                    required
                    @class([
                        'form-input',
                        'form-input-invalid' => $errors->has('email'),
                    ])
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    @error('email')
                        aria-describedby="email-error"
                    @enderror
                >

                <x-input-error name="email" />

            </div>

            {{-- Senha --}}
            <div>

                <label for="password" class="form-label">
                    Senha
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    maxlength="255"
                    placeholder="Digite sua senha"
                    required
                    @class([
                        'form-input',
                        'form-input-invalid' => $errors->has('password'),
                    ])
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @error('password')
                        aria-describedby="password-error"
                    @enderror
                >

                <x-input-error name="password" />

            </div>

            {{-- Envio do formulário --}}
            <button type="submit"
                    class="btn-primary w-full py-3">

                Entrar no sistema

            </button>

        </form>

        <div class="mt-6 border-t
                    border-outline-variant pt-5">

            <p class="text-center text-label-sm
                      text-on-surface-variant">

                Acesso exclusivo para usuários autorizados.

            </p>

        </div>

    </section>

@endsection