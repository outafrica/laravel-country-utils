<?php

namespace Outafrica\CountryUtils\Tests;

use InvalidArgumentException;
use Outafrica\CountryUtils\Continent;
use Outafrica\CountryUtils\Countries;
use Outafrica\CountryUtils\Facades\Countries as CountriesFacade;
use Outafrica\CountryUtils\Region;
use PHPUnit\Framework\Attributes\Test;

class CountriesTest extends TestCase
{
    #[Test]
    public function every_country_has_two_unique_codes_a_currency_and_a_flag(): void
    {
        $countries = (new Countries)->all();
        $iso3 = [];

        $this->assertCount(245, $countries);
        foreach ($countries as $iso2 => $country) {
            $this->assertSame($iso2, $country->iso2);
            $this->assertMatchesRegularExpression('/^[A-Z]{2}$/', $country->iso2);
            $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $country->iso3);
            $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $country->currencyCode);
            $this->assertContains($country->currencyDecimals, [0, 2, 3]);
            $this->assertMatchesRegularExpression('/^\+\d{1,3}$/', $country->callingCode);
            $this->assertStringStartsWith($country->callingCode, $country->phoneCode);
            $this->assertFileExists(__DIR__.'/../public/flags/'.$country->flag);
            $this->assertStringStartsWith(strtolower($iso2).'.', $country->flag);
            $iso3[] = $country->iso3;
        }
        $this->assertSame(count($iso3), count(array_unique($iso3)));
        $this->assertCount(245, glob(__DIR__.'/../public/flags/*.svg') ?: [], 'Every flag belongs to a country');
    }

    #[Test]
    public function every_flag_is_an_svg_of_the_same_size_with_nothing_that_runs(): void
    {
        foreach (glob(__DIR__.'/../public/flags/*.svg') ?: [] as $file) {
            $svg = (string) file_get_contents($file);
            $this->assertMatchesRegularExpression('/^<svg [^>]*viewBox="0 0 640 480"/', $svg, basename($file));
            $this->assertDoesNotMatchRegularExpression('/<script|<foreignObject|\son[a-z]+=|(?:xlink:)?href="(?!#)/i', $svg, basename($file));
        }
        $this->assertFileExists(__DIR__.'/../public/flags/LICENSE');
    }

    #[Test]
    public function the_territories_that_phone_numbers_come_from_are_countries_too(): void
    {
        $countries = new Countries;

        foreach (['AC', 'AX', 'GG', 'JE', 'RE', 'TA', 'XK', 'YT'] as $code) {
            $this->assertNotNull($countries->find($code), $code);
        }
        $this->assertSame('XKX', $countries->get('XK')->iso3);
        $this->assertSame('+1-284', $countries->get('VG')->phoneCode);
    }

    #[Test]
    public function each_currency_has_its_iso_4217_decimals(): void
    {
        $countries = new Countries;

        $this->assertSame(0, $countries->get('JP')->currencyDecimals);
        $this->assertSame(3, $countries->get('KW')->currencyDecimals);
        $this->assertSame(2, $countries->get('KE')->currencyDecimals);
        $this->assertSame(0, $countries->decimalsOf(' jpy '));
        $this->assertNull($countries->decimalsOf('CLF'));
        $this->assertSame('EUR', $countries->get('HR')->currencyCode);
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
        $this->assertSame('ke.svg', $kenya->flag);
        $this->assertSame($kenya, $countries->find('ken'));
        $this->assertSame($kenya, $countries->find(' ke '));
        $this->assertSame('Germany', $countries->get('DEU')->name);
        $this->assertSame('de.svg', $countries->get('DE')->flag);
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
        $this->assertSame(url('flags/ke.svg'), CountriesFacade::get('KE')->flagUrl());
    }

    #[Test]
    public function the_facade_lists_a_regions_countries_and_names_a_wrong_region(): void
    {
        $this->assertSame('KE', array_key_first(array_filter(CountriesFacade::inRegion('Eastern Africa'), fn ($country) => $country->iso2 === 'KE')));
        $this->assertSame(['Africa', 'Americas', 'Asia', 'Europe', 'Oceania'], CountriesFacade::continents());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('There is no region called `Sub-Saharan Africa`.');
        CountriesFacade::inRegion('Sub-Saharan Africa');
    }

    #[Test]
    public function the_enums_name_every_continent_and_region_in_the_list(): void
    {
        $countries = new Countries;

        $this->assertSame($countries->continents(), array_map(fn (Continent $c) => $c->value, Continent::cases()));
        $this->assertSame($countries->regions(), array_map(fn (Region $r) => $r->value, Region::cases()));
        foreach ($countries->all() as $country) {
            $this->assertSame($country->continent, Region::from($country->region)->continent()->value, $country->iso2);
        }
        foreach (Continent::cases() as $continent) {
            $this->assertSame($countries->regions($continent->value), array_map(fn (Region $r) => $r->value, $continent->regions()));
        }
    }

    #[Test]
    public function an_enum_finds_the_same_countries_as_its_name(): void
    {
        $countries = new Countries;

        foreach (Continent::cases() as $continent) {
            $this->assertSame($countries->inContinent($continent->value), $countries->inContinent($continent));
            $this->assertSame($countries->regions($continent->value), $countries->regions($continent));
        }
        foreach (Region::cases() as $region) {
            $this->assertSame($countries->inRegion($region->value), $countries->inRegion($region));
        }
        $this->assertArrayHasKey('KE', CountriesFacade::inRegion(Region::EasternAfrica));
        $this->assertSame(Continent::Africa, Region::EasternAfrica->continent());
    }
}
