<?php

namespace AnourValar\ConfigHelper\Facades;

use Illuminate\Support\Facades\Facade;

class ConfigHelperFacade extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return \AnourValar\ConfigHelper\ConfigHelper::class;
    }
}
