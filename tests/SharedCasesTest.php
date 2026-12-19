<?php

namespace Outafrica\CountryUtils\Tests;

use Outafrica\CountryUtils\Countries;
use Outafrica\CountryUtils\Money;
use Outafrica\CountryUtils\Phone;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * The cases in e2e/ that Rust and Go must pass too.
 */
class SharedCasesTest extends TestCase
{
    #[Test]
    public function amounts_are_written_as_python_decimal_writes_them(): void
    {
        /** @var list<array{amount: string|float|int, decimals: int, expected: string}> $cases */
        $cases = json_decode((string) file_get_contents(__DIR__.'/../e2e/amounts.json'), true);

        foreach ($cases as $case) {
            $this->assertSame($case['expected'], Money::number($case['amount'], $case['decimals']), var_export($case['amount'], true));
        }
    }

    /**
     * e2e/phones.json comes from the newest libphonenumber. Older versions have older phone data,
     * so the lowest-versions CI job leaves this out.
     */
    #[Test]
    #[Group('phone-data')]
    public function phone_numbers_match_libphonenumber(): void
    {
        /** @var list<array{number: string, country: string, valid: bool, mobile: bool, mobile_length: bool, e164?: string, international?: string, national?: string, rfc3966?: string, country_of?: string, carrier?: string|null}> $cases */
        $cases = json_decode((string) file_get_contents(__DIR__.'/../e2e/phones.json'), true);
        $phone = new Phone(new Countries);

        foreach ($cases as $case) {
            $message = "{$case['number']} in {$case['country']}";
            $this->assertSame($case['valid'], $phone->isValid($case['number'], $case['country']), $message);
            $this->assertSame($case['mobile'], $phone->isMobile($case['number'], $case['country']), $message);
            $this->assertSame($case['mobile_length'], $phone->hasMobileLength($case['number'], $case['country']), $message);
            if (! isset($case['e164'])) {
                continue;
            }
            $this->assertSame($case['e164'], $phone->format($case['number'], $case['country'], 'E164'), $message);
            $this->assertSame($case['international'], $phone->format($case['number'], $case['country'], 'INTERNATIONAL'), $message);
            $this->assertSame($case['national'], $phone->format($case['number'], $case['country'], 'NATIONAL'), $message);
            $this->assertSame($case['rfc3966'], $phone->format($case['number'], $case['country'], 'RFC3966'), $message);
            $this->assertSame($case['country_of'], $phone->countryOf($case['e164']), $message);
            $this->assertSame($case['carrier'], $phone->carrier($case['number'], $case['country']), $message);
        }
    }

    #[Test]
    public function continents_and_regions_are_un_m49s(): void
    {
        /** @var list<array{call: string, name?: string, expected?: list<string>, error?: bool, continent?: string, region?: string}> $cases */
        $cases = json_decode((string) file_get_contents(__DIR__.'/../e2e/continents.json'), true);
        $countries = new Countries;

        foreach ($cases as $case) {
            $message = $case['call'].' '.var_export($case['name'] ?? null, true);
            if ($case['call'] === 'country') {
                $country = $countries->get((string) $case['name']);
                $this->assertSame([$case['continent'] ?? '', $case['region'] ?? ''], [$country->continent, $country->region], $message);

                continue;
            }
            try {
                $got = match ($case['call']) {
                    'continents' => $countries->continents(),
                    'regions' => $countries->regions($case['name'] ?? null),
                    'in_continent' => array_keys($countries->inContinent((string) $case['name'])),
                    'in_region' => array_keys($countries->inRegion((string) $case['name'])),
                    default => $this->fail("unknown call {$case['call']}"),
                };
            } catch (\InvalidArgumentException) {
                $this->assertTrue($case['error'] ?? false, $message.' threw');

                continue;
            }
            $this->assertFalse($case['error'] ?? false, $message.' should throw');
            $this->assertSame($case['expected'] ?? null, $got, $message);
        }
    }
}
