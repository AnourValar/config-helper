<?php

namespace AnourValar\ConfigHelper\Tests;

use AnourValar\ConfigHelper\Facades\ConfigHelperFacade;
use AnourValar\ConfigHelper\Providers\ConfigHelperServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ConfigHelperServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'ConfigHelper' => ConfigHelperFacade::class,
        ];
    }

    /**
     * Sample fixture roughly matching the example from the package README.
     */
    protected function sampleRoles(): array
    {
        return [
            'admin' => ['title' => 'Administrator', 'super_user' => true],
            'maintainer' => ['title' => 'Maintainer', 'super_user' => true],
            'moderator' => ['title' => 'Moderator'],
            'user' => ['title' => 'User', 'register_via_form' => true],
        ];
    }
}
