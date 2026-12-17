package countryutils

import (
	"errors"
	"fmt"
	"math"
	"reflect"
	"strconv"
	"strings"
)

var (
	// ErrNotANumber means the amount is not a number, or is too large.
	ErrNotANumber = errors.New("countryutils: not a number")
	// ErrUnknownCurrency means the text is not an ISO 4217 currency code.
	ErrUnknownCurrency = errors.New("countryutils: not an ISO 4217 currency code")
	// ErrTooManyDecimals means more than 20 decimals were asked for.
	ErrTooManyDecimals = errors.New("countryutils: decimals must be from 0 to 20")
)

// Money says how FormatMoney writes an amount. With no Currency, the currency of Country is used;
// with neither, that of the COUNTRY_UTILS_DEFAULT_COUNTRY country.
type Money struct {
	Currency string // an ISO 4217 code, such as "USD"
	Country  string // an alpha-2 or alpha-3 code
	// Decimals is 0 to 20, set with Places. Nil means the currency's ISO 4217 minor units, such as
	// 0 for JPY, and 2 for a currency no country in the list uses.
	Decimals *int
	After    bool // put the code after the amount
}

// Places returns n for Money.Decimals, as in Money{Currency: "USD", Decimals: Places(0)}.
func Places(n int) *int {
	return &n
}

// DecimalsOf returns the ISO 4217 minor units of a currency that a country in the list uses, such
// as 0 for "JPY".
func DecimalsOf(currency string) (int, bool) {
	code := strings.ToUpper(strings.TrimSpace(currency))
	for _, country := range countries() {
		if country.CurrencyCode == code {
			return country.CurrencyDecimals, true
		}
	}
	return 0, false
}

// FormatMoney writes the amount, such as "1250.5" or a float, with its currency code, as in
// "KES 1,250.50".
func FormatMoney[A Amount](amount A, money Money) (string, error) {
	code, err := currency(money)
	if err != nil {
		return "", err
	}
	decimals := 2
	if money.Decimals != nil {
		decimals = *money.Decimals
	} else if own, ok := DecimalsOf(code); ok {
		decimals = own
	}
	number, err := FormatNumber(amount, decimals)
	if err != nil {
		return "", err
	}
	if money.After {
		return number + " " + code, nil
	}
	return code + " " + number, nil
}

// Amount is a number, or text such as "1250.5". A float is read the shortest way that reads back
// the same, so 0.1 is "0.1", not 0.1000000000000000055.
type Amount interface {
	~string | ~int | ~int8 | ~int16 | ~int32 | ~int64 | ~uint | ~uint8 | ~uint16 | ~uint32 | ~uint64 | ~float32 | ~float64
}

// FormatNumber rounds the amount half away from zero, and writes it with "," between thousands and
// "." before decimals.
func FormatNumber[A Amount](amount A, decimals int) (string, error) {
	if decimals < 0 || decimals > 20 {
		return "", ErrTooManyDecimals
	}
	text, err := amountText(amount)
	if err != nil {
		return "", err
	}
	negative, whole, fraction, ok := digits(text)
	if !ok {
		return "", fmt.Errorf("%w: %q", ErrNotANumber, text)
	}

	fraction += strings.Repeat("0", max(0, decimals+1-len(fraction)))
	kept := []byte(whole + fraction[:decimals])
	if fraction[decimals] >= '5' {
		kept = increment(kept)
	}
	split := len(kept) - decimals
	whole = strings.TrimLeft(string(kept[:split]), "0")
	if whole == "" {
		whole = "0"
	}
	var grouped strings.Builder
	for i, digit := range whole {
		if i > 0 && (len(whole)-i)%3 == 0 {
			grouped.WriteByte(',')
		}
		grouped.WriteRune(digit)
	}
	result := grouped.String()
	if decimals > 0 {
		result += "." + string(kept[split:])
	}
	if negative && strings.Trim(result, "0.,") != "" {
		result = "-" + result
	}
	return result, nil
}

func amountText[A Amount](amount A) (string, error) {
	value := reflect.ValueOf(amount)
	switch value.Kind() {
	case reflect.String:
		return strings.TrimSpace(value.String()), nil
	case reflect.Float32:
		return floatText(value.Float(), 32)
	case reflect.Float64:
		return floatText(value.Float(), 64)
	default:
		return fmt.Sprint(amount), nil
	}
}

func floatText(value float64, bits int) (string, error) {
	if math.IsNaN(value) || math.IsInf(value, 0) {
		return "", fmt.Errorf("%w: %v", ErrNotANumber, value)
	}
	return strconv.FormatFloat(value, 'f', -1, bits), nil
}

// digits splits text such as "-1.5e3" into its sign, whole digits and decimal digits.
func digits(text string) (negative bool, whole, fraction string, ok bool) {
	rest := text
	if strings.HasPrefix(rest, "-") || strings.HasPrefix(rest, "+") {
		negative, rest = rest[0] == '-', rest[1:]
	}
	exponent := 0
	if at := strings.IndexAny(rest, "eE"); at >= 0 {
		power := rest[at+1:]
		unsigned := strings.TrimLeft(power, "+-")
		if unsigned == "" || len(unsigned) > 6 || len(power)-len(unsigned) > 1 || !allDigits(unsigned) {
			return false, "", "", false
		}
		exponent, _ = strconv.Atoi(power)
		rest = rest[:at]
	}
	whole, fraction, _ = strings.Cut(rest, ".")
	if (whole == "" && fraction == "") || !allDigits(whole) || !allDigits(fraction) {
		return false, "", "", false
	}
	all := whole + fraction
	point := len(whole) + exponent
	if point > 400 || point < -400 {
		return false, "", "", false
	}
	if point <= 0 {
		return negative, "0", strings.Repeat("0", -point) + all, true
	}
	all += strings.Repeat("0", max(0, point-len(all)))
	return negative, all[:point], all[point:], true
}

func allDigits(text string) bool {
	for _, c := range text {
		if c < '0' || c > '9' {
			return false
		}
	}
	return true
}

func increment(digits []byte) []byte {
	for i := len(digits) - 1; i >= 0; i-- {
		if digits[i] != '9' {
			digits[i]++
			return digits
		}
		digits[i] = '0'
	}
	return append([]byte{'1'}, digits...)
}

func currency(money Money) (string, error) {
	if money.Currency != "" {
		code := strings.ToUpper(strings.TrimSpace(money.Currency))
		if len(code) != 3 || strings.Trim(code, "ABCDEFGHIJKLMNOPQRSTUVWXYZ") != "" {
			return "", fmt.Errorf("%w: %q", ErrUnknownCurrency, money.Currency)
		}
		return code, nil
	}
	code, err := countryOrDefault(money.Country)
	if err != nil {
		return "", err
	}
	country, ok := Find(code)
	if !ok {
		return "", unknown(code)
	}
	return country.CurrencyCode, nil
}
