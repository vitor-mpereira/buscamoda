<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

abstract class PostgresTestCase extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshIntegrationDatabase;
    }

    public function refreshDatabase(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== 'buscamoda_test') {
            throw new LogicException('A suíte de integração exige o PostgreSQL dedicado buscamoda_test.');
        }

        $this->refreshIntegrationDatabase();
    }
}
