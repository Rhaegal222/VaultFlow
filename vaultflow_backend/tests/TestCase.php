<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function refreshApplication(): void
    {
        parent::refreshApplication();
        $connection = $this->app['config']->get('database.default');
        $database = $this->app['config']->get('database.connections.pgsql.database');
        $url = $this->app['config']->get('database.connections.pgsql.url');
        if ($connection !== 'pgsql' || $database !== 'vaultflow_test' || ! empty($url)) {
            throw new \RuntimeException('Tests require a dedicated PostgreSQL vaultflow_test database without DB_URL.');
        }
    }
}
