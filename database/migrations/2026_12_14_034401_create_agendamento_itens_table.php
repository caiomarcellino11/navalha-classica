<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria os itens vinculados aos agendamentos.
     */
    public function up(): void
    {
        Schema::create('agendamento_itens', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('agendamento_id')
                ->constrained('agendamentos')
                ->restrictOnDelete();

            $table->foreignId('item_catalogo_id')
                ->constrained('catalogo_itens')
                ->restrictOnDelete();

            // Preserva os dados originais do item no histórico.
            $table->string('nome_item', 150);

            $table->enum('tipo_item', [
                'produto',
                'servico',
            ]);

            $table->integer('quantidade');

            $table->decimal('preco_unitario', 10, 2);

            $table->integer('duracao_minutos')->nullable();

            $table->decimal('subtotal', 16, 2);

            $table->timestamps();

            // Impede a duplicação do mesmo item no agendamento.
            $table->unique([
                'agendamento_id',
                'item_catalogo_id',
            ]);

            $table->index('item_catalogo_id');
        });

        $this->adicionarRestricoes();
    }

    /**
     * Garante a consistência dos itens no PostgreSQL.
     */
    private function adicionarRestricoes(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("
            ALTER TABLE agendamento_itens
            ADD CONSTRAINT agendamento_itens_quantidade_positiva
                CHECK (quantidade > 0),
            ADD CONSTRAINT agendamento_itens_preco_positivo
                CHECK (
                    preco_unitario > 0
                    AND preco_unitario <= 99999999.99
                ),
            ADD CONSTRAINT agendamento_itens_subtotal_valido
                CHECK (subtotal = preco_unitario * quantidade),
            ADD CONSTRAINT agendamento_itens_tipo_consistente
                CHECK (
                    (tipo_item = 'produto'
                        AND duracao_minutos IS NULL)
                    OR
                    (tipo_item = 'servico'
                        AND duracao_minutos IS NOT NULL
                        AND duracao_minutos > 0)
                )
        ");
    }

    /**
     * Remove a tabela de itens dos agendamentos.
     */
    public function down(): void
    {
        Schema::dropIfExists('agendamento_itens');
    }
};