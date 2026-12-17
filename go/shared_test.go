package countryutils

import (
	"encoding/json"
	"os"
	"testing"
)

// The cases in e2e/ that PHP and Rust must pass too.

func readCases(t *testing.T, name string, into any) {
	t.Helper()
	data, err := os.ReadFile("../e2e/" + name)
	if err != nil {
		t.Skip("only the repository has e2e/" + name)
	}
	if err := json.Unmarshal(data, into); err != nil {
		t.Fatal(err)
	}
}

func TestAmountsAreWrittenAsPythonDecimalWritesThem(t *testing.T) {
	var cases []struct {
		Amount   json.RawMessage `json:"amount"`
		Decimals int             `json:"decimals"`
		Expected string          `json:"expected"`
	}
	readCases(t, "amounts.json", &cases)
	for _, c := range cases {
		var got string
		var err error
		var text string
		if json.Unmarshal(c.Amount, &text) == nil {
			got, err = FormatNumber(text, c.Decimals)
		} else {
			var number float64
			if err := json.Unmarshal(c.Amount, &number); err != nil {
				t.Fatal(err)
			}
			got, err = FormatNumber(number, c.Decimals)
		}
		if err != nil || got != c.Expected {
			t.Errorf("%s with %d decimals: %q %v, want %q", c.Amount, c.Decimals, got, err, c.Expected)
		}
	}
}

// Countries whose numbers the Go port writes differently, because its copy of Google's metadata
// is older than PHP's: how it groups their digits, and carriers renamed since. Remove one when the
// port catches up.
var (
	olderFormats  = map[string]bool{"AR": true, "FO": true, "NO": true, "SJ": true}
	olderCarriers = map[string]bool{"AC": true, "BF": true, "GH": true, "RW": true, "TT": true}
)

func TestPhoneNumbersMatchLibphonenumber(t *testing.T) {
	var cases []struct {
		Number        string  `json:"number"`
		Country       string  `json:"country"`
		Valid         bool    `json:"valid"`
		E164          string  `json:"e164"`
		International string  `json:"international"`
		National      string  `json:"national"`
		RFC3966       string  `json:"rfc3966"`
		CountryOf     string  `json:"country_of"`
		Carrier       *string `json:"carrier"`
	}
	readCases(t, "phones.json", &cases)
	for _, c := range cases {
		if valid, err := IsValidPhone(c.Number, c.Country); err != nil || valid != c.Valid {
			t.Errorf("%s in %s: valid %v %v", c.Number, c.Country, valid, err)
		}
		if c.E164 == "" {
			continue
		}
		for format, want := range map[Format]string{E164: c.E164, International: c.International, National: c.National, RFC3966: c.RFC3966} {
			if got, _ := FormatPhone(c.Number, c.Country, format); got != want && !(olderFormats[c.Country] && format != E164) {
				t.Errorf("%s in %s: %q, want %q", c.Number, c.Country, got, want)
			}
		}
		if got := CountryOfPhone(c.E164); got != c.CountryOf {
			t.Errorf("%s: country %q, want %q", c.E164, got, c.CountryOf)
		}
		want := ""
		if c.Carrier != nil {
			want = *c.Carrier
		}
		if got, _ := Carrier(c.Number, c.Country, ""); got != want && !olderCarriers[c.Country] {
			t.Errorf("%s in %s: carrier %q, want %q", c.Number, c.Country, got, want)
		}
	}
}
