<?php

/*
 * Writes the phone data of the PHP package giggsey/libphonenumber-for-php back out in the format of
 * Google's libphonenumber, so the Go and Rust libraries answer from the same data as PHP:
 *
 *   data/phone/PhoneNumberMetadata.xml     every territory's rules
 *   data/phone/carriers.txt                carrier names, as "language|prefix|name" lines
 *   data/phone/VERSION                     the PHP package's version
 *
 * Run it from the repository root after composer installs a new version: php .github/phone-data.php
 * CI runs it too and fails if the files it writes differ from the ones committed.
 */

declare(strict_types=1);

use libphonenumber\NumberFormat;
use libphonenumber\PhoneMetadata;
use libphonenumber\PhoneNumberDesc;
use libphonenumber\PhoneNumberUtil;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$out = $root.'/data/phone';
$package = $root.'/vendor/giggsey/libphonenumber-for-php';

/** The number types in the order of Google's file. */
const TYPES = [
    'noInternationalDialling' => 'getNoInternationalDialling',
    'fixedLine' => 'getFixedLine',
    'mobile' => 'getMobile',
    'pager' => 'getPager',
    'tollFree' => 'getTollFree',
    'premiumRate' => 'getPremiumRate',
    'sharedCost' => 'getSharedCost',
    'personalNumber' => 'getPersonalNumber',
    'voip' => 'getVoip',
    'uan' => 'getUan',
    'voicemail' => 'getVoicemail',
];

