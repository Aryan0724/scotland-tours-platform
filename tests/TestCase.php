<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Feature tests wipe and rebuild the database. If the config is cached (php artisan optimize),
     * phpunit.xml's in-memory SQLite setting is ignored and the tests would run against the real
     * database, so refuse to start unless the test database is in-memory SQLite.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests refuse to run against the [{$connection}] database. Run `php artisan config:clear` first "
                .'(cached config ignores phpunit.xml), or point the tests at in-memory SQLite.'
            );
        }

        return $app;
    }
}
