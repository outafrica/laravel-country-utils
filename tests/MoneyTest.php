<?php

namespace Outafrica\CountryUtils\Tests;

use InvalidArgumentException;
use Outafrica\CountryUtils\Countries;
use Outafrica\CountryUtils\Facades\Money as MoneyFacade;
use Outafrica\CountryUtils\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MoneyTest extends TestCase
{
    private function money(?string $default = null): Money
    {
        return new Money(new Countries, $default);
    }

    #[Test]
    public function it_writes_the_currency_of_a_code_or_a_country(): void
    {
        $money = $this->money('KE');

        $this->assertSame('USD 1,000.00', $money->format(1000, 'usd'));
        $this->assertSame('KES 2,000.00', $money->format(2000));
        $this->assertSame('EUR 2,000.00', $money->format(2000, null, 'DEU'));
        $this->assertSame('2,000.50 GBP', $money->format(2000.5, null, 'GB', null, 'after'));
        $this->assertSame('JPY 1,235', $money->format(1234.5, 'JPY', null, 0));
    }

    #[Test]
    public function an_unknown_country_is_refused_instead_of_writing_no_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->money()->format(10, null, 'XX');
    }

    #[Test]
    public function a_currency_or_country_must_be_given_or_configured(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->money()->format(10);
    }

    #[Test]
    public function a_currency_must_be_three_letters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->money()->format(10, '$');
    }

    /**
     * @return array<string, array{int|float|string, int, string}>
     */
    public static function amounts(): array
    {
        return [
            'zero' => [0, 2, '0.00'],
            'thousands' => [1234567.891, 2, '1,234,567.89'],
            'half up as written' => [1.005, 2, '1.01'],
            'half away from zero' => [-2.5, 0, '-3'],
            'carry into a new digit' => [999.995, 2, '1,000.00'],
            'negative that rounds to zero' => [-0.001, 2, '0.00'],
            'string keeps every digit' => ['12345678901234567890.125', 2, '12,345,678,901,234,567,890.13'],
            'exponent' => [1.5e-7, 8, '0.00000015'],
            'large float' => [1e21, 0, '1,000,000,000,000,000,000,000'],
            'no whole digits' => ['.5', 0, '1'],
            'more decimals than given' => ['7', 3, '7.000'],
        ];
    }

    #[Test]
    #[DataProvider('amounts')]
    public function it_rounds_the_amount_as_written(int|float|string $amount, int $decimals, string $expected): void
    {
        $this->assertSame($expected, Money::number($amount, $decimals));
    }

    #[Test]
    public function text_that_is_not_a_number_is_refused(): void
    {
        foreach (['', '1,000', 'abc', '1e', '--1', 'NaN', '1e999'] as $text) {
            try {
                Money::number($text);
                $this->fail("{$text} was accepted");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function the_facade_reads_the_config(): void
    {
        config(['country-utils.default_country' => 'NG', 'country-utils.money.decimals' => 1, 'country-utils.money.code_position' => 'after']);

        $this->assertSame('1,500.5 NGN', MoneyFacade::format(1500.46));
    }
}
