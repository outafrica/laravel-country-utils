<?php

namespace Outafrica\CountryUtils;

/**
 * One country from data/countries.json, the list that PHP, Rust and Go share.
 */
final readonly class Country
{
    public function __construct(
        /** ISO 3166-1 alpha-2, such as "KE". */
        public string $iso2,
        /** ISO 3166-1 alpha-3, such as "KEN". */
        public string $iso3,
        public string $name,
        /** The dialling code, with the area code where the country shares a calling code, such as "+1-268". */
        public string $phoneCode,
        /** The international calling code alone, such as "+1". */
        public string $callingCode,
        /** ISO 4217, such as "KES". */
        public string $currencyCode,
        public string $currencyName,
        /** The currency's ISO 4217 minor units: 2 for KES, 0 for JPY, 3 for KWD. */
        public int $currencyDecimals,
        /** The flag's file name in public/flags, such as "ke.svg". */
        public string $flag,
        /** The UN M49 region: Africa, Americas, Asia, Europe or Oceania. */
        public string $continent,
        /** The most specific UN M49 group, such as "Eastern Africa" or "South America". */
        public string $region,
    ) {}

    /**
     * The flag's URL, once `php artisan country-utils:publish` has copied the flags.
     */
    public function flagUrl(): string
    {
        $path = trim((string) config('country-utils.flags_path', 'vendor/country-utils/flags'), '/');

        return asset($path.'/'.$this->flag);
    }

    /**
     * @return array{iso2: string, iso3: string, name: string, phone_code: string, calling_code: string, currency_code: string, currency_name: string, currency_decimals: int, continent: string, region: string, flag: string}
     */
    public function toArray(): array
    {
        return [
            'iso2' => $this->iso2,
            'iso3' => $this->iso3,
            'name' => $this->name,
            'phone_code' => $this->phoneCode,
            'calling_code' => $this->callingCode,
            'currency_code' => $this->currencyCode,
            'currency_name' => $this->currencyName,
            'currency_decimals' => $this->currencyDecimals,
            'continent' => $this->continent,
            'region' => $this->region,
            'flag' => $this->flag,
        ];
    }
}
