<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UsuarioSeeder extends Seeder
{
    /**
     * Cria os usuários fictícios da barbearia.
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException(
                'Seeder permitido apenas em desenvolvimento e testes.'
            );
        }

        $usuarios = [
            [
                'name' => 'Administrador Navalha Clássica',
                'email' => 'admin@navalha.example',
                'role' => 'admin',
            ],
            [
                'name' => 'Mariana Oliveira',
                'email' => 'recepcao@navalha.example',
                'role' => 'recepcionista',
            ],
            [
                'name' => 'Rafael Almeida',
                'email' => 'rafael@navalha.example',
                'role' => 'barbeiro',
            ],
            [
                'name' => 'Lucas Ferreira',
                'email' => 'lucas@navalha.example',
                'role' => 'barbeiro',
            ],
            [
                'name' => 'Gabriel Santos',
                'email' => 'gabriel@navalha.example',
                'role' => 'barbeiro',
            ],
        ];

        foreach ($usuarios as $dados) {
            User::factory()->create([
                ...$dados,
                'password' => Hash::make(Str::random(32)),
            ]);
        }
    }
}