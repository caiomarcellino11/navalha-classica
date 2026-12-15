<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;
use RuntimeException;

class ClienteSeeder extends Seeder
{
    /**
     * Popula o banco com clientes fictícios.
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException(
                'Seeder permitido apenas em desenvolvimento e testes.'
            );
        }

        Cliente::factory()
            ->count(8)
            ->create();

        Cliente::factory()
            ->count(4)
            ->comObservacoes()
            ->create();
    }
}