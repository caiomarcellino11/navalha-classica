<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a tabela de produtos e serviços.
     */
    public function up(): void
    {
        Schema::create('catalogo_itens', function (Blueprint $table): void {
            $table->id();

            $table->string('nome', 150);
            $table->text('descricao');

            $table->enum('tipo', ['produto', 'servico']);

            $table->string('categoria', 100);
            $table->decimal('preco', 10, 2);

            $table->enum('status', ['ativo', 'inativo'])
                ->default('ativo');

            $table->integer('duracao_minutos')->nullable();
            $table->integer('estoque')->nullable();

            $table->timestamps();

            // Índices utilizados nas consultas do catálogo.
            $table->index('tipo');
            $table->index('categoria');
            $table->index('status');
            $table->index('preco');
        });

        $this->adicionarRestricoes();
    }

    /**
     * Garante a integridade dos dados no PostgreSQL.
     */
    private function adicionarRestricoes(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE catalogo_itens
            ADD CONSTRAINT catalogo_preco_positivo
                CHECK (preco > 0 AND preco <= 99999999.99),
            ADD CONSTRAINT catalogo_tipo_consistente
                CHECK (
                    (tipo = \'produto\' AND estoque IS NOT NULL
                        AND estoque >= 0 AND duracao_minutos IS NULL)
                    OR
                    (tipo = \'servico\' AND duracao_minutos IS NOT NULL
                        AND duracao_minutos > 0 AND estoque IS NULL)
                )');
    }

    /**
     * Remove a tabela do catálogo.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalogo_itens');
    }
};