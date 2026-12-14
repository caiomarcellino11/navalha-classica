<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a tabela principal de agendamentos.
     */
    public function up(): void
    {
        Schema::create('agendamentos', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('cliente_id')
                ->constrained('clientes')
                ->restrictOnDelete();

            $table->foreignId('barbeiro_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestampTz('inicio');
            $table->timestampTz('fim');

            $table->decimal('valor_total', 16, 2);

            $table->enum('status', [
                'pendente',
                'confirmado',
                'concluido',
                'cancelado',
            ])->default('pendente');

            $table->text('observacoes')->nullable();

            $table->timestamps();

            // Índices para consultas de horários e disponibilidade.
            $table->index(['barbeiro_id', 'status', 'inicio']);
            $table->index(['cliente_id', 'inicio']);
            $table->index(['status', 'inicio']);
        });

        $this->adicionarRestricoes();
    }

    /**
     * Garante a integridade dos agendamentos no PostgreSQL.
     */
    private function adicionarRestricoes(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('
            ALTER TABLE agendamentos
            ADD CONSTRAINT agendamentos_periodo_valido
                CHECK (fim > inicio),
            ADD CONSTRAINT agendamentos_valor_positivo
                CHECK (
                    valor_total > 0
                    AND valor_total <= 99999999999999.99
                )
        ');
    }

    /**
     * Remove a tabela de agendamentos.
     */
    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
    }
};