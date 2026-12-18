<?php

namespace Outafrica\CountryUtils\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isValid(string $number, ?string $country = null)
 * @method static bool isMobile(string $number, ?string $country = null)
 * @method static bool hasMobileLength(string $number, ?string $country = null)
 * @method static string|null format(string $number, ?string $country = null, ?string $format = null)
 * @method static string|null countryOf(string $number)
 * @method static string|null carrier(string $number, ?string $country = null, ?string $locale = null)
 *
 * @see \Outafrica\CountryUtils\Phone
 */
class Phone extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Outafrica\CountryUtils\Phone::class;
    }
}
