// Package countryutils gives Laravel Go the countries, phone numbers and money amounts of
// laravel-country-utils. The list of countries is the same file Laravel PHP and Rust use, and
// phone numbers and amounts come out the same in all three languages.
package countryutils

import (
	_ "embed"
	"encoding/json"
	"errors"
	"fmt"
	"os"
	"strings"
	"sync"
)

// Country is one country of the shared list.
type Country struct {
	ISO2             string `json:"iso2"`              // ISO 3166-1 alpha-2, such as "KE"
	ISO3             string `json:"iso3"`              // ISO 3166-1 alpha-3, such as "KEN"
	Name             string `json:"name"`              //
	PhoneCode        string `json:"phone_code"`        // with the area code where the calling code is shared, such as "+1-268"
	CallingCode      string `json:"calling_code"`      // the international calling code alone, such as "+1"
	CurrencyCode     string `json:"currency_code"`     // ISO 4217, such as "KES"
	CurrencyName     string `json:"currency_name"`     //
	CurrencyDecimals int    `json:"currency_decimals"` // ISO 4217 minor units: 2 for KES, 0 for JPY, 3 for KWD
	Flag             string `json:"flag"`              // the flag's file name in the package's public/flags, such as "ke.svg"
}

// DefaultCountry is the variable that names the country used when none is given, as in Laravel
// PHP's country-utils.default_country.
const DefaultCountry = "COUNTRY_UTILS_DEFAULT_COUNTRY"

var (
	// ErrNoCountry means no country was given, and COUNTRY_UTILS_DEFAULT_COUNTRY isn't set.
	ErrNoCountry = errors.New("countryutils: give a country, or set " + DefaultCountry)
	// ErrUnknownCountry means the code is not a country's.
	ErrUnknownCountry = errors.New("countryutils: no country has this code")
)

//go:embed countries.json
var countriesJSON []byte

var countries = sync.OnceValue(func() []Country {
	var list []Country
	if err := json.Unmarshal(countriesJSON, &list); err != nil {
		panic("countryutils: countries.json is not valid: " + err.Error())
	}
	return list
})

// All returns every country, in the order of the list. Don't change the slice.
func All() []Country {
	return countries()
}

// Find returns the country with this ISO 3166 alpha-2 or alpha-3 code, in any case.
func Find(code string) (Country, bool) {
	code = strings.ToUpper(strings.TrimSpace(code))
	for _, country := range countries() {
		if (len(code) == 2 && country.ISO2 == code) || (len(code) == 3 && country.ISO3 == code) {
			return country, true
		}
	}
	return Country{}, false
}

// countryOrDefault returns the code given, or the default country's, upper-cased.
func countryOrDefault(country string) (string, error) {
	code := strings.TrimSpace(country)
	if code == "" {
		code = strings.TrimSpace(os.Getenv(DefaultCountry))
	}
	if code == "" {
		return "", ErrNoCountry
	}
	return strings.ToUpper(code), nil
}

func unknown(code string) error {
	return fmt.Errorf("%w: %q", ErrUnknownCountry, code)
}
