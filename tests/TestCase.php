<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Tests;

use Fperdomo\LaravelAgi\AgiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AgiServiceProvider::class];
    }
}
