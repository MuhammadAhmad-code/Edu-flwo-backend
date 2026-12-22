<?php

namespace App\Core\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Connection;
use RuntimeException;

final class TestDatabaseGuard
{
    public static function enforce(Application $app): void
    {
        if (! $app->environment('testing')) {
            throw new RuntimeException('Test database guard aborted: APP_ENV must be "testing".');
        }

        if (! is_file($app->basePath('.env.testing'))) {
            throw new RuntimeException('Test database guard aborted: backend/.env.testing file is required.');
        }

        /** @var \Illuminate\Config\Repository $config */
        $config = $app->make('config');

        $default = (string) $config->get('database.default');
        $expectedDriver = (string) $config->get('eduflow.testing_guard.driver', 'mariadb');

        if ($default !== $expectedDriver) {
            throw new RuntimeException(
                sprintf('Test database guard aborted: active connection "%s" is not "%s".', $default, $expectedDriver)
            );
        }

        $connConfig = (array) $config->get("database.connections.{$expectedDriver}", []);
        $host = (string) ($connConfig['host'] ?? '');
        $port = (int) ($connConfig['port'] ?? 0);
        $database = (string) ($connConfig['database'] ?? '');

        $allowedHosts = (array) $config->get('eduflow.testing_guard.allowed_hosts', ['127.0.0.1', 'localhost']);
        $expectedPort = (int) $config->get('eduflow.testing_guard.port', 3306);
        $expectedDatabase = (string) $config->get('eduflow.testing_guard.database', 'eduflow_test');

        if (! in_array($host, $allowedHosts, true)) {
            throw new RuntimeException(
                sprintf('Test database guard aborted: host "%s" is not an allowed XAMPP MariaDB host.', $host)
            );
        }

        if ($port !== $expectedPort) {
            throw new RuntimeException(
                sprintf('Test database guard aborted: port %d is forbidden (must be %d).', $port, $expectedPort)
            );
        }

        if ($database !== $expectedDatabase) {
            throw new RuntimeException(
                sprintf('Test database guard aborted: database "%s" is forbidden (must be "%s").', $database, $expectedDatabase)
            );
        }
    }

    public static function assertConnectionConfig(Connection $connection, Application $app): void
    {
        self::enforce($app);

        /** @var \Illuminate\Config\Repository $config */
        $config = $app->make('config');
        $expectedDriver = (string) $config->get('eduflow.testing_guard.driver', 'mariadb');
        $expectedPort = (int) $config->get('eduflow.testing_guard.port', 3306);
        $expectedDatabase = (string) $config->get('eduflow.testing_guard.database', 'eduflow_test');

        if ($connection->getDriverName() !== $expectedDriver) {
            throw new RuntimeException('Test database guard aborted SQL execution: non-mariadb driver.');
        }

        if ((int) $connection->getConfig('port') !== $expectedPort) {
            throw new RuntimeException('Test database guard aborted SQL execution: invalid port.');
        }

        if ($connection->getDatabaseName() !== $expectedDatabase) {
            throw new RuntimeException('Test database guard aborted SQL execution: invalid database.');
        }
    }
}
