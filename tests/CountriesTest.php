<?php

namespace Outafrica\CountryUtils\Tests;

use InvalidArgumentException;
use Outafrica\CountryUtils\Countries;
use Outafrica\CountryUtils\Facades\Countries as CountriesFacade;
use PHPUnit\Framework\Attributes\Test;

class CountriesTest extends TestCase
{
    #[Test]
    public function every_country_has_two_unique_codes_a_currency_and_a_flag(): void
    {
        $countries = (new Countries)->all();
        $iso3 = [];

        $this->assertCount(215, $countries);
        foreach ($countries as $iso2 => $country) {
            $this->assertSame($iso2, $country->iso2);
            $this->assertMatchesRegularExpression('/^[A-Z]{2}$/', $country->iso2);
            $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $country->iso3);
            $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $country->currencyCode);
            $this->assertMatchesRegularExpression('/^\+\d{1,3}$/', $country->callingCode);
            $this->assertStringStartsWith($country->callingCode, $country->phoneCode);
            $this->assertFileExists(__DIR__.'/../public/flags/'.$country->flag);
            $this->assertStringStartsWith(strtolower($iso2).'.', $country->flag);
            $iso3[] = $country->iso3;
        }
        $this->assertSame(count($iso3), count(array_unique($iso3)));
        $this->assertCount(215, glob(__DIR__.'/../public/flags/*') ?: [], 'Every flag belongs to a country');
    }

    #[Test]
    public function it_finds_a_country_by_either_code_in_any_case(): void
    {
        $countries = new Countries;

        $kenya = $countries->get('KE');
        $this->assertSame('KEN', $kenya->iso3);
        $this->assertSame('Kenya', $kenya->name);
        $this->assertSame('+254', $kenya->callingCode);
        $this->assertSame('KES', $kenya->currencyCode);
        $this->assertSame('ke.gif', $kenya->flag);
        $this->assertSame($kenya, $countries->find('ken'));
        $this->assertSame($kenya, $countries->find(' ke '));
        $this->assertSame('Germany', $countries->get('DEU')->name);
        $this->assertSame('de.gif', $countries->get('DE')->flag);
    }

    #[Test]
    public function a_code_that_is_not_a_country_finds_nothing(): void
    {
        $countries = new Countries;

        foreach (['', 'K', 'XX', 'XXX', 'KENY', null, '../KE'] as $code) {
            $this->assertNull($countries->find($code), (string) $code);
        }
        $this->expectException(InvalidArgumentException::class);
        $countries->get('XX');
    }

    #[Test]
    public function a_dialling_code_with_an_area_code_keeps_the_calling_code_apart(): void
    {
        $antigua = (new Countries)->get('AG');

        $this->assertSame('+1-268', $antigua->phoneCode);
        $this->assertSame('+1', $antigua->callingCode);
    }

    #[Test]
    public function the_facade_and_flag_url_use_the_app(): void
    {
        config(['country-utils.flags_path' => '/flags/']);

        $this->assertSame('Kenya', CountriesFacade::get('KE')->name);
        $this->assertSame(url('flags/ke.gif'), CountriesFacade::get('KE')->flagUrl());
    }
}
