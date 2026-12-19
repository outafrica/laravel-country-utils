<?php

namespace Outafrica\CountryUtils\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A row of the table that `php artisan country-utils:seed` fills, for apps that want to join or
 * reference countries in the database.
 *
 * @property int $id
 * @property string $iso2
 * @property string $iso3
 * @property string $name
 * @property string $phone_code
 * @property string $calling_code
 * @property string $currency_code
 * @property string $currency_name
 * @property int $currency_decimals
 * @property string|null $continent
 * @property string|null $region
 * @property string $flag
 */
class Country extends Model
{
    protected $fillable = ['iso2', 'iso3', 'name', 'phone_code', 'calling_code', 'currency_code', 'currency_name', 'currency_decimals', 'continent', 'region', 'flag'];

    public function getTable(): string
    {
        return (string) config('country-utils.table', 'countries');
    }

    /**
     * The flag's URL, once `php artisan country-utils:publish` has copied the flags.
     */
    public function flagUrl(): string
    {
        return asset(trim((string) config('country-utils.flags_path', 'vendor/country-utils/flags'), '/').'/'.$this->flag);
    }
}
