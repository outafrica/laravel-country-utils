package countryutils

import (
	_ "embed"
	"strconv"
	"strings"
	"sync"

	"github.com/outafrica/laravel-country-utils/go/internal/phonenumbers"
)

// Phone numbers use country-utils' own copy of nyaruka/phonenumbers, whose data is built from the
// same release of Google's data as PHP's (see internal/phonenumbers/cmd/builddata). Carrier names
// come from phone/carriers.txt and are looked up as PHP looks them up.

//go:embed phone/carriers.txt
var carriersText string

// carriers maps a language to the carrier names by the calling code and the start of the
// national number. It is read on first use.
var carriers = sync.OnceValue(func() map[string]map[string]string {
	byLang := map[string]map[string]string{}
	for line := range strings.Lines(carriersText) {
		lang, rest, _ := strings.Cut(strings.TrimSuffix(line, "\n"), "|")
		prefix, name, ok := strings.Cut(rest, "|")
		if !ok {
			continue
		}
		if byLang[lang] == nil {
			byLang[lang] = map[string]string{}
		}
		byLang[lang][prefix] = name
	}
	return byLang
})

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

// IsMobilePhone reports whether the number is a valid mobile number of the country. Where a
// country's mobile and landline numbers look alike, as in the United States, a number of either
// kind counts.
func IsMobilePhone(number, country string) (bool, error) {
	region, err := region(country)
	if err != nil {
		return false, err
	}
	parsed, err := parse(number, region)
	if err != nil || !phonenumbers.IsValidNumberForRegion(parsed, region) {
		return false, nil
	}
	kind := phonenumbers.GetNumberType(parsed)
	return kind == phonenumbers.MOBILE || kind == phonenumbers.FIXED_LINE_OR_MOBILE, nil
}

// HasMobilePhoneLength reports whether the number has the length of the country's mobile numbers,
// valid or not. Telcos get new ranges before Google's data has them, so a number that isn't valid
// but has this length may be a new mobile number: warn the user, don't stop them.
func HasMobilePhoneLength(number, country string) (bool, error) {
	region, err := region(country)
	if err != nil {
		return false, err
	}
	parsed, err := parse(number, region)
	if err != nil || int(parsed.GetCountryCode()) != phonenumbers.GetCountryCodeForRegion(region) {
		return false, nil
	}
	meta := phonenumbers.GetMetadataForRegion(region)
	// A country with no mobile numbers has the pattern "NA".
	if meta == nil || meta.GetMobile().GetNationalNumberPattern() == "NA" {
		return false, nil
	}
	// A type's lengths are left out when they are the country's general ones; -1 means none.
	lengths := meta.GetMobile().GetPossibleLength()
	if len(lengths) == 0 {
		lengths = meta.GetGeneralDesc().GetPossibleLength()
	}
	// A number too short or long to be valid keeps a trunk prefix such as Tanzania's 0, as the
	// parser can't take it off. That prefix is not part of the number's length.
	significant := phonenumbers.GetNationalSignificantNumber(parsed)
	length := int32(len(significant))
	if prefix := meta.GetNationalPrefix(); strings.HasPrefix(prefix, "0") && strings.HasPrefix(significant, prefix) {
		length -= int32(len(prefix))
	}
	for _, l := range lengths {
		if l == length {
			return true, nil
		}
	}
	return false, nil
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
	switch phonenumbers.GetNumberType(parsed) {
	case phonenumbers.MOBILE, phonenumbers.FIXED_LINE_OR_MOBILE, phonenumbers.PAGER:
	default:
		return "", nil
	}
	if locale == "" {
		locale = "en"
	}
	key := strconv.Itoa(int(parsed.GetCountryCode())) + phonenumbers.GetNationalSignificantNumber(parsed)
	lang, place := language(locale)
	// Chinese has its own file for Taiwan, Hong Kong and Macao.
	if lang == "zh" && (place == "TW" || place == "HK" || place == "MO") {
		lang = "zh_Hant"
	}
	name := lookupCarrier(lang, key)
	// As in PHP, a name missing in the language is looked up in English, except for Chinese,
	// Japanese and Korean.
	if name == "" && lang != "zh" && lang != "ja" && lang != "ko" {
		name = lookupCarrier("en", key)
	}
	return name, nil
}

// lookupCarrier returns the name for the longest start of the key that has one, or "".
func lookupCarrier(lang, key string) string {
	names := carriers()[lang]
	for end := len(key); end > 0; end-- {
		if name, ok := names[key[:end]]; ok {
			return name
		}
	}
	return ""
}

// language returns the language and the region of a locale such as "en", "pt_BR" or
// "zh-Hant-TW", as PHP's Locale reads them.
func language(locale string) (lang, place string) {
	parts := strings.FieldsFunc(locale, func(r rune) bool { return r == '_' || r == '-' })
	if len(parts) == 0 {
		return "", ""
	}
	for _, part := range parts[1:] {
		if len(part) == 2 && isLetters(part) || len(part) == 3 && isDigits(part) {
			return strings.ToLower(parts[0]), strings.ToUpper(part)
		}
	}
	return strings.ToLower(parts[0]), ""
}

func isLetters(s string) bool {
	return strings.IndexFunc(s, func(r rune) bool { return !('a' <= r && r <= 'z' || 'A' <= r && r <= 'Z') }) < 0
}

func isDigits(s string) bool {
	return strings.IndexFunc(s, func(r rune) bool { return r < '0' || r > '9' }) < 0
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
