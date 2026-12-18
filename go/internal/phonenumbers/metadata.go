package phonenumbers

import _ "embed"

// laravel-country-utils: only the number and region data, built from Google's data as PHP's
// libphonenumber-for-php ships it by ./cmd/builddata. Carrier names are looked up in
// countryutils itself, and geocoding, time zones and short numbers aren't used.

//go:embed data/countrycode_to_region.xml.gz
var regionData []byte

//go:embed data/metadata.xml.gz
var numberData []byte
