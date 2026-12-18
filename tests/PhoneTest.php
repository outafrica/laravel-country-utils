<?php

namespace Outafrica\CountryUtils\Tests;

use InvalidArgumentException;
use Outafrica\CountryUtils\Countries;
use Outafrica\CountryUtils\Facades\Phone as PhoneFacade;
use Outafrica\CountryUtils\Phone;
use PHPUnit\Framework\Attributes\Test;

class PhoneTest extends TestCase
{
    private function phone(?string $default = null): Phone
    {
        return new Phone(new Countries, $default);
    }

    #[Test]
    public function it_checks_a_number_against_its_country(): void
    {
        $phone = $this->phone();

        $this->assertTrue($phone->isValid('0712345678', 'KE'));
        $this->assertTrue($phone->isValid('+254 712 345678', 'KEN'));
        $this->assertFalse($phone->isValid('071234', 'KE'));
        $this->assertFalse($phone->isValid('not a number', 'KE'));
        $this->assertFalse($phone->isValid('+44 7400 123456', 'KE'), 'A UK number is not a Kenyan one');
        $this->assertTrue($phone->isValid('+44 7400 123456', 'GB'));
    }

    #[Test]
    public function it_formats_a_valid_number_in_each_format(): void
    {
        $phone = $this->phone('KE');

        $this->assertSame('+254 712 345678', $phone->format('0712345678'));
        $this->assertSame('+254712345678', $phone->format('0712345678', null, 'e164'));
        $this->assertSame('0712 345678', $phone->format('0712345678', 'KE', 'NATIONAL'));
        $this->assertSame('tel:+254-712-345678', $phone->format('0712345678', 'KE', 'RFC3966'));
        $this->assertSame('+44 7400 123456', $phone->format('+447400123456'), 'A number with + keeps its own country');
        $this->assertNull($phone->format('071234'));
    }

    #[Test]
    public function it_refuses_a_format_it_does_not_know(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->phone('KE')->format('0712345678', null, 'PRETTY');
    }

    #[Test]
    public function it_tells_the_country_of_an_international_number(): void
    {
        $phone = $this->phone();

        $this->assertSame('KE', $phone->countryOf('+254712345678'));
        $this->assertSame('GB', $phone->countryOf('+44 7400 123456'));
        $this->assertNull($phone->countryOf('0712345678'), 'Without + the country is unknown');
        $this->assertNull($phone->countryOf('+254 1'));
    }

    #[Test]
    public function it_names_the_carrier_a_number_was_given_to(): void
    {
        $phone = $this->phone('KE');

        $this->assertSame('Safaricom', $phone->carrier('0712345678'));
        $this->assertNull($phone->carrier('071234'));
        $this->assertNull($phone->carrier('+254 20 1234567'), 'A landline has no carrier');
    }

    #[Test]
    public function it_tells_a_mobile_number_from_a_landline(): void
    {
        $phone = $this->phone();

        $this->assertTrue($phone->isMobile('0712 345678', 'KE'));
        $this->assertTrue($phone->isMobile('0182 123456', 'KE'));
        $this->assertFalse($phone->isMobile('020 2012345', 'KE'));
        $this->assertFalse($phone->isMobile('0800 223456', 'KE'));
        $this->assertFalse($phone->isMobile('0190 123456', 'KE'));
    }

    #[Test]
    public function a_number_the_data_does_not_know_yet_can_still_have_a_mobile_length(): void
    {
        $phone = $this->phone();

        $this->assertFalse($phone->isValid('0190 123456', 'KE'));
        $this->assertTrue($phone->hasMobileLength('0190 123456', 'KE'));
        $this->assertFalse($phone->hasMobileLength('0712 3456', 'KE'));
        $this->assertFalse($phone->hasMobileLength('+44 7400 123456', 'KE'));
    }

    #[Test]
    public function very_long_text_is_not_read(): void
    {
        $long = '+254712345678'.str_repeat(' ', 300);

        $this->assertFalse($this->phone()->isValid($long, 'KE'));
        $this->assertNull($this->phone()->countryOf($long));
    }

    #[Test]
    public function a_country_must_be_given_or_configured(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('default_country');
        $this->phone()->isValid('0712345678');
    }

    #[Test]
    public function an_unknown_country_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->phone()->isValid('0712345678', 'XYZ');
    }

    #[Test]
    public function the_facade_reads_the_config(): void
    {
        config(['country-utils.default_country' => 'KE', 'country-utils.phone.format' => 'E164']);

        $this->assertSame('+254712345678', PhoneFacade::format('0712345678'));
    }
}
