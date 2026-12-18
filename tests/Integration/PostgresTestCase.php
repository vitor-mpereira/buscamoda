<?php

namespace Tests\Integration;

use App\Models\User;
use App\Modules\Identity\Actions\ManageCatalogAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

abstract class PostgresTestCase extends TestCase
{
    protected function signInSubscriber(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'fixture-admin@example.test', 'password' => 'senha-ficticia-de-teste']);
        $admin->forceFill(['role' => 'admin'])->save();
        $member = User::create(['name' => 'Assinante', 'email' => 'fixture-member@example.test', 'password' => 'senha-ficticia-de-teste']);
        $member->markEmailAsVerified();
        app(ManageCatalogAccess::class)->grant($admin, $member, now()->subDay(), now()->addYear(), 'Acesso para teste');
        $this->actingAs($member);
    }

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
