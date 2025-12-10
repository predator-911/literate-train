<?php

namespace Config;

use CodeIgniter\Config\BaseService;

class Services extends BaseService
{
    public static function routes($getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('routes');
        }

        return new \CodeIgniter\Router\RouteCollection(
            static::locator(),
            config('App')
        );
    }

    public static function exceptions($getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('exceptions');
        }

        return new \CodeIgniter\Debug\Exceptions();
    }
}

