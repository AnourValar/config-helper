<?php

namespace AnourValar\ConfigHelper\Tests;

abstract class AbstractSuite extends \Orchestra\Testbench\TestCase
{
    /**
     * Init
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Canonical example config (see README)
        config()->set('example.user_role', [
            'admin' => ['title' => 'Administrator', 'super_user' => true],
            'maintainer' => ['title' => 'Maintainer', 'super_user' => true],
            'moderator' => ['title' => 'Moderator'],
            'user' => ['title' => 'User', 'register_via_form' => true],
        ]);
    }

    protected function getPackageProviders($app)
    {
        return [
            \AnourValar\ConfigHelper\Providers\ConfigHelperServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app)
    {
        return [
            'ConfigHelper' => \AnourValar\ConfigHelper\Facades\ConfigHelperFacade::class,
        ];
    }

    /**
     * Shortcut to a fresh helper instance.
     *
     * @return \AnourValar\ConfigHelper\ConfigHelper
     */
    protected function helper(): \AnourValar\ConfigHelper\ConfigHelper
    {
        return new \AnourValar\ConfigHelper\ConfigHelper();
    }
}
