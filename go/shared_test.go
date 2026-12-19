package countryutils

import (
	"encoding/json"
	"os"
	"slices"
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

func TestPhoneNumbersMatchLibphonenumber(t *testing.T) {
	var cases []struct {
		Number        string  `json:"number"`
		Country       string  `json:"country"`
		Valid         bool    `json:"valid"`
		Mobile        bool    `json:"mobile"`
		MobileLength  bool    `json:"mobile_length"`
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
		if mobile, err := IsMobilePhone(c.Number, c.Country); err != nil || mobile != c.Mobile {
			t.Errorf("%s in %s: mobile %v %v", c.Number, c.Country, mobile, err)
		}
		if length, err := HasMobilePhoneLength(c.Number, c.Country); err != nil || length != c.MobileLength {
			t.Errorf("%s in %s: mobile length %v %v", c.Number, c.Country, length, err)
		}
		if c.E164 == "" {
			continue
		}
		for format, want := range map[Format]string{E164: c.E164, International: c.International, National: c.National, RFC3966: c.RFC3966} {
			if got, _ := FormatPhone(c.Number, c.Country, format); got != want {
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
		if got, _ := Carrier(c.Number, c.Country, ""); got != want {
			t.Errorf("%s in %s: carrier %q, want %q", c.Number, c.Country, got, want)
		}
	}
}

func TestContinentsAndRegionsAreUNM49s(t *testing.T) {
	var cases []struct {
		Call      string   `json:"call"`
		Name      *string  `json:"name"`
		Expected  []string `json:"expected"`
		Error     bool     `json:"error"`
		Continent string   `json:"continent"`
		Region    string   `json:"region"`
	}
	readCases(t, "continents.json", &cases)
	codes := func(list []Country, err error) ([]string, error) {
		var out []string
		for _, c := range list {
			out = append(out, c.ISO2)
		}
		return out, err
	}
	for _, c := range cases {
		name := ""
		if c.Name != nil {
			name = *c.Name
		}
		if c.Call == "country" {
			country, _ := Find(name)
			if country.Continent != c.Continent || country.Region != c.Region {
				t.Errorf("%s: %q %q, want %q %q", name, country.Continent, country.Region, c.Continent, c.Region)
			}
			continue
		}
		var got []string
		var err error
		switch c.Call {
		case "continents":
			got = Continents()
		case "regions":
			got, err = Regions(Continent(name))
		case "in_continent":
			got, err = codes(InContinent(Continent(name)))
		case "in_region":
			got, err = codes(InRegion(Region(name)))
		default:
			t.Fatalf("unknown call %s", c.Call)
		}
		if (err != nil) != c.Error {
			t.Errorf("%s %q: error %v, want error %v", c.Call, name, err, c.Error)
			continue
		}
		if !c.Error && !slices.Equal(got, c.Expected) {
			t.Errorf("%s %q: %v, want %v", c.Call, name, got, c.Expected)
		}
	}
}
