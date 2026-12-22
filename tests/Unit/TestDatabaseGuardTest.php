<?php

namespace Tests\Unit;

use App\Core\Support\TestDatabaseGuard;
use PHPUnit\Framework\Attributes\UnitTest;
use RuntimeException;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    #[UnitTest]
    public function test_guard_rejects_development_database_and_standalone_mysql_port(): void
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        // Valid baseline passes
        TestDatabaseGuard::enforce($app);

        // Mutate database to development db
        $app['config']->set('database.connections.mariadb.database', 'eduflow');
        try {
            TestDatabaseGuard::enforce($app);
            $this->fail('Expected RuntimeException for eduflow database.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('eduflow_test', $e->getMessage());
        }

        // Restore database, mutate port to standalone MySQL 3307
        $app['config']->set('database.connections.mariadb.database', 'eduflow_test');
        $app['config']->set('database.connections.mariadb.port', 3307);
        try {
            TestDatabaseGuard::enforce($app);
            $this->fail('Expected RuntimeException for port 3307.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('3306', $e->getMessage());
        }

        // Restore port, mutate driver to mysql
        $app['config']->set('database.connections.mariadb.port', 3306);
        $app['config']->set('database.default', 'mysql');
        try {
            TestDatabaseGuard::enforce($app);
            $this->fail('Expected RuntimeException for mysql driver.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('mariadb', $e->getMessage());
        }
    }
}
