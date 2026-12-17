package countryutils

import (
	"github.com/nyaruka/phonenumbers"
)

// maxLength is the longest text read as a phone number, as in Google's libphonenumber.
const maxLength = 250

// parse reads the number as written in the region, refusing text longer than maxLength whatever
// it holds, as PHP and Rust do.
func parse(number, region string) (*phonenumbers.PhoneNumber, error) {
	if len(number) > maxLength {
		return nil, phonenumbers.ErrNumTooLong
	}
	return phonenumbers.Parse(number, region)
}

// Format is how FormatPhone writes a number.
type Format int

const (
	International Format = iota // +254 712 345678
	E164                        // +254712345678
	National                    // 0712 345678
	RFC3966                     // tel:+254-712-345678
)

// IsValidPhone reports whether the number is a valid number of the country. A number written with
// "+" must belong to that country too. An empty country means COUNTRY_UTILS_DEFAULT_COUNTRY.
func IsValidPhone(number, country string) (bool, error) {
	region, err := region(country)
	if err != nil {
		return false, err
	}
	parsed, err := parse(number, region)
	return err == nil && phonenumbers.IsValidNumberForRegion(parsed, region), nil
}

// FormatPhone writes the number in the format, or returns "" if it isn't a valid number. The
// country says where a number without "+" is from.
func FormatPhone(number, country string, format Format) (string, error) {
	region, err := region(country)
	if err != nil {
		return "", err
	}
	parsed, err := parse(number, region)
	if err != nil || !phonenumbers.IsValidNumber(parsed) {
		return "", nil
	}
	formats := map[Format]phonenumbers.PhoneNumberFormat{
		International: phonenumbers.INTERNATIONAL,
		E164:          phonenumbers.E164,
		National:      phonenumbers.NATIONAL,
		RFC3966:       phonenumbers.RFC3966,
	}
	return phonenumbers.Format(parsed, formats[format]), nil
}

// CountryOfPhone returns the alpha-2 code of the country a number written with "+" belongs to,
// or "".
func CountryOfPhone(number string) string {
	parsed, err := parse(number, "ZZ")
	if err != nil || !phonenumbers.IsValidNumber(parsed) {
		return ""
	}
	switch region := phonenumbers.GetRegionCodeForNumber(parsed); region {
	case "ZZ", "001":
		return ""
	default:
		return region
	}
}

// Carrier returns the name of the mobile carrier the number was first given to, or "" if
// unknown, in the language of the locale, such as "en". People keep their number when they
// change carrier, so this is a hint, not a fact.
func Carrier(number, country, locale string) (string, error) {
	region, err := region(country)
	if err != nil {
		return "", err
	}
	parsed, err := parse(number, region)
	if err != nil || !phonenumbers.IsValidNumber(parsed) {
		return "", nil
	}
	if locale == "" {
		locale = "en"
	}
	name, err := phonenumbers.GetCarrierForNumber(parsed, locale)
	if err != nil {
		return "", nil
	}
	return name, nil
}

// region returns the libphonenumber region for an alpha-2 or alpha-3 code, or the default
// country.
func region(country string) (string, error) {
	code, err := countryOrDefault(country)
	if err != nil {
		return "", err
	}
	alpha2 := code
	if len(code) == 3 {
		found, ok := Find(code)
		if !ok {
			return "", unknown(code)
		}
		alpha2 = found.ISO2
	}
	if len(alpha2) != 2 || phonenumbers.GetCountryCodeForRegion(alpha2) == 0 {
		return "", unknown(code)
	}
	return alpha2, nil
}
