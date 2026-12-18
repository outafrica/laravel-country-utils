<?php

namespace Outafrica\CountryUtils;

use InvalidArgumentException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone numbers, with Google's libphonenumber. Rust and Go give the same answers.
 */
class Phone
{
    private const FORMATS = [
        'E164' => PhoneNumberFormat::E164,
        'INTERNATIONAL' => PhoneNumberFormat::INTERNATIONAL,
        'NATIONAL' => PhoneNumberFormat::NATIONAL,
        'RFC3966' => PhoneNumberFormat::RFC3966,
    ];

    /** The longest text read as a phone number, as in Google's libphonenumber. */
    private const MAX_LENGTH = 250;

    private readonly PhoneNumberUtil $util;

    public function __construct(
        private readonly Countries $countries,
        private readonly ?string $defaultCountry = null,
        private readonly string $format = 'INTERNATIONAL',
        private readonly string $carrierLocale = 'en',
    ) {
        $this->util = PhoneNumberUtil::getInstance();
    }

    /**
     * Whether the number is a valid number of the country. A number written with a "+" must
     * belong to that country too.
     *
     * @param  string|null  $country  an alpha-2 or alpha-3 code; the default country if null
     */
    public function isValid(string $number, ?string $country = null): bool
    {
        $region = $this->region($country);
        $parsed = $this->parse($number, $region);

        return $parsed !== null && $this->util->isValidNumberForRegion($parsed, $region);
    }

    /**
     * Whether the number is a valid mobile number of the country. Where a country's mobile and
     * landline numbers look alike, as in the United States, a number of either kind counts.
     *
     * @param  string|null  $country  an alpha-2 or alpha-3 code; the default country if null
     */
    public function isMobile(string $number, ?string $country = null): bool
    {
        $region = $this->region($country);
        $parsed = $this->parse($number, $region);

        return $parsed !== null
            && $this->util->isValidNumberForRegion($parsed, $region)
            && in_array($this->util->getNumberType($parsed), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true);
    }

    /**
     * Whether the number has the length of the country's mobile numbers, valid or not. Telcos get
     * new ranges before Google's data has them, so a number that isn't valid but has this length
     * may be a new mobile number: warn the user, don't stop them.
     *
     * @param  string|null  $country  an alpha-2 or alpha-3 code; the default country if null
     */
    public function hasMobileLength(string $number, ?string $country = null): bool
    {
        $region = $this->region($country);
        $parsed = $this->parse($number, $region);
        if ($parsed === null || $parsed->getCountryCode() !== $this->util->getCountryCodeForRegion($region)) {
            return false;
        }
        // A type's lengths are left out when they are the country's general ones; [-1] means none.
        $metadata = $this->util->getMetadataForRegion($region);
        $mobile = $metadata?->getMobile();
        $general = $metadata?->getGeneralDesc();
        if ($mobile === null || $general === null) {
            return false;
        }
        $lengths = $mobile->getPossibleLength() ?: $general->getPossibleLength();
        // A number too short or long to be valid keeps a trunk prefix such as Tanzania's 0, as the
        // parser can't take it off. That prefix is not part of the number's length.
        $significant = $this->util->getNationalSignificantNumber($parsed);
        $prefix = (string) $metadata->getNationalPrefix();
        $length = str_starts_with($prefix, '0') && str_starts_with($significant, $prefix)
            ? strlen($significant) - strlen($prefix)
            : strlen($significant);

        return in_array($length, $lengths, true);
    }

    /**
     * The number written in E164, INTERNATIONAL, NATIONAL or RFC3966 format, or null if it isn't
     * a valid number.
     *
     * @param  string|null  $country  where a number without "+" is from; the default country if null
     * @param  string|null  $format  the configured format if null
     */
    public function format(string $number, ?string $country = null, ?string $format = null): ?string
    {
        $format = strtoupper($format ?? $this->format);
        if (! isset(self::FORMATS[$format])) {
            throw new InvalidArgumentException("Unknown phone format `{$format}`. Use E164, INTERNATIONAL, NATIONAL or RFC3966.");
        }
        $parsed = $this->parse($number, $this->region($country));

        return $parsed !== null && $this->util->isValidNumber($parsed) ? $this->util->format($parsed, self::FORMATS[$format]) : null;
    }

    /**
     * The alpha-2 code of the country a number written with "+" belongs to, or null.
     */
    public function countryOf(string $number): ?string
    {
        $parsed = $this->parse($number, 'ZZ');
        $region = $parsed !== null && $this->util->isValidNumber($parsed) ? $this->util->getRegionCodeForNumber($parsed) : null;

        return $region === null || $region === 'ZZ' || $region === '001' ? null : $region;
    }

    /**
     * The name of the mobile carrier the number was first given to, or null if unknown. People
     * keep their number when they change carrier, so this is a hint, not a fact.
     */
    public function carrier(string $number, ?string $country = null, ?string $locale = null): ?string
    {
        $parsed = $this->parse($number, $this->region($country));
        if ($parsed === null || ! $this->util->isValidNumber($parsed)) {
            return null;
        }
        $name = PhoneNumberToCarrierMapper::getInstance()->getNameForNumber($parsed, $locale ?? $this->carrierLocale);

        return $name === '' ? null : $name;
    }

    private function parse(string $number, string $region): ?PhoneNumber
    {
        if (strlen($number) > self::MAX_LENGTH) {
            return null;
        }
        try {
            return $this->util->parse($number, $region);
        } catch (NumberParseException) {
            return null;
        }
    }

    /**
     * The libphonenumber region for an alpha-2 or alpha-3 code, or the default country.
     */
    private function region(?string $country): string
    {
        $code = strtoupper(trim((string) ($country ?? $this->defaultCountry)));
        if ($code === '') {
            throw new InvalidArgumentException('Give a country, or set country-utils.default_country.');
        }
        $region = strlen($code) === 3 ? $this->countries->find($code)?->iso2 : $code;
        if ($region === null || ! in_array($region, $this->util->getSupportedRegions(), true)) {
            throw new InvalidArgumentException("There is no country with the code `{$code}`.");
        }

        return $region;
    }
}
