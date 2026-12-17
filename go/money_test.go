package countryutils

import (
	"errors"
	"math"
	"testing"
)

func TestFormatMoneyWritesTheCurrencyOfACodeOrACountry(t *testing.T) {
	cases := []struct {
		got  func() (string, error)
		want string
	}{
		{func() (string, error) { return FormatMoney(1000, Money{Currency: "usd", Decimals: 2}) }, "USD 1,000.00"},
		{func() (string, error) { return FormatMoney(2000, Money{Country: "DEU", Decimals: 2}) }, "EUR 2,000.00"},
		{func() (string, error) { return FormatMoney(2000.5, Money{Country: "GB", Decimals: 2, After: true}) }, "2,000.50 GBP"},
		{func() (string, error) { return FormatMoney(1234.5, Money{Currency: "JPY"}) }, "JPY 1,235"},
	}
	for _, c := range cases {
		if got, err := c.got(); err != nil || got != c.want {
			t.Errorf("%q %v, want %q", got, err, c.want)
		}
	}
	if _, err := FormatMoney(10, Money{Country: "XX", Decimals: 2}); !errors.Is(err, ErrUnknownCountry) {
		t.Errorf("%v", err)
	}
	if _, err := FormatMoney(10, Money{Currency: "$", Decimals: 2}); !errors.Is(err, ErrUnknownCurrency) {
		t.Errorf("%v", err)
	}
}

func TestFormatNumberRoundsTheAmountAsWritten(t *testing.T) {
	type label string
	cases := []struct {
		got  func() (string, error)
		want string
	}{
		{func() (string, error) { return FormatNumber(0, 2) }, "0.00"},
		{func() (string, error) { return FormatNumber(1234567.891, 2) }, "1,234,567.89"},
		{func() (string, error) { return FormatNumber(1.005, 2) }, "1.01"},
		{func() (string, error) { return FormatNumber(-2.5, 0) }, "-3"},
		{func() (string, error) { return FormatNumber(999.995, 2) }, "1,000.00"},
		{func() (string, error) { return FormatNumber(-0.001, 2) }, "0.00"},
		{func() (string, error) { return FormatNumber("12345678901234567890.125", 2) }, "12,345,678,901,234,567,890.13"},
		{func() (string, error) { return FormatNumber(label("12345678901234567890.125"), 2) }, "12,345,678,901,234,567,890.13"},
		{func() (string, error) { return FormatNumber(1.5e-7, 8) }, "0.00000015"},
		{func() (string, error) { return FormatNumber(1e21, 0) }, "1,000,000,000,000,000,000,000"},
		{func() (string, error) { return FormatNumber(".5", 0) }, "1"},
		{func() (string, error) { return FormatNumber("7", 3) }, "7.000"},
	}
	for _, c := range cases {
		if got, err := c.got(); err != nil || got != c.want {
			t.Errorf("%q %v, want %q", got, err, c.want)
		}
	}
}

func TestTextThatIsNotANumberIsRefused(t *testing.T) {
	for _, text := range []string{"", "1,000", "abc", "1e", "--1", "NaN", "1e999", "1e+-5"} {
		if _, err := FormatNumber(text, 2); !errors.Is(err, ErrNotANumber) {
			t.Errorf("%q: %v", text, err)
		}
	}
	if _, err := FormatNumber(math.NaN(), 2); !errors.Is(err, ErrNotANumber) {
		t.Error("NaN")
	}
	if _, err := FormatNumber(1, 21); !errors.Is(err, ErrTooManyDecimals) {
		t.Error("21 decimals")
	}
}
