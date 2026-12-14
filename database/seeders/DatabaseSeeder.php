<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Popula o banco com os dados fictícios da Navalha Clássica.
     */
    public function run(): void
    {
        $this->validarAmbiente();

        DB::transaction(function (): void {
            $this->validarBancoVazio();

            $this->call([
                UsuarioSeeder::class,
                ClienteSeeder::class,
                CatalogoSeeder::class,
                AgendamentoSeeder::class,
            ]);
        });
    }

    /**
     * Impede a geração de dados fictícios em produção.
     */
    private function validarAmbiente(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException(
                'Seeder permitido apenas em desenvolvimento e testes.'
            );
        }
    }

    /**
     * Impede a população de um banco que já possui registros.
     */
    private function validarBancoVazio(): void
    {
        $tabelas = [
            'users',
            'clientes',
            'catalogo_itens',
            'agendamentos',
            'agendamento_itens',
        ];

        foreach ($tabelas as $tabela) {
            if (DB::table($tabela)->exists()) {
                throw new RuntimeException(
                    "A tabela {$tabela} já possui registros."
                );
            }
        }
    }
}