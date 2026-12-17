<?php

namespace Outafrica\CountryUtils;

use InvalidArgumentException;
use RuntimeException;

/**
 * The countries in data/countries.json. Needs no database.
 */
class Countries
{
    /** @var array<string, Country>|null keyed by alpha-2 code */
    private ?array $countries = null;

    /** @var array<string, string> alpha-3 code => alpha-2 code */
    private array $alpha3 = [];

    /** @var array<string, int> ISO 4217 code => minor units */
    private array $decimals = [];

    public function __construct(private readonly string $path = __DIR__.'/../data/countries.json') {}

    /**
     * Every country, keyed by alpha-2 code, in the order of the list.
     *
     * @return array<string, Country>
     */
    public function all(): array
    {
        return $this->countries ??= $this->load();
    }

    /**
     * The country with this ISO 3166 alpha-2 or alpha-3 code, in any case, or null.
     */
    public function find(?string $code): ?Country
    {
        $code = strtoupper(trim((string) $code));
        $countries = $this->all();

        return match (strlen($code)) {
            2 => $countries[$code] ?? null,
            3 => isset($this->alpha3[$code]) ? $countries[$this->alpha3[$code]] : null,
            default => null,
        };
    }

    /**
     * The country with this code.
     *
     * @throws InvalidArgumentException if there is none
     */
    public function get(string $code): Country
    {
        return $this->find($code) ?? throw new InvalidArgumentException("There is no country with the code `{$code}`.");
    }

    /**
     * The ISO 4217 minor units of a currency that a country in the list uses, such as 0 for
     * "JPY", or null for any other code.
     */
    public function decimalsOf(string $currency): ?int
    {
        $this->all();

        return $this->decimals[strtoupper(trim($currency))] ?? null;
    }

    /**
     * @return array<string, Country>
     */
    private function load(): array
    {
        $json = @file_get_contents($this->path);
        $rows = $json === false ? null : json_decode($json, true);

        if (! is_array($rows)) {
            throw new RuntimeException("Can't read the countries in {$this->path}.");
        }

        $countries = [];
        foreach ($rows as $row) {
            /** @var array{iso2: string, iso3: string, name: string, phone_code: string, calling_code: string, currency_code: string, currency_name: string, currency_decimals: int, flag: string} $row */
            $country = new Country(
                $row['iso2'], $row['iso3'], $row['name'], $row['phone_code'], $row['calling_code'],
                $row['currency_code'], $row['currency_name'], $row['currency_decimals'], $row['flag'],
            );
            $countries[$country->iso2] = $country;
            $this->alpha3[$country->iso3] = $country->iso2;
            $this->decimals[$country->currencyCode] = $country->currencyDecimals;
        }

        return $countries;
    }
}
