<?php

use Outafrica\CountryUtils\Models\Country;

return [

    /*
    | The country used when a phone number or amount is given without one, as an ISO 3166 alpha-2 or
    | alpha-3 code, such as "KE". Null means a country must always be given.
    */
    'default_country' => env('COUNTRY_UTILS_DEFAULT_COUNTRY'),

    'phone' => [
        // How Phone::format() writes numbers: E164, INTERNATIONAL, NATIONAL or RFC3966.
        'format' => 'INTERNATIONAL',

        // The language of carrier names, such as "en".
        'carrier_locale' => 'en',
    ],

    'money' => [
        // How many decimals Money::format() writes. Null means each currency's own, from ISO 4217:
        // 2 for KES and USD, 0 for JPY, 3 for KWD.
        'decimals' => null,

        // Where Money::format() puts the currency code: "before" or "after" the amount.
        'code_position' => 'before',
    ],

    // Where `php artisan country-utils:publish` copies the flags, under public/.
    'flags_path' => 'vendor/country-utils/flags',

    // The table and model that `php artisan country-utils:seed` fills.
    'table' => 'countries',
    'model' => Country::class,

];
