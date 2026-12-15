<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PDO;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Inicializa a aplicação com proteção do banco de testes.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $this->ensureTestingDatabase($app);

        return $app;
    }

    /**
     * Impede testes com uma configuração de banco insegura.
     */
    private function ensureTestingDatabase(Application $app): void
    {
        $config = $app['config'];

        if (
            !$app->environment('testing') ||
            $config->get('database.default') !== 'sqlite' ||
            $config->get('database.connections.sqlite.database') !== ':memory:' ||
            !empty($config->get('database.connections.sqlite.url'))
        ) {
            throw new RuntimeException(
                'Execução bloqueada: ambiente de testes inseguro.'
            );
        }

        $connection = $app['db']->connection();

        if (
            $connection->getDriverName() !== 'sqlite' ||
            $connection->getDatabaseName() !== ':memory:' ||
            $connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite'
        ) {
            throw new RuntimeException(
                'Execução bloqueada: conexão de testes inválida.'
            );
        }
    }
}