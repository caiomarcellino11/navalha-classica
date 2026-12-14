<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SecureErrorHandlingTest extends TestCase
{
    /**
     * Simula um erro interno exclusivamente
     * no ambiente de testes.
     */
    private function configurarErroInterno(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/teste-erro-interno', function () {
            throw new RuntimeException(
                'Informacao interna confidencial de teste.'
            );
        });
    }

    /**
     * Verifica se a resposta oculta informações
     * internas da aplicação.
     */
    public function test_erro_interno_nao_expoe_informacoes(): void
    {
        $this->configurarErroInterno();

        $this->getJson('/api/teste-erro-interno')
            ->assertStatus(500)
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line')
            ->assertJsonMissingPath('trace')
            ->assertDontSee(
                'Informacao interna confidencial de teste.'
            );
    }

    /**
     * Garante uma resposta JSON segura mesmo
     * sem o cabeçalho Accept.
     */
    public function test_erro_interno_sem_cabecalho_accept(): void
    {
        $this->configurarErroInterno();

        $this->get('/api/teste-erro-interno')
            ->assertStatus(500)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line')
            ->assertJsonMissingPath('trace')
            ->assertDontSee(
                'Informacao interna confidencial de teste.'
            );
    }
}