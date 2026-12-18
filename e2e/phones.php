<?php

// Writes e2e/phones.json from Google's libphonenumber for PHP: for every country, its example
// mobile and fixed-line numbers, written each way, and a number too short to be valid; then the
// numbers below, which show the mobile checks. Rust and Go must give the same answers, from the
// same data (data/phone/). Run: php e2e/phones.php

use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

require __DIR__.'/../vendor/autoload.php';

/** Numbers that show the mobile checks, with why each is here. */
const MORE = [
    ['0712 345678', 'KE'],     // Safaricom
    ['+254 712 345 678', 'KE'],
    ['0110 123456', 'KE'],     // Safaricom
    ['0180 123456', 'KE'],     // Safaricom's 0180 to 0184, from August 2026
    ['0181 123456', 'KE'],
    ['0182 123456', 'KE'],
    ['0183 123456', 'KE'],
    ['0184 123456', 'KE'],
    ['0144 123456', 'KE'],     // Safaricom
    ['0100 123456', 'KE'],     // Airtel
    ['0733 123456', 'KE'],     // Airtel
    ['0135 123456', 'KE'],     // Airtel, since the December 2026 plan
    ['0770 123456', 'KE'],     // Telkom
    ['0121 123456', 'KE'],     // Infura
    ['0190 123456', 'KE'],     // not given to anyone yet: a mobile length, not valid
    ['0109 123456', 'KE'],     // not given to anyone yet
    ['020 2012345', 'KE'],     // a Nairobi landline: valid, not mobile
    ['0800 223456', 'KE'],     // toll-free: valid, not mobile
    ['0712 3456', 'KE'],       // too short
    ['0712 3456789', 'KE'],    // too long
    ['+44 7400 123456', 'KE'], // a UK mobile is not Kenyan
    ['0754 123456', 'TZ'],
    ['0772 123456', 'UG'],
    ['0788 123456', 'RW'],
    ['+1 201 555 0123', 'US'], // fixed line or mobile: the US doesn't tell them apart
];

$util = PhoneNumberUtil::getInstance();
$carriers = PhoneNumberToCarrierMapper::getInstance();

$parse = function (string $number, string $country) use ($util): ?PhoneNumber {
    try {
        return $util->parse($number, $country);
    } catch (Throwable) {
        return null;
    }
};

$case = function (string $number, string $country) use ($util, $carriers, $parse): array {
    $parsed = $parse($number, $country);
    $valid = $parsed !== null && $util->isValidNumberForRegion($parsed, $country);
    // A type's lengths are left out when they are the country's general ones; [-1] means none.
    $meta = $util->getMetadataForRegion($country);
    $lengths = $meta->getMobile()->getPossibleLength() ?: $meta->getGeneralDesc()->getPossibleLength();
    $case = [
        'number' => $number,
        'country' => $country,
        'valid' => $valid,
        'mobile' => $valid && in_array($util->getNumberType($parsed), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true),
        'mobile_length' => $parsed !== null
            && $parsed->getCountryCode() === $util->getCountryCodeForRegion($country)
            && in_array(strlen($util->getNationalSignificantNumber($parsed)), $lengths, true),
    ];
    if ($parsed === null || ! $util->isValidNumber($parsed)) {
        return $case;
    }

    return $case + [
        'e164' => $util->format($parsed, PhoneNumberFormat::E164),
        'international' => $util->format($parsed, PhoneNumberFormat::INTERNATIONAL),
        'national' => $util->format($parsed, PhoneNumberFormat::NATIONAL),
        'rfc3966' => $util->format($parsed, PhoneNumberFormat::RFC3966),
        'country_of' => $util->getRegionCodeForNumber($parsed),
        'carrier' => $carriers->getNameForNumber($parsed, 'en') ?: null,
    ];
};

$countries = json_decode((string) file_get_contents(__DIR__.'/../data/countries.json'), true);
$cases = [];
foreach ($countries as $country) {
    foreach ([PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE] as $type) {
        $example = $util->getExampleNumberForType($country['iso2'], $type);
        if ($example === null) {
            continue;
        }
        $cases[] = $case($util->format($example, PhoneNumberFormat::NATIONAL), $country['iso2']);
        $cases[] = $case($util->format($example, PhoneNumberFormat::E164), $country['iso2']);
    }
    $cases[] = $case('12', $country['iso2']);
}
foreach (MORE as [$number, $country]) {
    $cases[] = $case($number, $country);
}

file_put_contents(__DIR__.'/phones.json', json_encode($cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
echo count($cases)." numbers in e2e/phones.json\n";
