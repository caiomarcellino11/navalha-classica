<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    /**
     * Garante que os testes utilizem SQLite em memória.
     */
    public function test_database_isolation(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame('sqlite', config('database.default'));

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $connection = DB::connection();

        $this->assertSame('sqlite', $connection->getDriverName());

        $this->assertSame(':memory:', $connection->getDatabaseName());

        $this->assertSame(
            'sqlite',
            $connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME)
        );

        $databases = $connection->select('PRAGMA database_list');

        $this->assertSame('', $databases[0]->file);
    }
}