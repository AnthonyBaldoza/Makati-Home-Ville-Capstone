<?php

namespace Tests;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase wipes every table (migrate:fresh) before the tests run.
     * This guard stops that from ever happening on the real database: if the
     * tests are not pointed at mhv_test, they refuse to start.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($database !== 'mhv_test') {
            throw new RuntimeException(
                "Refusing to run tests on database [{$database}]. Create the mhv_test database "
                .'and copy .env.testing.example to .env.testing (see README, "Running the tests").'
            );
        }

        return $app;
    }
}