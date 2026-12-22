<?php

namespace App\Providers;

use App\Core\Support\TestDatabaseGuard;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->isTestingRuntime()) {
            TestDatabaseGuard::enforce($this->app);

            $this->app->resolving('db', function ($db): void {
                $db->beforeExecuting(function (string $query, array $bindings, Connection $connection): void {
                    TestDatabaseGuard::assertConnectionConfig($connection, $this->app);
                });
            });
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    private function isTestingRuntime(): bool
    {
        return $this->app->runningUnitTests()
            || defined('PHPUNIT_COMPOSER_INSTALL')
            || ($_SERVER['APP_ENV'] ?? '') === 'testing';
    }
}
