<?php

namespace Outafrica\CountryUtils\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string format(int|float|string $amount, ?string $currency = null, ?string $country = null, ?int $decimals = null, ?string $position = null)
 *
 * @see \Outafrica\CountryUtils\Money
 */
class Money extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Outafrica\CountryUtils\Money::class;
    }
}
