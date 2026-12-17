<?php

// Writes e2e/phones.json from Google's libphonenumber for PHP, the reference port: for every
// country, its example mobile and fixed-line numbers, written each way, and a number too short to
// be valid. Rust and Go must give the same answers. Run: php e2e/phones.php

use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

require __DIR__.'/../vendor/autoload.php';

$util = PhoneNumberUtil::getInstance();
$carriers = PhoneNumberToCarrierMapper::getInstance();
$countries = json_decode((string) file_get_contents(__DIR__.'/../data/countries.json'), true);
$cases = [];

foreach ($countries as $country) {
    foreach ([PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE] as $type) {
        $example = $util->getExampleNumberForType($country['iso2'], $type);
        if ($example === null) {
            continue;
        }
        $national = $util->format($example, PhoneNumberFormat::NATIONAL);
        foreach ([$national, $util->format($example, PhoneNumberFormat::E164)] as $number) {
            $cases[] = [
                'number' => $number,
                'country' => $country['iso2'],
                'valid' => $util->isValidNumberForRegion($example, $country['iso2']),
                'e164' => $util->format($example, PhoneNumberFormat::E164),
                'international' => $util->format($example, PhoneNumberFormat::INTERNATIONAL),
                'national' => $national,
                'rfc3966' => $util->format($example, PhoneNumberFormat::RFC3966),
                'country_of' => $util->getRegionCodeForNumber($example),
                'carrier' => $carriers->getNameForNumber($example, 'en') ?: null,
            ];
        }
    }
    $cases[] = ['number' => '12', 'country' => $country['iso2'], 'valid' => false];
}

file_put_contents(__DIR__.'/phones.json', json_encode($cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
echo count($cases)." numbers in e2e/phones.json\n";
