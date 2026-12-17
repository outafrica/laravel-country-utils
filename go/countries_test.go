package countryutils

import (
	"os"
	"strings"
	"testing"
)

func TestTheEmbeddedListIsTheSharedOne(t *testing.T) {
	shared, err := os.ReadFile("../data/countries.json")
	if err != nil {
		t.Skip("only the repository has data/countries.json")
	}
	if string(shared) != string(countriesJSON) {
		t.Fatal("copy data/countries.json to go/countries.json")
	}
}

func TestEveryCountryHasTwoUniqueCodesAndACurrency(t *testing.T) {
	if len(All()) != 245 {
		t.Fatalf("%d countries", len(All()))
	}
	seen := map[string]bool{}
	for _, country := range All() {
		if len(country.ISO2) != 2 || len(country.ISO3) != 3 || len(country.CurrencyCode) != 3 || seen[country.ISO3] ||
			(country.CurrencyDecimals != 0 && country.CurrencyDecimals != 2 && country.CurrencyDecimals != 3) {
			t.Errorf("%+v", country)
		}
		if !strings.HasPrefix(country.PhoneCode, country.CallingCode) || !strings.HasPrefix(country.Flag, strings.ToLower(country.ISO2)+".") {
			t.Errorf("%+v", country)
		}
		seen[country.ISO3] = true
	}
}

func TestFindByEitherCodeInAnyCase(t *testing.T) {
	kenya, ok := Find("KE")
	if !ok || kenya.ISO3 != "KEN" || kenya.CallingCode != "+254" || kenya.CurrencyCode != "KES" {
		t.Fatalf("%+v", kenya)
	}
	if found, _ := Find(" ken "); found != kenya {
		t.Error("ken")
	}
	if germany, _ := Find("deu"); germany.Name != "Germany" {
		t.Error("deu")
	}
	for _, code := range []string{"", "K", "XX", "XXX", "KENY", "../KE"} {
		if _, ok := Find(code); ok {
			t.Errorf("%q was found", code)
		}
	}
}

func TestTheTerritoriesThatPhoneNumbersComeFromAreCountriesToo(t *testing.T) {
	for _, code := range []string{"AC", "AX", "GG", "JE", "RE", "TA", "XK", "YT"} {
		if _, ok := Find(code); !ok {
			t.Error(code)
		}
	}
	if kosovo, _ := Find("XK"); kosovo.ISO3 != "XKX" {
		t.Error("XKX")
	}
	if croatia, _ := Find("HR"); croatia.CurrencyCode != "EUR" {
		t.Error("HR")
	}
}
