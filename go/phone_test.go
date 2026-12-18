package countryutils

import (
	"errors"
	"os"
	"strings"
	"testing"
)

func TestIsValidPhoneChecksTheCountry(t *testing.T) {
	cases := []struct {
		number, country string
		valid           bool
	}{
		{"0712345678", "KE", true},
		{"+254 712 345678", "KEN", true},
		{"071234", "KE", false},
		{"not a number", "KE", false},
		{"+44 7400 123456", "KE", false},
		{"+44 7400 123456", "GB", true},
	}
	for _, c := range cases {
		if valid, err := IsValidPhone(c.number, c.country); err != nil || valid != c.valid {
			t.Errorf("%s in %s: %v %v", c.number, c.country, valid, err)
		}
	}
}

func TestFormatPhoneInEachFormat(t *testing.T) {
	cases := []struct {
		number string
		format Format
		want   string
	}{
		{"0712345678", International, "+254 712 345678"},
		{"0712345678", E164, "+254712345678"},
		{"0712345678", National, "0712 345678"},
		{"0712345678", RFC3966, "tel:+254-712-345678"},
		{"+447400123456", International, "+44 7400 123456"},
		{"071234", International, ""},
	}
	for _, c := range cases {
		if got, err := FormatPhone(c.number, "KE", c.format); err != nil || got != c.want {
			t.Errorf("%s: %q %v", c.number, got, err)
		}
	}
}

func TestTheDefaultCountryComesFromTheEnvironment(t *testing.T) {
	t.Setenv(DefaultCountry, "ke")
	if got, err := FormatPhone("0712345678", "", E164); err != nil || got != "+254712345678" {
		t.Errorf("%q %v", got, err)
	}
	t.Setenv(DefaultCountry, "")
	if _, err := IsValidPhone("0712345678", ""); !errors.Is(err, ErrNoCountry) {
		t.Errorf("%v", err)
	}
}

func TestCountryOfPhone(t *testing.T) {
	for number, want := range map[string]string{"+254712345678": "KE", "+44 7400 123456": "GB", "0712345678": "", "+254 1": ""} {
		if got := CountryOfPhone(number); got != want {
			t.Errorf("%s: %q", number, got)
		}
	}
}

func TestCarrier(t *testing.T) {
	for number, want := range map[string]string{"0712345678": "Safaricom", "071234": "", "+254 20 1234567": ""} {
		if got, err := Carrier(number, "KE", ""); err != nil || got != want {
			t.Errorf("%s: %q %v", number, got, err)
		}
	}
}

func TestTheEmbeddedCarrierNamesAreTheSharedOnes(t *testing.T) {
	for _, name := range []string{"carriers.txt", "VERSION"} {
		shared, err := os.ReadFile("../data/phone/" + name)
		if err != nil {
			t.Skip("only the repository has data/phone/")
		}
		embedded, _ := os.ReadFile("phone/" + name)
		if string(shared) != string(embedded) {
			t.Errorf("copy data/phone/%s to go/phone/%s", name, name)
		}
	}
}

func TestIsMobilePhoneTellsAMobileFromALandline(t *testing.T) {
	for number, want := range map[string]bool{
		"0712 345678": true,
		"0182 123456": true,
		"020 2012345": false,
		"0800 223456": false,
		"0190 123456": false,
	} {
		if got, err := IsMobilePhone(number, "KE"); err != nil || got != want {
			t.Errorf("%s: %v %v, want %v", number, got, err, want)
		}
	}
}

func TestANumberTheDataDoesNotKnowYetCanStillHaveAMobileLength(t *testing.T) {
	if valid, _ := IsValidPhone("0190 123456", "KE"); valid {
		t.Error("0190 123456 is valid")
	}
	for number, want := range map[string]bool{"0190 123456": true, "0712 3456": false, "+44 7400 123456": false} {
		if got, err := HasMobilePhoneLength(number, "KE"); err != nil || got != want {
			t.Errorf("%s: %v %v, want %v", number, got, err, want)
		}
	}
}

func TestACarrierNameMissingInALanguageIsGivenInEnglish(t *testing.T) {
	// There is no Swahili file, so English; Chinese never falls back.
	for locale, want := range map[string]string{"sw": "Safaricom", "en_KE": "Safaricom", "zh": ""} {
		if got, _ := Carrier("0712345678", "KE", locale); got != want {
			t.Errorf("%s: %q, want %q", locale, got, want)
		}
	}
}

func TestVeryLongTextIsNotRead(t *testing.T) {
	long := "+254712345678" + strings.Repeat(" ", 300)
	if valid, _ := IsValidPhone(long, "KE"); valid {
		t.Error("valid")
	}
	if got := CountryOfPhone(long); got != "" {
		t.Error(got)
	}
}

func TestAnUnknownCountryIsRefused(t *testing.T) {
	if _, err := IsValidPhone("0712345678", "XYZ"); !errors.Is(err, ErrUnknownCountry) {
		t.Errorf("%v", err)
	}
	if _, err := IsValidPhone("0712345678", "XX"); !errors.Is(err, ErrUnknownCountry) {
		t.Errorf("%v", err)
	}
}
