<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests;

use App\Models\User;
use EQ\Laravel\Ecommerce\Checkout\CheckoutServiceProvider;
use EQ\Laravel\Ecommerce\EcommerceServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;

use function Orchestra\Testbench\default_migration_path;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            EcommerceServiceProvider::class,
            CheckoutServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
    }

    /**
     * Testbench users table, then the laravel-ecommerce migrations in their publish order.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(default_migration_path());
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
    }
}
