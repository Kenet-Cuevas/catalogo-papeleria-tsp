<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use PDO;

abstract class TestCase extends BaseTestCase
{
    private bool $postgresTransactionStarted = false;

    protected function setUpTraits()
    {
        $this->assertIsolatedDatabaseConfiguration();

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() === 'pgsql' && ! $this->usesRefreshDatabase()) {
            DB::beginTransaction();
            $this->postgresTransactionStarted = true;
        }
    }

    protected function tearDown(): void
    {
        if ($this->postgresTransactionStarted && DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    protected function migrateIsolatedTestDatabase(): void
    {
        $this->assertIsolatedDatabaseConfiguration();

        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    protected function migrateIsolatedSqlite(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->migrateIsolatedTestDatabase();
    }

    private function assertIsolatedDatabaseConfiguration(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            $this->assertSame(':memory:', $connection->getDatabaseName());
            $this->assertEmpty($connection->getConfig('url'));
            $this->assertSame('sqlite', $connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME));
            $this->assertSame('', $connection->selectOne('pragma database_list')->file);
            $this->assertSame(1, (int) $connection->selectOne('pragma foreign_keys')->foreign_keys);

            return;
        }

        $this->assertSame('pgsql', $connection->getDriverName());
        $this->assertSame('kicf_development', $connection->getDatabaseName());
        $schema = getenv('DB_SEARCH_PATH');
        $this->assertIsString($schema);
        $this->assertMatchesRegularExpression('/^ecomerce_test_[a-f0-9]{12}$/', (string) $schema);
        $this->assertSame($schema, $connection->selectOne('SELECT current_schema() AS schema')->schema);
        $this->assertSame('pgsql', $connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME));
    }

    private function usesRefreshDatabase(): bool
    {
        return in_array(RefreshDatabase::class, class_uses_recursive(static::class), true);
    }
}