function attr(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function text(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
}

/** @param list<int> $lengths */
function lengths(array $lengths): string
{
    return implode(',', $lengths);
}

/**
 * A number type of the territory, or '' when the territory has no numbers of that type. A type
 * whose lengths are left out has the general description's lengths, as in Google's built data.
 */
function desc(string $name, ?PhoneNumberDesc $desc, PhoneNumberDesc $general): string
{
    if ($desc === null || ! $desc->hasNationalNumberPattern() || $desc->getPossibleLength() === [-1]) {
        return '';
    }
    $national = $desc->getPossibleLength() ?: $general->getPossibleLength();
    $local = $desc->getPossibleLengthLocalOnly();
    $xml = "      <{$name}>\n";
    $xml .= '        <possibleLengths national="'.lengths($national).'"'.($local ? ' localOnly="'.lengths($local).'"' : '')."/>\n";
    if ($desc->hasExampleNumber()) {
        $xml .= '        <exampleNumber>'.text($desc->getExampleNumber())."</exampleNumber>\n";
    }
    $xml .= '        <nationalNumberPattern>'.text($desc->getNationalNumberPattern())."</nationalNumberPattern>\n";

    return $xml."      </{$name}>\n";
}

/** Whether the two formats are the national and international forms of one numberFormat. */
function sameFormat(NumberFormat $national, NumberFormat $intl): bool
{
    return $national->getPattern() === $intl->getPattern()
        && $national->leadingDigitPatterns() === $intl->leadingDigitPatterns();
}

/**
 * The territory's formats. Google's builder keeps the international formats only when at least one
 * is written out, and then has one per national format unless it says "NA"; so each national
 * format is matched, in order, with its international one.
 */
function formats(PhoneMetadata $meta): string
{
    $national = $meta->numberFormats();
    if ($national === []) {
        return '';
    }
    $intl = $meta->intlNumberFormats();
    $next = 0;
    $xml = "      <availableFormats>\n";
    foreach ($national as $format) {
        $attrs = ' pattern="'.attr($format->getPattern()).'"';
        if ($format->hasNationalPrefixFormattingRule() && $format->getNationalPrefixFormattingRule() !== '') {
            $attrs .= ' nationalPrefixFormattingRule="'.attr($format->getNationalPrefixFormattingRule()).'"';
        }
        if ($format->getNationalPrefixOptionalWhenFormatting()) {
            $attrs .= ' nationalPrefixOptionalWhenFormatting="true"';
        }
        if ($format->hasDomesticCarrierCodeFormattingRule() && $format->getDomesticCarrierCodeFormattingRule() !== '') {
            $attrs .= ' carrierCodeFormattingRule="'.attr($format->getDomesticCarrierCodeFormattingRule()).'"';
        }
        $xml .= "        <numberFormat{$attrs}>\n";
        foreach ($format->leadingDigitPatterns() as $digits) {
            $xml .= '          <leadingDigits>'.text($digits)."</leadingDigits>\n";
        }
        $xml .= '          <format>'.text($format->getFormat())."</format>\n";
        if ($intl !== []) {
            if (isset($intl[$next]) && sameFormat($format, $intl[$next])) {
                $xml .= '          <intlFormat>'.text($intl[$next]->getFormat())."</intlFormat>\n";
                $next++;
            } else {
                $xml .= "          <intlFormat>NA</intlFormat>\n";
            }
        }
        $xml .= "        </numberFormat>\n";
    }
    if ($next !== count($intl)) {
        throw new RuntimeException("{$meta->getId()} {$meta->getCountryCode()}: an international format matches no national format");
    }

    return $xml."      </availableFormats>\n";
}

function territory(PhoneMetadata $meta): string
{
    $attrs = ['id' => $meta->getId(), 'countryCode' => (string) $meta->getCountryCode()];
    if ($meta->isMainCountryForCode()) {
        $attrs['mainCountryForCode'] = 'true';
    }
    if ($meta->hasLeadingDigits()) {
        $attrs['leadingDigits'] = $meta->getLeadingDigits();
    }
    if ($meta->getInternationalPrefix() !== null) {
        $attrs['internationalPrefix'] = $meta->getInternationalPrefix();
    }
    if ($meta->hasPreferredInternationalPrefix()) {
        $attrs['preferredInternationalPrefix'] = $meta->getPreferredInternationalPrefix();
    }
    if ($meta->hasNationalPrefix()) {
        $attrs['nationalPrefix'] = $meta->getNationalPrefix();
    }
    // Left out when it is the national prefix, as in Google's file: the Rust port's parser takes
    // one written out as a carrier code.
    if ($meta->hasNationalPrefixForParsing() && $meta->getNationalPrefixForParsing() !== $meta->getNationalPrefix()) {
        $attrs['nationalPrefixForParsing'] = $meta->getNationalPrefixForParsing();
    }
    if ($meta->getNationalPrefixTransformRule() !== null) {
        $attrs['nationalPrefixTransformRule'] = $meta->getNationalPrefixTransformRule();
    }
    if ($meta->hasPreferredExtnPrefix()) {
        $attrs['preferredExtnPrefix'] = $meta->getPreferredExtnPrefix();
    }
    if ($meta->isMobileNumberPortableRegion()) {
        $attrs['mobileNumberPortableRegion'] = 'true';
    }
    $xml = '    <territory';
    foreach ($attrs as $name => $value) {
        $xml .= " {$name}=\"".attr($value).'"';
    }
    $xml .= ">\n";
    $xml .= formats($meta);
    $general = $meta->getGeneralDesc();
    $xml .= "      <generalDesc>\n        <nationalNumberPattern>".text($general->getNationalNumberPattern())."</nationalNumberPattern>\n      </generalDesc>\n";
    foreach (TYPES as $name => $getter) {
        $xml .= desc($name, $meta->{$getter}(), $general);
    }

    return $xml."    </territory>\n";
}

$util = PhoneNumberUtil::getInstance();
$territories = [];
foreach ($util->getSupportedRegions() as $region) {
    $territories[] = $util->getMetadataForRegion($region);
}
foreach ($util->getSupportedGlobalNetworkCallingCodes() as $code) {
    $territories[] = $util->getMetadataForNonGeographicalRegion($code);
}
// Google's order: by calling code, the main country of a shared code first, then by id.
usort($territories, fn (PhoneMetadata $a, PhoneMetadata $b) => [$a->getCountryCode(), ! $a->isMainCountryForCode(), $a->getId()] <=> [$b->getCountryCode(), ! $b->isMainCountryForCode(), $b->getId()]);

// No XML declaration: Google's file has none, and the Rust port's loader refuses one.
$xml = "<!-- Google's libphonenumber data, Apache License 2.0, written from giggsey/libphonenumber-for-php by .github/phone-data.php. Do not edit. -->\n";
$xml .= "<phoneNumberMetadata>\n  <territories>\n";
foreach ($territories as $meta) {
    $xml .= territory($meta);
}
$xml .= "  </territories>\n</phoneNumberMetadata>\n";

@mkdir($out, 0o755, true);
file_put_contents($out.'/PhoneNumberMetadata.xml', $xml);

// One line per prefix, by language and then prefix, as PHP looks them up: the longest prefix of
// the calling code and national number that has a name, in the language's file for the code.
$lines = [];
foreach (glob($package.'/src/carrier/data/*/*.php') as $file) {
    $lang = basename(dirname($file));
    $class = 'libphonenumber\\carrier\\data\\'.$lang.'\\'.basename($file, '.php');
    foreach ($class::DATA as $prefix => $name) {
        if (str_contains($name, "\n") || str_contains($name, '|')) {
            throw new RuntimeException("{$lang} {$prefix}: a carrier name with | or a line break");
        }
        $lines[] = [$lang, (string) $prefix, $name];
    }
}
usort($lines, fn (array $a, array $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
file_put_contents($out.'/carriers.txt', implode('', array_map(fn (array $line) => implode('|', $line)."\n", $lines)));

$installed = json_decode((string) file_get_contents($root.'/vendor/composer/installed.json'), true);
$version = null;
foreach ($installed['packages'] ?? $installed as $p) {
    if ($p['name'] === 'giggsey/libphonenumber-for-php') {
        $version = ltrim($p['version'], 'v');
    }
}
if ($version === null) {
    throw new RuntimeException('giggsey/libphonenumber-for-php is not installed');
}
file_put_contents($out.'/VERSION', $version."\n");
copy($package.'/LICENSE', $out.'/LICENSE');

fwrite(STDERR, sprintf("%d territories and %d carrier prefixes from libphonenumber-for-php %s\n", count($territories), count($lines), $version));
