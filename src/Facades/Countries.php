<?php

namespace Outafrica\CountryUtils\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, \Outafrica\CountryUtils\Country> all()
 * @method static \Outafrica\CountryUtils\Country|null find(?string $code)
 * @method static \Outafrica\CountryUtils\Country get(string $code)
 * @method static list<string> continents()
 * @method static list<string> regions(?string $continent = null)
 * @method static array<string, \Outafrica\CountryUtils\Country> inContinent(string $continent)
 * @method static array<string, \Outafrica\CountryUtils\Country> inRegion(string $region)
 * @method static int|null decimalsOf(string $currency)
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
