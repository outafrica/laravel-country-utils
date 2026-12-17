<?php

namespace Outafrica\CountryUtils;

use InvalidArgumentException;

/**
 * Money amounts written with their ISO 4217 currency code, such as "KES 1,250.50". Rust and Go
 * write the same text.
 */
class Money
{
    public function __construct(
        private readonly Countries $countries,
        private readonly ?string $defaultCountry = null,
        private readonly ?int $decimals = null,
        private readonly string $codePosition = 'before',
    ) {}

    /**
     * Writes the amount with thousands separators, rounded half away from zero, and its currency code.
     *
     * @param  int|float|string  $amount  a number, or a numeric string such as "1250.5"
     * @param  string|null  $currency  an ISO 4217 code; if null, the currency of $country
     * @param  string|null  $country  an alpha-2 or alpha-3 code; the default country if both are null
     * @param  int|null  $decimals  0 to 20; if null, the configured number, or else the currency's
     *                              ISO 4217 minor units, such as 0 for JPY, and 2 for a currency
     *                              no country in the list uses
     * @param  string|null  $position  "before" or "after"; the configured position if null
     */
    public function format(int|float|string $amount, ?string $currency = null, ?string $country = null, ?int $decimals = null, ?string $position = null): string
    {
        $code = $this->currency($currency, $country);
        $decimals ??= $this->decimals ?? $this->countries->decimalsOf($code) ?? 2;
        $position ??= $this->codePosition;
        if ($decimals < 0 || $decimals > 20) {
            throw new InvalidArgumentException('Decimals must be from 0 to 20.');
        }
        if ($position !== 'before' && $position !== 'after') {
            throw new InvalidArgumentException('The code position must be "before" or "after".');
        }
        $number = self::number($amount, $decimals);

        return $position === 'after' ? "{$number} {$code}" : "{$code} {$number}";
    }

    /**
     * The amount rounded half away from zero, with "," between thousands and "." before decimals.
     */
    public static function number(int|float|string $amount, int $decimals = 2): string
    {
        [$negative, $whole, $fraction] = self::digits($amount);

        $fraction = str_pad($fraction, $decimals + 1, '0');
        $kept = $whole.substr($fraction, 0, $decimals);
        if ($fraction[$decimals] >= '5') {
            $kept = self::increment($kept);
        }
        $whole = substr($kept, 0, strlen($kept) - $decimals);
        $whole = ltrim($whole, '0') === '' ? '0' : ltrim($whole, '0');
        $fraction = substr($kept, strlen($kept) - $decimals);
        $grouped = strrev(implode(',', str_split(strrev($whole), 3)));
        $text = $decimals > 0 ? "{$grouped}.{$fraction}" : $grouped;

        return $negative && trim($text, '0.,') !== '' ? "-{$text}" : $text;
    }

    private function currency(?string $currency, ?string $country): string
    {
        if ($currency !== null) {
            $code = strtoupper(trim($currency));
            if (preg_match('/^[A-Z]{3}$/', $code) !== 1) {
                throw new InvalidArgumentException("`{$currency}` is not an ISO 4217 currency code.");
            }

            return $code;
        }
        $country ??= $this->defaultCountry;
        if ($country === null || trim($country) === '') {
            throw new InvalidArgumentException('Give a currency or a country, or set country-utils.default_country.');
        }

        return $this->countries->get($country)->currencyCode;
    }

    /**
     * The sign, whole digits and decimal digits of the amount as written. A float is written the
     * shortest way that reads back the same, so 0.1 is "0.1", not 0.1000000000000000055.
     *
     * @return array{bool, string, string}
     */
    private static function digits(int|float|string $amount): array
    {
        if (is_float($amount) && ! is_finite($amount)) {
            throw new InvalidArgumentException('The amount must be a finite number.');
        }
        $text = is_string($amount) ? trim($amount) : (is_float($amount) ? self::shortest($amount) : (string) $amount);
        if (preg_match('/^([+-]?)(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/', $text, $m) !== 1 || ($m[2] === '' && ($m[3] ?? '') === '')) {
            throw new InvalidArgumentException("`{$text}` is not a number.");
        }
        $digits = $m[2].($m[3] ?? '');
        $point = strlen($m[2]) + (int) ($m[4] ?? 0);
        if ($point > 400 || $point < -400) {
            throw new InvalidArgumentException("`{$text}` is too large or too small.");
        }
        if ($point <= 0) {
            return [$m[1] === '-', '0', str_repeat('0', -$point).$digits];
        }
        $digits = str_pad($digits, $point, '0');

        return [$m[1] === '-', substr($digits, 0, $point), substr($digits, $point)];
    }

    private static function shortest(float $amount): string
    {
        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        try {
            return var_export($amount, true);
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }

    private static function increment(string $digits): string
    {
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            if ($digits[$i] !== '9') {
                return substr($digits, 0, $i).((int) $digits[$i] + 1).str_repeat('0', strlen($digits) - $i - 1);
            }
        }

        return '1'.str_repeat('0', strlen($digits));
    }
}
