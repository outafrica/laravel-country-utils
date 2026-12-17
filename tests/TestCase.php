<?php

namespace Outafrica\CountryUtils\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Outafrica\CountryUtils\CountryUtilsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [CountryUtilsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
    }
}
