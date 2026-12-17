<?php

namespace Outafrica\CountryUtils\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, \Outafrica\CountryUtils\Country> all()
 * @method static \Outafrica\CountryUtils\Country|null find(?string $code)
 * @method static \Outafrica\CountryUtils\Country get(string $code)
 *
 * @see \Outafrica\CountryUtils\Countries
 */
class Countries extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Outafrica\CountryUtils\Countries::class;
    }
}
